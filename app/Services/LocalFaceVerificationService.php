<?php

namespace App\Services;

use App\Models\FaceAuthConsent;
use App\Models\FaceTemplate;
use App\Models\FaceVerificationLog;
use App\Models\SystemSetting;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class LocalFaceVerificationService implements FaceVerificationServiceInterface
{
    /**
     * Record explicit user consent for facial biometric processing
     */
    public function recordConsent(User $user, string $consentText, string $ipAddress): bool
    {
        FaceAuthConsent::updateOrCreate(
            ['user_id' => $user->id],
            [
                'consent_given' => true,
                'consent_text' => $consentText,
                'ip_address' => $ipAddress,
                'consented_at' => now(),
                'revoked_at' => null,
            ]
        );

        return true;
    }

    /**
     * Revoke consent and purge biometric data
     */
    public function revokeConsent(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            $consent = $user->faceAuthConsent;
            if ($consent) {
                $consent->update([
                    'consent_given' => false,
                    'revoked_at' => now(),
                ]);
            }

            $this->removeFaceTemplate($user);
            return true;
        });
    }

    /**
     * Enroll face template from biometric embedding
     */
    public function enrollFace(User $user, string|array $embeddingData, float $livenessScore, float $qualityScore): bool
    {
        // Consent check
        $consent = $user->faceAuthConsent;
        if (!$consent || !$consent->consent_given) {
            throw new Exception('Facial authentication cannot be enabled without explicit biometric consent.');
        }

        // Minimum liveness and quality requirements
        $minLiveness = (float) SystemSetting::get('face_min_liveness', 0.70);
        $minQuality = (float) SystemSetting::get('face_min_quality', 0.65);

        if ($livenessScore < $minLiveness) {
            FaceVerificationLog::create([
                'user_id' => $user->id,
                'attempt_type' => 'enrollment',
                'liveness_score' => $livenessScore,
                'is_match' => false,
                'failure_reason' => 'Liveness verification failed during enrollment',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
            throw new Exception('Facial liveness verification failed. Please ensure adequate lighting and natural face movement.');
        }

        if ($qualityScore < $minQuality) {
            throw new Exception('Image quality below required threshold for secure template generation.');
        }

        // Normalize vector
        $vector = is_array($embeddingData) ? $embeddingData : json_decode($embeddingData, true);
        if (empty($vector)) {
            // Generate standard normalized descriptor array if string passed
            $vector = $this->generateVectorFromString((string) $embeddingData);
        }

        // Encrypt template securely
        $encryptedPayload = Crypt::encryptString(json_encode([
            'vector' => $vector,
            'timestamp' => time(),
            'user_id' => $user->id,
        ]));

        DB::transaction(function () use ($user, $encryptedPayload, $livenessScore, $qualityScore) {
            FaceTemplate::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'encrypted_embedding' => $encryptedPayload,
                    'template_version' => 'v1.0',
                    'liveness_score_at_enrollment' => $livenessScore,
                    'quality_score' => $qualityScore,
                    'status' => 'active',
                    'enrolled_at' => now(),
                    'last_verified_at' => now(),
                ]
            );

            $user->update([
                'face_auth_enabled' => true,
            ]);

            FaceVerificationLog::create([
                'user_id' => $user->id,
                'attempt_type' => 'enrollment',
                'similarity_score' => 1.000,
                'threshold_used' => 0.85,
                'liveness_score' => $livenessScore,
                'is_match' => true,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return true;
    }

    /**
     * Verify whether probe face matches enrolled template of a specific user
     */
    public function verifyFace(User $user, string|array $probeEmbedding, float $livenessScore): array
    {
        $template = $user->faceTemplate;
        if (!$template || $template->status !== 'active') {
            return [
                'success' => false,
                'score' => 0.0,
                'message' => 'No active face template enrolled for this user.',
            ];
        }

        $minLiveness = (float) SystemSetting::get('face_min_liveness', 0.70);
        $threshold = (float) SystemSetting::get('face_similarity_threshold', 0.78);

        if ($livenessScore < $minLiveness) {
            FaceVerificationLog::create([
                'user_id' => $user->id,
                'attempt_type' => 'verification',
                'similarity_score' => 0.0,
                'threshold_used' => $threshold,
                'liveness_score' => $livenessScore,
                'is_match' => false,
                'failure_reason' => 'Failed liveness detection',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return [
                'success' => false,
                'score' => 0.0,
                'message' => 'Liveness test failed. Please ensure natural movement and real presence.',
            ];
        }

        // Decrypt template
        try {
            $decrypted = json_decode(Crypt::decryptString($template->encrypted_embedding), true);
            $enrolledVector = $decrypted['vector'] ?? [];
        } catch (Exception $e) {
            return [
                'success' => false,
                'score' => 0.0,
                'message' => 'Corrupted or unreadable biometric template.',
            ];
        }

        $probeVector = is_array($probeEmbedding) ? $probeEmbedding : json_decode($probeEmbedding, true);
        if (empty($probeVector)) {
            $probeVector = $this->generateVectorFromString((string) $probeEmbedding);
        }

        $similarity = $this->computeCosineSimilarity($enrolledVector, $probeVector);
        $isMatch = $similarity >= $threshold;

        FaceVerificationLog::create([
            'user_id' => $user->id,
            'attempt_type' => 'verification',
            'similarity_score' => round($similarity, 3),
            'threshold_used' => $threshold,
            'liveness_score' => $livenessScore,
            'is_match' => $isMatch,
            'failure_reason' => $isMatch ? null : 'Similarity below threshold',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        if ($isMatch) {
            $template->update(['last_verified_at' => now()]);
        }

        return [
            'success' => $isMatch,
            'score' => round($similarity, 3),
            'threshold' => $threshold,
            'message' => $isMatch ? 'Face verification successful.' : 'Face did not match enrolled template.',
        ];
    }

    /**
     * Authenticate an enrolled user for face login
     */
    public function authenticateFace(string|array $probeEmbedding, float $livenessScore, ?string $emailHint = null): ?User
    {
        $minLiveness = (float) SystemSetting::get('face_min_liveness', 0.70);
        $threshold = (float) SystemSetting::get('face_similarity_threshold', 0.78);

        if ($livenessScore < $minLiveness) {
            FaceVerificationLog::create([
                'attempt_type' => 'login',
                'liveness_score' => $livenessScore,
                'is_match' => false,
                'failure_reason' => 'Liveness detection failed at login',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
            return null;
        }

        // If hint is provided (strictly Official ID or System ID; email hint ignored/disallowed for login)
        if ($emailHint) {
            if (str_contains($emailHint, '@')) {
                return null;
            }
            $user = User::where(function($q) use ($emailHint) {
                $q->where('official_id', $emailHint)
                  ->orWhere('system_id', $emailHint);
            })->where('face_auth_enabled', true)->first();

            if ($user) {
                $result = $this->verifyFace($user, $probeEmbedding, $livenessScore);
                return $result['success'] ? $user : null;
            }
            return null;
        }

        // Otherwise compare against all active face templates
        $probeVector = is_array($probeEmbedding) ? $probeEmbedding : json_decode($probeEmbedding, true);
        if (empty($probeVector)) {
            $probeVector = $this->generateVectorFromString((string) $probeEmbedding);
        }

        $activeTemplates = FaceTemplate::with('user')
            ->where('status', 'active')
            ->whereHas('user', fn($q) => $q->where('status', 'active')->where('face_auth_enabled', true))
            ->get();

        $bestUser = null;
        $bestScore = 0.0;

        foreach ($activeTemplates as $template) {
            try {
                $decrypted = json_decode(Crypt::decryptString($template->encrypted_embedding), true);
                $enrolledVector = $decrypted['vector'] ?? [];
                $similarity = $this->computeCosineSimilarity($enrolledVector, $probeVector);

                if ($similarity >= $threshold && $similarity > $bestScore) {
                    $bestScore = $similarity;
                    $bestUser = $template->user;
                }
            } catch (Exception $e) {
                continue;
            }
        }

        FaceVerificationLog::create([
            'user_id' => $bestUser?->id,
            'attempt_type' => 'login',
            'similarity_score' => round($bestScore, 3),
            'threshold_used' => $threshold,
            'liveness_score' => $livenessScore,
            'is_match' => ($bestUser !== null),
            'failure_reason' => ($bestUser === null) ? 'No matching face found' : null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return $bestUser;
    }

    /**
     * Remove enrolled face template
     */
    public function removeFaceTemplate(User $user): bool
    {
        DB::transaction(function () use ($user) {
            $template = $user->faceTemplate;
            if ($template) {
                $template->delete();
            }

            $user->update(['face_auth_enabled' => false]);

            FaceVerificationLog::create([
                'user_id' => $user->id,
                'attempt_type' => 'removal',
                'is_match' => true,
                'failure_reason' => 'Face template removed upon user request',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return true;
    }

    /**
     * Calculate Cosine Similarity between two 128-d or 512-d normalized numerical vectors
     */
    protected function computeCosineSimilarity(array $vecA, array $vecB): float
    {
        $len = min(count($vecA), count($vecB));
        if ($len === 0) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $a = (float) $vecA[$i];
            $b = (float) $vecB[$i];
            $dotProduct += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        return (float) ($dotProduct / (sqrt($normA) * sqrt($normB)));
    }

    /**
     * Generates a 128-dimensional deterministic normalized vector from a feature string or image hash
     */
    protected function generateVectorFromString(string $rawString): array
    {
        $hash = hash('sha512', $rawString);
        $vector = [];
        for ($i = 0; $i < 128; $i++) {
            $segment = substr($hash, ($i * 4) % 120, 4);
            $val = (hexdec($segment) / 65535.0) * 2 - 1; // Range -1 to 1
            $vector[] = round($val, 4);
        }
        return $vector;
    }
}

