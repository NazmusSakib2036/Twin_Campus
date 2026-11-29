<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\CourseRegistration;
use App\Models\ExamPermission;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\FinanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamPermissionController extends Controller
{
    public function __construct(
        protected FinanceService $financeService
    ) {}

    /**
     * Resolve student context (student's own account, or authorized Admin inspecting a student).
     */
    protected function resolveStudentContext(Request $request): array
    {
        $actor = Auth::user();
        $canInspect = $actor->hasAnyRole([
            'super-admin', 'university-administrator', 'examination-controller',
            'accounts-officer', 'registrar', 'department-head', 'dean',
        ]);

        if ($actor->isStudent()) {
            $actor->loadMissing([
                'studentProfile.program',
                'studentProfile.department',
                'studentProfile.costPackage',
                'studentProfile.admissionSemester',
            ]);
            return [$actor, $actor, false, collect()];
        }

        if (!$canInspect) {
            abort(403, 'Access restricted to registered students and authorized examination/accounts officers.');
        }

        $studentsList = User::where('account_type', 'student')
            ->with(['studentProfile.program', 'studentProfile.department'])
            ->orderBy('name')
            ->limit(150)
            ->get();

        $selectedId = $request->integer('student_id') ?: $studentsList->first()?->id;
        $student = $selectedId
            ? User::where('account_type', 'student')
                ->with([
                    'studentProfile.program',
                    'studentProfile.department',
                    'studentProfile.costPackage',
                    'studentProfile.admissionSemester',
                ])
                ->find($selectedId)
            : null;

        return [$actor, $student, true, $studentsList];
    }

    /**
     * Calculate exact Midterm (40% + 30% = 70%) and Final (100%) financial clearance for a semester.
     */
    protected function buildClearanceSummary(User $student, Semester $semester): array
    {
        $invoice = $this->financeService->syncSemesterInvoiceFromRegistrations($student, $semester);

        $registeredCourses = CourseRegistration::where('student_user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->whereIn('status', ['registered', 'approved'])
            ->with(['course', 'section.room', 'section.faculty'])
            ->get()
            ->sortBy(fn ($cr) => $cr->course?->code ?? '')
            ->values();

        $allInvoices = StudentInvoice::where('student_user_id', $student->id)
            ->with('semester')
            ->get();

        $targetTs = $semester->start_date?->timestamp ?? $semester->id;
        $previousDues = (float) $allInvoices
            ->filter(fn ($inv) => $inv->semester_id !== $semester->id && ($inv->semester?->start_date?->timestamp ?? $inv->semester_id) < $targetTs)
            ->sum('due_amount');

        $chargePresent = (float) ($invoice?->payable_amount ?? 0.0);
        $received = (float) ($invoice?->paid_amount ?? 0.0);
        $currentDue = (float) ($invoice?->due_amount ?? 0.0);

        $breakdown = $this->financeService->calculateInstallmentBreakdown($chargePresent, $previousDues, $received);

        $midtermTarget = round($previousDues + $breakdown['first_payable'] + $breakdown['second_payable'], 2);
        $midtermShortfall = max(0.0, round($midtermTarget - $received, 2));
        $midtermCleared = $registeredCourses->isNotEmpty() && ($midtermShortfall <= 0.01);

        $finalTarget = round($previousDues + $chargePresent, 2);
        $finalShortfall = max(0.0, round($finalTarget - $received, 2));
        $finalCleared = $registeredCourses->isNotEmpty() && ($finalShortfall <= 0.01);

        $paidPct = $finalTarget > 0
            ? min(100.0, round(($received / $finalTarget) * 100, 1))
            : ($registeredCourses->isNotEmpty() ? 100.0 : 0.0);

        // Determine ordinal Enrolled Semester (1, 2, 3...)
        $studentSemesterIds = CourseRegistration::where('student_user_id', $student->id)
            ->whereIn('status', ['registered', 'approved'])
            ->pluck('semester_id')
            ->unique()
            ->values()
            ->all();

        $chronologicalSemIds = Semester::whereIn('id', $studentSemesterIds)
            ->orderBy('start_date')
            ->orderBy('id')
            ->pluck('id')
            ->values()
            ->all();

        $pos = array_search($semester->id, $chronologicalSemIds, true);
        $enrolledSemesterNo = $pos !== false ? ($pos + 1) : 1;

        return [
            'invoice' => $invoice,
            'registered_courses' => $registeredCourses,
            'breakdown' => $breakdown,
            'previous_dues' => $previousDues,
            'charge_present' => $chargePresent,
            'received' => $received,
            'current_due' => $currentDue,
            'midterm_target' => $midtermTarget,
            'midterm_shortfall' => $midtermShortfall,
            'midterm_cleared' => $midtermCleared,
            'final_target' => $finalTarget,
            'final_shortfall' => $finalShortfall,
            'final_cleared' => $finalCleared,
            'paid_percentage' => $paidPct,
            'enrolled_semester_no' => $enrolledSemesterNo,
        ];
    }

    /**
     * Resolve local file / storage avatar into a Base64 Data URI (or public asset URL fallback) for HTML & PDF.
     */
    protected function resolveAssetDataUri(?string $relativePath): ?string
    {
        if (empty($relativePath)) {
            return null;
        }

        if (str_starts_with($relativePath, 'data:')) {
            return $relativePath;
        }

        $trimmed = ltrim($relativePath, '/');
        $candidates = [
            public_path($trimmed),
            public_path('storage/' . preg_replace('#^storage/#', '', $trimmed)),
            storage_path('app/public/' . preg_replace('#^storage/#', '', $trimmed)),
        ];

        foreach ($candidates as $absPath) {
            if (is_file($absPath)) {
                $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION) ?: 'png');
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'svg' => 'image/svg+xml',
                    'webp' => 'image/webp',
                    default => 'image/png',
                };
                return "data:{$mime};base64," . base64_encode((string) file_get_contents($absPath));
            }
        }

        return asset($relativePath);
    }

    /**
     * Resolve the strictly active/running semester (students cannot switch to other semesters on Admit Card).
     */
    protected function resolveActiveSemester(): ?Semester
    {
        return Semester::where('is_current', true)->first()
            ?? Semester::orderByDesc('start_date')->orderByDesc('id')->first();
    }

    /**
     * Student Portal: Admit Card & Exam Permission Center (/student/admit-card)
     */
    public function studentIndex(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudentContext($request);

        $selectedSemester = $this->resolveActiveSemester();

        $examType = $request->query('exam_type', 'midterm') === 'final' ? 'final' : 'midterm';
        $clearance = null;
        $permissions = collect();

        if ($student && $selectedSemester) {
            $clearance = $this->buildClearanceSummary($student, $selectedSemester);
            $permissions = ExamPermission::where('student_user_id', $student->id)
                ->where('semester_id', $selectedSemester->id)
                ->with(['course', 'semester', 'payment', 'reviewer'])
                ->latest('id')
                ->get();
        }

        $institutionName = (string) SystemSetting::get('institution_name', 'Twin Campus International University');
        $campusAddress = Campus::first()?->address ?: '111/2 Academic Road, Innovation District, Dhaka-1230';
        $sigDataUri = $this->resolveAssetDataUri('images/auth-signature-transparent.png')
            ?? $this->resolveAssetDataUri('images/auth-signature.png');
        $studentPhotoUri = $student ? $this->resolveAssetDataUri($student->avatar_url) : null;

        return view('student.admit-card', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'selectedSemester', 'examType', 'clearance',
            'permissions', 'institutionName', 'campusAddress', 'sigDataUri', 'studentPhotoUri'
        ));
    }

    /**
     * Download Official Pure White Admit Card PDF when financial threshold is satisfied.
     */
    public function downloadPdf(Request $request)
    {
        [$actor, $student] = $this->resolveStudentContext($request);

        if (!$student) {
            abort(404, 'Student record not found.');
        }

        $semester = $this->resolveActiveSemester();
        if (!$semester) {
            return back()->with('error', 'No active running semester is currently configured.');
        }
        $examType = $request->query('exam_type', 'midterm') === 'final' ? 'final' : 'midterm';

        $clearance = $this->buildClearanceSummary($student, $semester);
        $eligible = $examType === 'final' ? $clearance['final_cleared'] : $clearance['midterm_cleared'];

        if (!$eligible) {
            $need = $examType === 'final' ? $clearance['final_shortfall'] : $clearance['midterm_shortfall'];
            $label = $examType === 'final' ? '100% Final' : '70% Midterm';
            return back()->with('error', "Admit Card download is locked. Please clear BDT " . number_format($need, 2) . " to satisfy {$label} payment clearance.");
        }

        $institutionName = (string) SystemSetting::get('institution_name', 'Twin Campus International University');
        $campusAddress = Campus::first()?->address ?: '111/2 Academic Road, Innovation District, Dhaka-1230';
        $sigDataUri = $this->resolveAssetDataUri('images/auth-signature-transparent.png')
            ?? $this->resolveAssetDataUri('images/auth-signature.png');
        $studentPhotoUri = $this->resolveAssetDataUri($student->avatar_url);

        $pdf = Pdf::loadView('student.admit-card-pdf', compact(
            'student', 'semester', 'examType', 'clearance',
            'institutionName', 'campusAddress', 'sigDataUri', 'studentPhotoUri'
        ))->setPaper('a4', 'portrait');

        $safeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->official_id ?? $student->id));
        return $pdf->download("Admit_Card_{$safeId}_{$examType}.pdf");
    }

    /**
     * Option A: Instant Demo Online Partial Payment -> Auto-Approved 1-Day Course Exam Permission QR.
     */
    public function storeOnlinePermission(Request $request)
    {
        $actor = Auth::user();
        if (!$actor->isStudent() && !$actor->hasAnyRole(['super-admin', 'university-administrator'])) {
            abort(403, 'Unauthorized.');
        }

        $todayStr = now()->toDateString();
        $validated = $request->validate([
            'exam_type' => ['required', 'in:midterm,final'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'exam_date' => ['required', 'date', "after_or_equal:{$todayStr}"],
            'payment_channel' => ['required', 'in:demo_sslcommerz,demo_bkash,demo_nagad,demo_card'],
            'paid_amount' => ['required', 'numeric', 'min:1'],
            'student_note' => ['nullable', 'string', 'max:400'],
            'student_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $student = $actor->isStudent()
            ? $actor
            : User::where('account_type', 'student')->findOrFail($validated['student_id'] ?? 0);

        $semester = $this->resolveActiveSemester();
        if (!$semester) {
            return back()->with('error', 'No active running semester is currently configured.');
        }

        $courseReg = CourseRegistration::where('student_user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->where('course_id', $validated['course_id'])
            ->whereIn('status', ['registered', 'approved'])
            ->with('course')
            ->first();

        if (!$courseReg) {
            return back()->with('error', 'Selected course is not in your registered courses for this semester.')->withInput();
        }

        $duplicate = ExamPermission::where('student_user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->where('course_id', $courseReg->course_id)
            ->where('exam_type', $validated['exam_type'])
            ->whereDate('exam_date', $validated['exam_date'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($duplicate) {
            return back()->with('error', "An Exam Permission for {$courseReg->course?->code} on {$validated['exam_date']} already exists.");
        }

        $invoice = $this->financeService->syncSemesterInvoiceFromRegistrations($student, $semester);
        if (!$invoice || (float) $invoice->due_amount <= 0) {
            return back()->with('error', 'You have no remaining invoice due in this semester—check your regular Admit Card tab.');
        }

        $amount = round((float) $validated['paid_amount'], 2);
        if ($amount > (float) $invoice->due_amount) {
            return back()->with('error', 'Partial payment amount cannot exceed current invoice due (BDT ' . number_format((float) $invoice->due_amount, 2) . ').')->withInput();
        }

        $permission = DB::transaction(function () use ($student, $semester, $courseReg, $invoice, $validated, $amount) {
            $trxRef = 'DEMO-' . strtoupper(Str::random(8));
            $payment = $this->financeService->processPayment(
                $invoice,
                $amount,
                $validated['payment_channel'],
                $trxRef,
                null
            );

            return ExamPermission::create([
                'short_code' => ExamPermission::generateUniqueShortCode(),
                'qr_secret_token' => ExamPermission::generateSecretToken(),
                'student_user_id' => $student->id,
                'semester_id' => $semester->id,
                'course_id' => $courseReg->course_id,
                'course_registration_id' => $courseReg->id,
                'student_invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
                'exam_type' => $validated['exam_type'],
                'exam_date' => $validated['exam_date'],
                'submission_mode' => 'online_demo_partial',
                'payment_channel' => $validated['payment_channel'],
                'transaction_id' => $payment->transaction_reference,
                'paid_amount' => $amount,
                'status' => 'approved',
                'student_note' => $validated['student_note'] ?? null,
                'approved_at' => now(),
            ]);
        });

        return redirect()->route('student.admit-card', array_filter([
            'semester_id' => $semester->id,
            'exam_type' => $validated['exam_type'],
            'student_id' => $actor->isStudent() ? null : $student->id,
        ]))->with('success', "Partial payment of BDT " . number_format($amount, 2) . " received! One-Day Exam Permission QR (#{$permission->short_code}) issued for {$courseReg->course?->code} on {$permission->exam_date->format('d M Y')}.");
    }

    /**
     * Option B: Pre-Paid Phone/Mobile Banking Submission -> Admin Verification Required.
     */
    public function storeManualPermission(Request $request)
    {
        $actor = Auth::user();
        if (!$actor->isStudent() && !$actor->hasAnyRole(['super-admin', 'university-administrator'])) {
            abort(403, 'Unauthorized.');
        }

        $todayStr = now()->toDateString();
        $validated = $request->validate([
            'exam_type' => ['required', 'in:midterm,final'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'exam_date' => ['required', 'date', "after_or_equal:{$todayStr}"],
            'payment_channel' => ['required', 'in:bkash,nagad,rocket,upay,bank'],
            'sender_phone' => ['required', 'string', 'min:6', 'max:25'],
            'transaction_id' => ['required', 'string', 'min:4', 'max:80'],
            'paid_amount' => ['required', 'numeric', 'min:1'],
            'student_note' => ['nullable', 'string', 'max:500'],
            'student_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $student = $actor->isStudent()
            ? $actor
            : User::where('account_type', 'student')->findOrFail($validated['student_id'] ?? 0);

        $semester = $this->resolveActiveSemester();
        if (!$semester) {
            return back()->with('error', 'No active running semester is currently configured.');
        }

        $courseReg = CourseRegistration::where('student_user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->where('course_id', $validated['course_id'])
            ->whereIn('status', ['registered', 'approved'])
            ->with('course')
            ->first();

        if (!$courseReg) {
            return back()->with('error', 'Selected course is not in your registered courses for this semester.')->withInput();
        }

        $cleanTrx = trim($validated['transaction_id']);
        $trxUsed = ExamPermission::where('transaction_id', $cleanTrx)
            ->whereIn('status', ['pending', 'approved'])
            ->exists()
            || Payment::where('transaction_reference', $cleanTrx)->exists();

        if ($trxUsed) {
            return back()->with('error', "Transaction ID '{$cleanTrx}' has already been submitted or verified.")->withInput();
        }

        $duplicate = ExamPermission::where('student_user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->where('course_id', $courseReg->course_id)
            ->where('exam_type', $validated['exam_type'])
            ->whereDate('exam_date', $validated['exam_date'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($duplicate) {
            return back()->with('error', "A permission request for {$courseReg->course?->code} on {$validated['exam_date']} is already pending or approved.");
        }

        $invoice = $this->financeService->syncSemesterInvoiceFromRegistrations($student, $semester);

        ExamPermission::create([
            'student_user_id' => $student->id,
            'semester_id' => $semester->id,
            'course_id' => $courseReg->course_id,
            'course_registration_id' => $courseReg->id,
            'student_invoice_id' => $invoice?->id,
            'exam_type' => $validated['exam_type'],
            'exam_date' => $validated['exam_date'],
            'submission_mode' => 'manual_prepaid_review',
            'payment_channel' => $validated['payment_channel'],
            'sender_phone' => trim($validated['sender_phone']),
            'transaction_id' => $cleanTrx,
            'paid_amount' => round((float) $validated['paid_amount'], 2),
            'status' => 'pending',
            'student_note' => $validated['student_note'] ?? null,
        ]);

        return redirect()->route('student.admit-card', array_filter([
            'semester_id' => $semester->id,
            'exam_type' => $validated['exam_type'],
            'student_id' => $actor->isStudent() ? null : $student->id,
        ]))->with('success', "Exam Permission request submitted for {$courseReg->course?->code} (Trx: {$cleanTrx}). Your QR code will appear once reviewed and approved by Accounts/Admin.");
    }

    /**
     * Build shared verification payload for both Public Verification HTML & Official PDF Slip.
     */
    protected function buildPublicVerificationData(Request $request, string $code): array
    {
        $cleanCode = trim($code);
        $permission = ExamPermission::with([
            'student.studentProfile.program',
            'student.studentProfile.department',
            'student.department',
            'course',
            'courseRegistration.section.room',
            'semester',
        ])->where('short_code', $cleanCode)->first();

        $institutionName = (string) SystemSetting::get('institution_name', 'Twin Campus International University');
        $campusAddress = Campus::first()?->address ?: '111/2 Academic Road, Innovation District, Dhaka-1230';
        $sigDataUri = $this->resolveAssetDataUri('images/auth-signature-transparent.png')
            ?? $this->resolveAssetDataUri('images/auth-signature.png');

        if (!$permission || !$permission->student || $permission->student->trashed()) {
            return [
                'found' => false,
                'permission' => null,
                'verifyState' => 'not_found',
                'signatureValid' => false,
                'studentPhotoUri' => null,
                'qrSvgDataUri' => null,
                'institutionName' => $institutionName,
                'campusAddress' => $campusAddress,
                'sigDataUri' => $sigDataUri,
            ];
        }

        $sigParam = (string) $request->query('v', '');
        $signatureValid = $sigParam !== '' && hash_equals($permission->buildSecureSignature(), $sigParam);

        $verifyState = match (true) {
            $permission->status === 'rejected' => 'rejected',
            $permission->status !== 'approved' => 'pending',
            $permission->isExpired() => 'expired',
            $permission->isValidToday() => 'valid_today',
            $permission->isUpcoming() => 'upcoming',
            default => 'expired',
        };

        $studentPhotoUri = $this->resolveAssetDataUri($permission->student->avatar_url);
        $qrSvgDataUri = $permission->canShowActiveQr()
            ? 'data:image/svg+xml;base64,' . base64_encode(
                \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(92)->margin(1)->generate($permission->public_verify_url)
            )
            : null;

        return compact(
            'permission', 'verifyState', 'signatureValid', 'studentPhotoUri',
            'qrSvgDataUri', 'institutionName', 'campusAddress', 'sigDataUri'
        ) + ['found' => true];
    }

    /**
     * Public Secure QR Verification Page (/exam-permission/{code}).
     * Displays non-sensitive exam hall verification data and strict single-day date validation.
     */
    public function verifyPublic(Request $request, string $code)
    {
        return view('student.exam-permission-verify-public', $this->buildPublicVerificationData($request, $code));
    }

    /**
     * Download Official White Public Exam Permission Verification PDF (/exam-permission/{code}/download).
     */
    public function downloadPublicPdf(Request $request, string $code)
    {
        $data = $this->buildPublicVerificationData($request, $code);
        if (!$data['found']) {
            abort(404, 'Exam permission verification record not found.');
        }

        $pdf = Pdf::loadView('student.exam-permission-verify-public-pdf', $data)->setPaper('a4', 'portrait');
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $data['permission']->short_code);

        return $pdf->download("Exam_Permission_{$safeCode}.pdf");
    }

    /**
     * Admin / Accounts / Examination Controller Review Queue (/admin/exam-permissions)
     */
    public function adminIndex(Request $request)
    {
        $statusFilter = $request->query('status', 'all');
        $examTypeFilter = $request->query('exam_type', 'all');
        $search = trim((string) $request->query('search', ''));

        $permissions = ExamPermission::with([
            'student.studentProfile.program',
            'course',
            'courseRegistration.section',
            'semester',
            'invoice',
            'reviewer',
        ])
            ->when(in_array($statusFilter, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when(in_array($examTypeFilter, ['midterm', 'final'], true), fn ($q) => $q->where('exam_type', $examTypeFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('short_code', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%")
                        ->orWhere('sender_phone', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%")
                                ->orWhere('official_id', 'like', "%{$search}%");
                        })
                        ->orWhereHas('course', function ($cq) use ($search) {
                            $cq->where('code', 'like', "%{$search}%")
                                ->orWhere('title', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'pending' => ExamPermission::where('status', 'pending')->count(),
            'approved' => ExamPermission::where('status', 'approved')->count(),
            'valid_today' => ExamPermission::where('status', 'approved')->whereDate('exam_date', now()->toDateString())->count(),
            'rejected' => ExamPermission::where('status', 'rejected')->count(),
        ];

        return view('admin.exam-permissions.index', compact('permissions', 'counts', 'statusFilter', 'examTypeFilter', 'search'));
    }

    /**
     * Admin Approve Exam Permission -> Issues 6-digit Short Code & 1-Day QR Pass (+ optional invoice payment credit).
     */
    public function approve(Request $request, ExamPermission $permission)
    {
        if ($permission->status === 'approved') {
            return back()->with('error', 'This exam permission is already approved.');
        }

        $verifier = Auth::user();
        $creditToInvoice = $request->boolean('credit_to_invoice', true);

        DB::transaction(function () use ($permission, $verifier, $creditToInvoice) {
            $paymentId = $permission->payment_id;
            $invoice = $permission->invoice ?? $this->financeService->syncSemesterInvoiceFromRegistrations($permission->student, $permission->semester);

            if ($creditToInvoice && !$paymentId && $invoice && (float) $invoice->due_amount > 0 && (float) $permission->paid_amount > 0) {
                $creditAmt = min((float) $permission->paid_amount, (float) $invoice->due_amount);
                if ($creditAmt > 0) {
                    $payment = $this->financeService->processPayment(
                        $invoice,
                        round($creditAmt, 2),
                        $permission->payment_channel,
                        $permission->transaction_id ?: ('ADMIN-PERM-' . Str::random(6)),
                        $verifier
                    );
                    $paymentId = $payment->id;
                }
            }

            $permission->update([
                'short_code' => $permission->short_code ?: ExamPermission::generateUniqueShortCode(),
                'qr_secret_token' => $permission->qr_secret_token ?: ExamPermission::generateSecretToken(),
                'student_invoice_id' => $invoice?->id ?? $permission->student_invoice_id,
                'payment_id' => $paymentId,
                'status' => 'approved',
                'rejection_reason' => null,
                'reviewed_by' => $verifier->id,
                'reviewed_at' => now(),
                'approved_at' => now(),
            ]);
        });

        $permission->refresh();
        return back()->with('success', "Approved Exam Permission for {$permission->student?->name} ({$permission->course?->code} on {$permission->exam_date?->format('d M Y')}). QR Code #{$permission->short_code} generated.");
    }

    /**
     * Admin Reject Exam Permission with explicit rejection reason visible to student.
     */
    public function reject(Request $request, ExamPermission $permission)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $permission->update([
            'status' => 'rejected',
            'rejection_reason' => trim($validated['rejection_reason']),
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Exam Permission for {$permission->student?->name} ({$permission->course?->code}) rejected.");
    }
}
