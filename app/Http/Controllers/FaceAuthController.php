<?php

namespace App\Http\Controllers;

use App\Services\FaceVerificationServiceInterface;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FaceAuthController extends Controller
{
    protected FaceVerificationServiceInterface $faceService;

    public function __construct(FaceVerificationServiceInterface $faceService)
    {
        $this->faceService = $faceService;
    }

    /**
     * Display face verification status and enrollment interface
     */
    public function index()
    {
        $user = Auth::user()->load(['faceAuthConsent', 'faceTemplate', 'faceLogs']);
        return view('face-auth.index', compact('user'));
    }

    /**
     * Store explicit biometric consent
     */
    public function storeConsent(Request $request)
    {
        $request->validate([
            'consent_given' => ['required', 'accepted'],
        ]);

        $consentText = 'I hereby grant explicit, informed consent to Twin Campus to process my facial features exclusively for secure institutional identity verification and optional face login. I understand raw photographs are not stored and my mathematical template is cryptographically protected and removable at any time.';

        $this->faceService->recordConsent(Auth::user(), $consentText, $request->ip());

        return redirect()->route('face-auth.index')->with('success', 'Biometric consent recorded. You may now proceed with face enrollment.');
    }

    /**
     * Enroll face template
     */
    public function enroll(Request $request)
    {
        $request->validate([
            'embedding' => ['required', 'string'],
            'liveness_score' => ['required', 'numeric', 'min:0', 'max:1'],
            'quality_score' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        $user = Auth::user();
        $embedding = $request->input('embedding');
        $liveness = (float) $request->input('liveness_score', 0.90);
        $quality = (float) $request->input('quality_score', 0.88);

        try {
            $this->faceService->enrollFace($user, $embedding, $liveness, $quality);
            return response()->json([
                'success' => true,
                'message' => 'Facial verification template successfully encrypted and activated.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Live verification test
     */
    public function verifyTest(Request $request)
    {
        $request->validate([
            'embedding' => ['required', 'string'],
            'liveness_score' => ['required', 'numeric', 'min:0', 'max:1'],
        ]);

        $user = Auth::user();
        $embedding = $request->input('embedding');
        $liveness = (float) $request->input('liveness_score');

        $result = $this->faceService->verifyFace($user, $embedding, $liveness);

        return response()->json($result);
    }

    /**
     * Remove biometric face data
     */
    public function remove()
    {
        $this->faceService->removeFaceTemplate(Auth::user());
        return redirect()->route('face-auth.index')->with('info', 'Your enrolled face template has been completely deleted and face login disabled.');
    }
}

