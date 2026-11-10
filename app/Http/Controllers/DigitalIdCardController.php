<?php

namespace App\Http\Controllers;

use App\Models\DigitalIdCard;
use App\Models\IdentityVerificationToken;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DigitalIdCardController extends Controller
{
    /**
     * View Digital ID Card inside user dashboard
     */
    public function index()
    {
        $user = Auth::user();

        // Automatically issue Official ID and Digital ID Card if profile is already approved
        if ($user->isProfileApproved() && (!$user->official_id || !$user->digitalIdCard()->exists())) {
            app(\App\Services\OfficialIdentityService::class)->generateOfficialId($user);
            $user->refresh();
        }

        $user->load([
            'officialIdentityRecord',
            'digitalIdCard',
            'studentProfile.department',
            'studentProfile.program',
            'facultyProfile.department',
            'facultyProfile.designation',
            'staffProfile.department',
            'staffProfile.designation',
            'department',
            'roles',
        ]);

        $card = $user->digitalIdCard;

        return view('digital-id.index', compact('user', 'card'));
    }

    /**
     * Download printable official PDF version of the Digital ID Card
     */
    public function downloadPdf()
    {
        $user = Auth::user()->load([
            'officialIdentityRecord',
            'digitalIdCard',
            'studentProfile.department',
            'studentProfile.program',
            'facultyProfile.department',
            'facultyProfile.designation',
            'staffProfile.department',
            'staffProfile.designation',
        ]);

        $card = $user->digitalIdCard;

        if (!$card || !$user->official_id) {
            return back()->with('error', 'Your official identity has not been approved yet. Complete and submit your profile.');
        }

        $pdf = Pdf::loadView('digital-id.pdf', compact('user', 'card'))
            ->setPaper([0, 0, 240, 380], 'portrait');

        return $pdf->download("TwinCampus_ID_{$user->official_id}.pdf");
    }

    /**
     * Public Verification Page when QR Code is scanned
     * Displays approved, non-sensitive identity credentials
     */
    public function verifyPublic(string $token)
    {
        $verification = IdentityVerificationToken::with(['user', 'digitalIdCard', 'user.department'])
            ->where('token', $token)
            ->first();

        if (!$verification || !$verification->digitalIdCard || !$verification->digitalIdCard->is_active || !$verification->user || $verification->user->trashed() || $verification->user->status !== 'active') {
            return view('digital-id.verify-public', [
                'isValid' => false,
                'message' => 'Invalid, revoked, or expired institutional verification token. This ID card could not be validated.',
            ]);
        }

        $user = $verification->user;
        $card = $verification->digitalIdCard;

        return view('digital-id.verify-public', [
            'isValid' => true,
            'user' => $user,
            'card' => $card,
            'department' => $user->department?->name ?? 'General Administration',
            'officialId' => $card->official_id,
            'issueDate' => $card->issue_date,
            'expiryDate' => $card->expiry_date,
            'status' => 'OFFICIALLY VERIFIED & ACTIVE',
        ]);
    }
}

