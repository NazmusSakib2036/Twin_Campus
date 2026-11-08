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

            $currentYear = date('Y');
            $count = StudentInvoice::whereYear('created_at', $currentYear)->count() + 1;
            $invoiceNumber = "INV-{$currentYear}-" . str_pad((string) $count, 5, '0', STR_PAD_LEFT);

            // Calculate tuition based on registered credits
            $registeredCourses = $student->courseRegistrations()
                ->where('semester_id', $semester->id)
                ->with('course')
                ->get();

            $totalCredits = $registeredCourses->sum(fn($cr) => $cr->course?->credit_hours ?? 3.0);
            if ($totalCredits == 0) {
                $totalCredits = 12.0; // Standard 4-course default
            }

            // Fee rates (configurable or defaults)
            $perCreditFee = 2500.00; // 2500 BDT per credit
            $semesterActivityFee = 3500.00;
            $labFacilityFee = 2500.00;
            $libraryFee = 1000.00;

            $tuitionTotal = $totalCredits * $perCreditFee;
            $subtotal = $tuitionTotal + $semesterActivityFee + $labFacilityFee + $libraryFee;

            // Check waiver
            $waiver = StudentWaiver::where('student_user_id', $student->id)
                ->where('semester_id', $semester->id)
                ->where('status', 'approved')
                ->first();

            $discountPct = $waiver ? (float) $waiver->discount_percentage : 0.0;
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
        ?User $verifier = null
    ): Payment {
        return DB::transaction(function () use ($invoice, $amount, $paymentMethod, $transactionReference, $verifier) {
            if ($amount <= 0) {
                throw new Exception('Payment amount must be greater than zero.');
            }

            if ($amount > $invoice->due_amount) {
                throw new Exception("Payment amount exceeds outstanding due (BDT {$invoice->due_amount}).");
            }

            $currentYear = date('Y');
            $count = Payment::whereYear('created_at', $currentYear)->count() + 1;
            $paymentNumber = "PAY-{$currentYear}-" . str_pad((string) $count, 5, '0', STR_PAD_LEFT);

            $trxRef = $transactionReference ?: strtoupper($paymentMethod) . '-' . strtoupper(Str::random(10));

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'student_invoice_id' => $invoice->id,
                'student_user_id' => $invoice->student_user_id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'transaction_reference' => $trxRef,
                'payment_gateway' => $paymentMethod,
                'gateway_response' => [
                    'gateway' => $paymentMethod,
                    'status' => 'SUCCESS',
                    'auth_code' => Str::random(12),
                    'trx_id' => $trxRef,
                    'timestamp' => now()->toIso8601String(),
                ],
                'payment_date' => now(),
                'status' => 'completed',
                'verified_by' => $verifier?->id,
                'verified_at' => now(),
                'notes' => 'Online payment successfully processed.',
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
}

