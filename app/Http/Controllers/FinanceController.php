<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\FinanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinanceController extends Controller
{
    protected FinanceService $financeService;

    public function __construct(FinanceService $financeService)
    {
        $this->financeService = $financeService;
    }

    protected function isTreasuryAdmin(User $user): bool
    {
        return !$user->isStudent() && ($user->isAdmin() || $user->hasRole(['accounts-officer', 'auditor']));
    }

    /**
     * Financial Overview: Institutional Treasury (for Admins/Accounts) or Personal Ledger (for Students)
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $semester = Semester::where('is_current', true)->first();

        if ($this->isTreasuryAdmin($user)) {
            return $this->adminTreasuryIndex($request, $semester);
        }

        // Student personal financial account
        if ($user->isStudent() && $semester) {
            $this->financeService->generateSemesterInvoice($user, $semester);
        }

        $invoices = StudentInvoice::where('student_user_id', $user->id)
            ->with(['semester', 'items', 'payments'])
            ->latest()
            ->get();

        $payments = Payment::where('student_user_id', $user->id)
            ->with('invoice')
            ->latest()
            ->paginate(10);

        $totalPayable = $invoices->sum('payable_amount');
        $totalPaid = $invoices->sum('paid_amount');
        $totalDue = $invoices->sum('due_amount');

        return view('finance.index', compact('invoices', 'payments', 'totalPayable', 'totalPaid', 'totalDue'));
    }

    /**
     * Institutional Treasury, Student Dues & Daily Payment Command Center (Super Admin / Accounts)
     */
    protected function adminTreasuryIndex(Request $request, ?Semester $semester)
    {
        $selectedDate = $request->query('date', now()->toDateString());
        $methodFilter = $request->query('method', 'all');
        $dueFilter = $request->query('due_filter', 'all');
        $search = trim((string) $request->query('search', ''));

        // Daily payments ledger query
        $dailyQuery = Payment::with(['student.department', 'student.studentProfile.program', 'invoice.semester', 'verifier'])
            ->where('status', 'completed');

        if ($selectedDate !== 'all') {
            try {
                $parsedDate = Carbon::parse($selectedDate)->toDateString();
                $selectedDate = $parsedDate;
                $dailyQuery->where(function ($q) use ($parsedDate) {
                    $q->whereDate('payment_date', $parsedDate)
                      ->orWhere(function ($sub) use ($parsedDate) {
                          $sub->whereNull('payment_date')->whereDate('created_at', $parsedDate);
                      });
                });
            } catch (Exception) {
                $selectedDate = now()->toDateString();
            }
        }

        if ($methodFilter !== 'all') {
            $dailyQuery->where('payment_method', $methodFilter);
        }

        if ($search !== '') {
            $dailyQuery->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                  ->orWhere('transaction_reference', 'like', "%{$search}%")
                  ->orWhereHas('student', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('official_id', 'like', "%{$search}%")
                         ->orWhere('system_id', 'like', "%{$search}%");
                  });
            });
        }

        $dailyPayments = $dailyQuery->latest('payment_date')->latest('id')->get();
        $dailyCollectionTotal = (float) $dailyPayments->sum('amount');
        $dailyCollectionCount = $dailyPayments->count();

        // Today exact KPI
        $todayStr = now()->toDateString();
        $todayPaymentsQuery = Payment::where('status', 'completed')
            ->where(function ($q) use ($todayStr) {
                $q->whereDate('payment_date', $todayStr)
                  ->orWhere(function ($sub) use ($todayStr) {
                      $sub->whereNull('payment_date')->whereDate('created_at', $todayStr);
                  });
            });
        $todayCollectionTotal = (float) (clone $todayPaymentsQuery)->sum('amount');
        $todayCollectionCount = (clone $todayPaymentsQuery)->count();

        // Global treasury totals
        $totalCollectedAll = (float) Payment::where('status', 'completed')->sum('amount');
        $totalBilledAll = (float) StudentInvoice::sum('payable_amount');
        $totalWaiversAll = (float) StudentInvoice::sum('waiver_amount');
        $totalDueAll = (float) StudentInvoice::sum('due_amount');

        // 7-Day Daily Payment Trend
        $dailyTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $amt = (float) Payment::where('status', 'completed')
                ->where(function ($q) use ($d) {
                    $q->whereDate('payment_date', $d)
                      ->orWhere(function ($sub) use ($d) {
                          $sub->whereNull('payment_date')->whereDate('created_at', $d);
                      });
                })
                ->sum('amount');
            $dailyTrend[] = [
                'date' => $d,
                'label' => Carbon::parse($d)->format('M d'),
                'amount' => $amt,
            ];
        }

        // Gateway breakdown for all completed payments
        $methodBreakdown = Payment::where('status', 'completed')
            ->selectRaw('payment_method, SUM(amount) as total_amount, COUNT(*) as tx_count')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        // Student Dues Registry across ALL active students
        $studentsQuery = User::where('account_type', 'student')
            ->with(['department', 'studentProfile.program', 'studentInvoices.semester', 'payments'])
            ->orderBy('name');

        if ($search !== '') {
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('official_id', 'like', "%{$search}%")
                  ->orWhere('system_id', 'like', "%{$search}%");
            });
        }

        $studentDues = $studentsQuery->get()->map(function (User $stu) {
            $invoices = $stu->studentInvoices;
            $billed = (float) $invoices->sum('payable_amount');
            $waived = (float) $invoices->sum('waiver_amount');
            $paid = (float) $invoices->sum('paid_amount');
            $due = (float) $invoices->sum('due_amount');
            $latestDueInvoice = $invoices->where('due_amount', '>', 0)->sortByDesc('id')->first();
            $latestInvoice = $invoices->sortByDesc('id')->first();

            return (object) [
                'student' => $stu,
                'invoices_count' => $invoices->count(),
                'billed' => $billed,
                'waived' => $waived,
                'paid' => $paid,
                'due' => $due,
                'latest_due_invoice' => $latestDueInvoice,
                'latest_invoice' => $latestInvoice,
                'status' => $invoices->isEmpty()
                    ? 'no_invoice'
                    : ($due <= 0.01 ? 'cleared' : ($paid > 0 ? 'partial' : 'unpaid')),
            ];
        });

        if ($dueFilter === 'has_due') {
            $studentDues = $studentDues->filter(fn ($row) => $row->due > 0.01)->values();
        } elseif ($dueFilter === 'cleared') {
            $studentDues = $studentDues->filter(fn ($row) => $row->invoices_count > 0 && $row->due <= 0.01)->values();
        } elseif ($dueFilter === 'no_invoice') {
            $studentDues = $studentDues->filter(fn ($row) => $row->invoices_count === 0)->values();
        }

        $studentsWithDueCount = StudentInvoice::where('due_amount', '>', 0)->distinct('student_user_id')->count('student_user_id');

        $allInvoices = StudentInvoice::with(['student.department', 'semester'])
            ->latest()
            ->take(50)
            ->get();

        return view('finance.admin-treasury', compact(
            'semester',
            'selectedDate',
            'methodFilter',
            'dueFilter',
            'search',
            'dailyPayments',
            'dailyCollectionTotal',
            'dailyCollectionCount',
            'todayCollectionTotal',
            'todayCollectionCount',
            'totalCollectedAll',
            'totalBilledAll',
            'totalWaiversAll',
            'totalDueAll',
            'dailyTrend',
            'methodBreakdown',
            'studentDues',
            'studentsWithDueCount',
            'allInvoices'
        ));
    }

    /**
     * Admin / Accounts action: Generate current semester invoice for a specific student
     */
    public function generateStudentInvoice(User $student)
    {
        if (!$this->isTreasuryAdmin(Auth::user())) {
            abort(403);
        }

        if (!$student->isStudent()) {
            return back()->with('error', 'Semester tuition invoices can only be generated for student accounts.');
        }

        $semester = Semester::where('is_current', true)->first();
        if (!$semester) {
            return back()->with('error', 'No active academic semester configured.');
        }

        $invoice = $this->financeService->generateSemesterInvoice($student, $semester);

        return back()->with('success', "Invoice {$invoice->invoice_number} is active for {$student->name} (Due: BDT " . number_format((float) $invoice->due_amount, 2) . ").");
    }

    /**
     * View Invoice Details & Payment Form
     */
    public function showInvoice(StudentInvoice $invoice)
    {
        $user = Auth::user();
        if (!$this->isTreasuryAdmin($user) && $invoice->student_user_id !== $user->id) {
            abort(403, 'Unauthorized access to invoice record.');
        }

        $invoice->load(['student', 'semester', 'items', 'payments']);
        return view('finance.invoice', compact('invoice'));
    }

    /**
     * Process Payment via bKash / Nagad / Bank / Card / Cash Counter
     */
    public function processPayment(Request $request, StudentInvoice $invoice)
    {
        $user = Auth::user();
        $isAdmin = $this->isTreasuryAdmin($user);

        if (!$isAdmin && $invoice->student_user_id !== $user->id) {
            abort(403, 'Unauthorized payment operation.');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'in:bkash,nagad,rocket,upay,bank,card,cash'],
            'payer_number' => [$request->boolean('require_account_info') ? 'required' : 'nullable', 'string', 'min:4', 'max:40'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'payment_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $payment = $this->financeService->processPayment(
                $invoice,
                (float) $data['amount'],
                $data['payment_method'],
                $data['transaction_reference'] ?? null,
                $isAdmin ? $user : null,
                $data['payer_number'] ?? null,
                $data['payment_note'] ?? null
            );

            return redirect()->route('finance.receipt', $payment)
                ->with('success', "Payment of BDT {$payment->amount} successfully processed via " . strtoupper($payment->payment_method) . ".");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * View Official Payment Receipt
     */
    public function receipt(Payment $payment)
    {
        $user = Auth::user();
        if (!$this->isTreasuryAdmin($user) && $payment->student_user_id !== $user->id) {
            abort(403);
        }

        $payment->load([
            'student.studentProfile.program',
            'student.department',
            'invoice.semester',
            'invoice.items'
        ]);
        return view('finance.receipt', compact('payment'));
    }

    /**
     * Download Official Payment Receipt PDF (/finance/payment/{payment}/receipt/download)
     */
    public function downloadReceiptPdf(Payment $payment)
    {
        $user = Auth::user();
        if (!$this->isTreasuryAdmin($user) && $payment->student_user_id !== $user->id) {
            abort(403);
        }

        $payment->load([
            'student.studentProfile.program',
            'student.department',
            'invoice.semester',
            'invoice.items'
        ]);

        $data = $this->buildPublicReceiptData($payment);
        $pdf = Pdf::loadView('finance.receipt-pdf', $data)->setPaper('a4', 'portrait');
        $safeReceipt = preg_replace('/[^A-Za-z0-9_-]/', '', $payment->receipt_number);

        return $pdf->download("Official_Receipt_{$safeReceipt}.pdf");
    }

    /**
     * Resolve payment record from receipt number / payment number / ID.
     */
    protected function resolvePublicPayment(string $receipt): Payment
    {
        $clean = trim($receipt);

        return Payment::with([
            'student.studentProfile.program',
            'student.department',
            'invoice.semester',
            'invoice.items',
        ])->where(function ($q) use ($clean) {
            $q->where('payment_number', $clean)
                ->orWhere('payment_number', str_replace('RCP-', 'PAY-', $clean))
                ->orWhere('payment_number', str_replace('PAY-', 'RCP-', $clean));
            if (is_numeric($clean)) {
                $q->orWhere('id', (int) $clean);
            }
        })->firstOrFail();
    }

    /**
     * Resolve program short label and verification display metadata for public receipt/PDF views.
     */
    protected function buildPublicReceiptData(Payment $payment): array
    {
        $student = $payment->invoice?->student ?? $payment->student;
        $semester = $payment->invoice?->semester;
        $category = strtolower($student?->studentProfile?->student_category ?? '');
        $isDiploma = in_array($category, ['diploma', 'evening', 'diploma_holder'])
            || str_contains($category, 'diploma')
            || str_contains($category, 'evening');

        $rawCode = strtoupper(trim($student?->studentProfile?->program?->code ?? ($student?->department?->code ?? '')));
        $progName = strtoupper(trim($student?->studentProfile?->program?->name ?? ($student?->department?->name ?? '')));

        if (str_contains($rawCode, 'CSE') || str_contains($progName, 'COMPUTER SCIENCE')) {
            $programShort = $isDiploma ? 'ECSE' : 'CSE';
        } elseif (str_contains($rawCode, 'EEE') || str_contains($progName, 'ELECTRICAL')) {
            $programShort = $isDiploma ? 'EEEE' : 'EEE';
        } elseif (str_contains($rawCode, 'BBA') || str_contains($progName, 'BUSINESS ADMINISTRATION')) {
            $programShort = 'BBA';
        } elseif (str_contains($rawCode, 'LLB') || str_contains($progName, 'LAW')) {
            $programShort = 'LLB';
        } elseif (str_contains($rawCode, 'ENG') || str_contains($progName, 'ENGLISH')) {
            $programShort = 'BA (ENG)';
        } elseif (!empty($rawCode)) {
            $clean = preg_replace('/^(BSC|MSC|B|M)\s*/', '', $rawCode);
            $programShort = $clean ?: $rawCode;
            if ($isDiploma && !str_starts_with($programShort, 'E')) {
                $programShort = 'E' . $programShort;
            }
        } else {
            $programShort = $isDiploma ? 'ECSE' : 'CSE';
        }

        $verifyUrl = route('finance.verify-public', $payment->receipt_number);
        $qrSvgDataUri = 'data:image/svg+xml;base64,' . base64_encode(
            \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(92)->margin(1)->generate($verifyUrl)
        );

        $sigPath = public_path('images/auth-signature-transparent.png');
        if (!is_file($sigPath)) {
            $sigPath = public_path('images/auth-signature.png');
        }
        $sigDataUri = is_file($sigPath)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($sigPath))
            : null;

        $institutionName = (string) SystemSetting::get('institution_name', 'Twin Campus University');
        $campusAddress = Campus::first()?->address ?: '111/2 Academic Road, Innovation District, Dhaka-1230';

        return compact('payment', 'student', 'semester', 'programShort', 'verifyUrl', 'qrSvgDataUri', 'sigDataUri', 'institutionName', 'campusAddress');
    }

    /**
     * Public Receipt Authenticity Verification (Scannable via QR code on Printed/Digital Receipt)
     */
    public function verifyPublic(string $receipt)
    {
        $payment = $this->resolvePublicPayment($receipt);
        return view('finance.verify-public', $this->buildPublicReceiptData($payment));
    }

    /**
     * Download Official Pure White Verified Receipt PDF (/verify-receipt/{receipt}/download)
     */
    public function downloadPublicPdf(string $receipt)
    {
        $payment = $this->resolvePublicPayment($receipt);
        $data = $this->buildPublicReceiptData($payment);

        $pdf = Pdf::loadView('finance.verify-public-pdf', $data)->setPaper('a4', 'portrait');
        $safeReceipt = preg_replace('/[^A-Za-z0-9_-]/', '', $payment->receipt_number);

        return $pdf->download("Verified_Receipt_{$safeReceipt}.pdf");
    }
}

