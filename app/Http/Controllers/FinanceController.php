<?php

namespace App\Http\Controllers;

use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Services\FinanceService;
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

    /**
     * Financial Overview & Invoices
     */
    public function index()
    {
        $user = Auth::user();
        $semester = Semester::where('is_current', true)->first();

        // Ensure current semester invoice is generated for student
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
     * View Invoice Details & Payment Form
     */
    public function showInvoice(StudentInvoice $invoice)
    {
        // Security check
        if (!Auth::user()->isAdmin() && $invoice->student_user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to invoice record.');
        }

        $invoice->load(['student', 'semester', 'items', 'payments']);
        return view('finance.invoice', compact('invoice'));
    }

    /**
     * Process Payment via bKash / Nagad / Bank
     */
    public function processPayment(Request $request, StudentInvoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:100'],
            'payment_method' => ['required', 'string', 'in:bkash,nagad,bank,card'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $payment = $this->financeService->processPayment(
                $invoice,
                (float) $data['amount'],
                $data['payment_method'],
                $data['transaction_reference']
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
        if (!Auth::user()->isAdmin() && $payment->student_user_id !== Auth::id()) {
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
     * Public Receipt Authenticity Verification (Scannable via QR code on paper receipt)
     */
    public function verifyPublic(string $receipt)
    {
        $clean = trim($receipt);
        $payment = Payment::with([
            'student.studentProfile.program',
            'student.department',
            'invoice.semester',
            'invoice.items'
        ])
        ->where('payment_number', $clean)
        ->orWhere('payment_number', str_replace('RCP-', 'PAY-', $clean))
        ->orWhere('payment_number', str_replace('PAY-', 'RCP-', $clean))
        ->orWhere('id', is_numeric($clean) ? (int)$clean : -1)
        ->firstOrFail();

        return view('finance.verify-public', compact('payment'));
    }
}

