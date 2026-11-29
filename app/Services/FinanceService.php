<?php

namespace App\Services;

use App\Models\FeeStructure;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\StudentWaiver;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinanceService
{
    /**
     * Generate semester invoice for a student based on registered courses & fee structures
     */
    public function generateSemesterInvoice(User $student, Semester $semester): StudentInvoice
    {
        return DB::transaction(function () use ($student, $semester) {
            // Check if invoice already exists
            $existing = StudentInvoice::where('student_user_id', $student->id)
                ->where('semester_id', $semester->id)
                ->first();

            if ($existing) {
                return $existing;
            }

            $invoiceNumber = StudentInvoice::generateUniqueInvoiceNumber();

            // Calculate tuition based strictly on active registered credits
            $registeredCourses = $student->courseRegistrations()
                ->where('semester_id', $semester->id)
                ->whereIn('status', ['registered', 'approved'])
                ->with('course')
                ->get();

            $totalCredits = (float) $registeredCourses->sum(fn($cr) => $cr->course?->credit_hours ?? 3.0);
            if ($totalCredits == 0.0) {
                $totalCredits = 12.0; // Direct manual invoice fallback
            }

            // Load assigned Cost Package if any (preserve default 2500/3500/2500/1000 when unassigned for legacy compatibility)
            $student->loadMissing('studentProfile.costPackage');
            $costPackage = $student->studentProfile?->costPackage;

            // Check waiver first
            $waiver = StudentWaiver::where('student_user_id', $student->id)
                ->where('semester_id', $semester->id)
                ->where('status', 'approved')
                ->first();

            if (!$waiver) {
                // Fallback to student's latest approved standing waiver if no semester-specific override exists
                $waiver = StudentWaiver::where('student_user_id', $student->id)
                    ->where('status', 'approved')
                    ->latest('id')
                    ->first();
            }

            $discountPct = $waiver ? (float) $waiver->discount_percentage : 0.0;

            if ($costPackage) {
                $perCreditFee = (float) $costPackage->per_credit_fee;
                $semesterFee = (float) $costPackage->semester_fee;

                $tuitionTotal = $totalCredits * $perCreditFee;
                $subtotal = $tuitionTotal + $semesterFee;
                $waiverAmount = round(($tuitionTotal * ($discountPct / 100.0)), 2);
                $payableAmount = $subtotal - $waiverAmount;

                $invoice = StudentInvoice::create([
                    'invoice_number' => $invoiceNumber,
                    'student_user_id' => $student->id,
                    'semester_id' => $semester->id,
                    'total_amount' => $subtotal,
                    'waiver_amount' => $waiverAmount,
                    'payable_amount' => $payableAmount,
                    'paid_amount' => 0.00,
                    'due_amount' => $payableAmount,
                    'issue_date' => Carbon::now(),
                    'due_date' => Carbon::now()->addDays(30),
                    'status' => 'unpaid',
                ]);

                InvoiceItem::create([
                    'student_invoice_id' => $invoice->id,
                    'fee_type' => 'tuition',
                    'description' => "Total Course Fee ({$totalCredits} Credits @ BDT " . number_format($perCreditFee, 0) . "/Credit)",
                    'amount' => $tuitionTotal,
                ]);

                InvoiceItem::create([
                    'student_invoice_id' => $invoice->id,
                    'fee_type' => 'semester',
                    'description' => 'Semester Fee',
                    'amount' => $semesterFee,
                ]);

                return $invoice;
            }

            // Default fallback rates when no CostPackage is attached
            $perCreditFee = 2500.00; // 2500 BDT per credit
            $semesterActivityFee = 3500.00;
            $labFacilityFee = 2500.00;
            $libraryFee = 1000.00;

            $tuitionTotal = $totalCredits * $perCreditFee;
            $subtotal = $tuitionTotal + $semesterActivityFee + $labFacilityFee + $libraryFee;

            $waiverAmount = round(($tuitionTotal * ($discountPct / 100.0)), 2);
            $payableAmount = $subtotal - $waiverAmount;

            $invoice = StudentInvoice::create([
                'invoice_number' => $invoiceNumber,
                'student_user_id' => $student->id,
                'semester_id' => $semester->id,
                'total_amount' => $subtotal,
                'waiver_amount' => $waiverAmount,
                'payable_amount' => $payableAmount,
                'paid_amount' => 0.00,
                'due_amount' => $payableAmount,
                'issue_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays(30),
                'status' => 'unpaid',
            ]);

            // Add line items
            InvoiceItem::create([
                'student_invoice_id' => $invoice->id,
                'fee_type' => 'tuition',
                'description' => "Tuition Fee ({$totalCredits} Credits @ BDT 2,500/Credit)",
                'amount' => $tuitionTotal,
            ]);

            InvoiceItem::create([
                'student_invoice_id' => $invoice->id,
                'fee_type' => 'semester',
                'description' => 'Semester Activity & Facility Fee',
                'amount' => $semesterActivityFee,
            ]);

            InvoiceItem::create([
                'student_invoice_id' => $invoice->id,
                'fee_type' => 'lab',
                'description' => 'Computer Lab & Cloud Sandbox Access Fee',
                'amount' => $labFacilityFee,
            ]);

            InvoiceItem::create([
                'student_invoice_id' => $invoice->id,
                'fee_type' => 'library',
                'description' => 'Digital Library & Research Database Access Fee',
                'amount' => $libraryFee,
            ]);

            return $invoice;
        });
    }

    /**
     * Process a student payment (bKash, Nagad, Bank, Cash, Card)
     */
    public function processPayment(
        StudentInvoice $invoice,
        float $amount,
        string $paymentMethod,
        ?string $transactionReference = null,
        ?User $verifier = null,
        ?string $payerNumber = null,
        ?string $paymentNotes = null
    ): Payment {
        return DB::transaction(function () use ($invoice, $amount, $paymentMethod, $transactionReference, $verifier, $payerNumber, $paymentNotes) {
            if ($amount <= 0) {
                throw new Exception('Payment amount must be greater than zero.');
            }

            if ($amount > $invoice->due_amount) {
                throw new Exception("Payment amount exceeds outstanding due (BDT {$invoice->due_amount}).");
            }

            $paymentNumber = Payment::generateUniquePaymentNumber();

            $trxRef = trim((string) $transactionReference) !== ''
                ? trim((string) $transactionReference)
                : strtoupper($paymentMethod) . '-' . strtoupper(Str::random(10));

            $cleanPayerNo = trim((string) $payerNumber);
            $cleanNotes = trim((string) $paymentNotes);

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'student_invoice_id' => $invoice->id,
                'student_user_id' => $invoice->student_user_id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'transaction_reference' => $trxRef,
                'payment_gateway' => $paymentMethod,
                'gateway_response' => array_filter([
                    'gateway' => $paymentMethod,
                    'status' => 'SUCCESS',
                    'auth_code' => Str::random(12),
                    'trx_id' => $trxRef,
                    'payer_number' => $cleanPayerNo !== '' ? $cleanPayerNo : null,
                    'timestamp' => now()->toIso8601String(),
                ], fn ($v) => $v !== null),
                'payment_date' => now(),
                'status' => 'completed',
                'verified_by' => $verifier?->id,
                'verified_at' => now(),
                'notes' => $cleanNotes !== '' ? $cleanNotes : 'Online payment successfully processed.',
            ]);

            // Update Invoice balance
            $newPaid = $invoice->paid_amount + $amount;
            $newDue = max(0, $invoice->payable_amount - $newPaid);
            $newStatus = ($newDue <= 0.01) ? 'paid' : 'partially_paid';

            $invoice->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }

    /**
     * Calculate 40% / 30% / 30% installment payables and remaining dues against a semester charge.
     */
    public function calculateInstallmentBreakdown(float $chargePresentSemester, float $previousDues, float $receivedAmount): array
    {
        $totalReceivable = round($chargePresentSemester + $previousDues, 2);
        $presentDues = round($totalReceivable - $receivedAmount, 2);

        $firstPayable = round($chargePresentSemester * 0.40, 2);
        $secondPayable = round($chargePresentSemester * 0.30, 2);
        $thirdPayable = round($chargePresentSemester - $firstPayable - $secondPayable, 2);

        // Apply payments first toward previous dues, then sequentially across the 3 installments
        $pool = max(0.0, $receivedAmount - max(0.0, $previousDues));

        $firstPaid = min($firstPayable, $pool);
        $firstDue = round(max(0.0, $firstPayable - $firstPaid), 2);
        $pool = max(0.0, $pool - $firstPaid);

        $secondPaid = min($secondPayable, $pool);
        $secondDue = round(max(0.0, $secondPayable - $secondPaid), 2);
        $pool = max(0.0, $pool - $secondPaid);

        $thirdPaid = min($thirdPayable, $pool);
        $thirdDue = round(max(0.0, $thirdPayable - $thirdPaid), 2);

        return [
            'charge_present' => round($chargePresentSemester, 2),
            'previous_dues' => round($previousDues, 2),
            'total_receivable' => $totalReceivable,
            'total_received' => round($receivedAmount, 2),
            'present_dues' => $presentDues,
            'first_payable' => $firstPayable,
            'first_dues' => $firstDue,
            'second_payable' => $secondPayable,
            'second_dues' => $secondDue,
            'third_payable' => $thirdPayable,
            'third_dues' => $thirdDue,
        ];
    }

    /**
     * Synchronize (create, recalculate, or remove empty unpaid) semester invoice
     * strictly from a student's actual active CourseRegistrations.
     */
    public function syncSemesterInvoiceFromRegistrations(User $student, Semester $semester): ?StudentInvoice
    {
        return DB::transaction(function () use ($student, $semester) {
            $registeredCourses = $student->courseRegistrations()
                ->where('semester_id', $semester->id)
                ->whereIn('status', ['registered', 'approved'])
                ->with('course')
                ->get();

            $existing = StudentInvoice::where('student_user_id', $student->id)
                ->where('semester_id', $semester->id)
                ->first();

            if ($registeredCourses->isEmpty()) {
                if ($existing && (float) $existing->paid_amount <= 0.001) {
                    $existing->items()->delete();
                    $existing->forceDelete();
                    return null;
                }
                return $existing;
            }

            $totalCredits = (float) $registeredCourses->sum(fn ($cr) => (float) ($cr->course?->credit_hours ?? 0));

            $student->loadMissing('studentProfile.costPackage');
            $costPackage = $student->studentProfile?->costPackage;

            $waiver = StudentWaiver::where('student_user_id', $student->id)
                ->where('semester_id', $semester->id)
                ->where('status', 'approved')
                ->first()
                ?? StudentWaiver::where('student_user_id', $student->id)
                    ->where('status', 'approved')
                    ->latest('id')
                    ->first();

            $discountPct = $waiver ? (float) $waiver->discount_percentage : 0.0;

            if ($costPackage) {
                $perCreditFee = (float) $costPackage->per_credit_fee;
                $semesterFee = (float) $costPackage->semester_fee;
                $tuitionTotal = round($totalCredits * $perCreditFee, 2);
                $subtotal = round($tuitionTotal + $semesterFee, 2);
                $lineItems = [
                    ['fee_type' => 'tuition', 'description' => "Total Course Fee ({$totalCredits} Credits @ BDT " . number_format($perCreditFee, 0) . "/Credit)", 'amount' => $tuitionTotal],
                    ['fee_type' => 'semester', 'description' => 'Semester Fee', 'amount' => $semesterFee],
                ];
            } else {
                $perCreditFee = 2500.00;
                $semesterActivityFee = 3500.00;
                $labFacilityFee = 2500.00;
                $libraryFee = 1000.00;
                $tuitionTotal = round($totalCredits * $perCreditFee, 2);
                $subtotal = round($tuitionTotal + $semesterActivityFee + $labFacilityFee + $libraryFee, 2);
                $lineItems = [
                    ['fee_type' => 'tuition', 'description' => "Tuition Fee ({$totalCredits} Credits @ BDT 2,500/Credit)", 'amount' => $tuitionTotal],
                    ['fee_type' => 'semester', 'description' => 'Semester Activity & Facility Fee', 'amount' => $semesterActivityFee],
                    ['fee_type' => 'lab', 'description' => 'Computer Lab & Cloud Sandbox Access Fee', 'amount' => $labFacilityFee],
                    ['fee_type' => 'library', 'description' => 'Digital Library & Research Database Access Fee', 'amount' => $libraryFee],
                ];
            }

            $waiverAmount = round($tuitionTotal * ($discountPct / 100.0), 2);
            $payableAmount = round($subtotal - $waiverAmount, 2);

            if ($existing) {
                $paid = (float) $existing->paid_amount;
                $due = round(max(0.0, $payableAmount - $paid), 2);
                $status = ($due <= 0.01) ? 'paid' : ($paid > 0 ? 'partially_paid' : 'unpaid');

                $existing->update([
                    'total_amount' => $subtotal,
                    'waiver_amount' => $waiverAmount,
                    'payable_amount' => $payableAmount,
                    'due_amount' => $due,
                    'status' => $status,
                ]);
                $existing->items()->delete();
                foreach ($lineItems as $item) {
                    $existing->items()->create($item);
                }
                return $existing;
            }

            $invoice = StudentInvoice::create([
                'invoice_number' => StudentInvoice::generateUniqueInvoiceNumber(),
                'student_user_id' => $student->id,
                'semester_id' => $semester->id,
                'total_amount' => $subtotal,
                'waiver_amount' => $waiverAmount,
                'payable_amount' => $payableAmount,
                'paid_amount' => 0.00,
                'due_amount' => $payableAmount,
                'issue_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays(30),
                'status' => 'unpaid',
            ]);
            foreach ($lineItems as $item) {
                $invoice->items()->create($item);
            }
            return $invoice;
        });
    }
}

