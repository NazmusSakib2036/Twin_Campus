<?php

namespace App\Services;

use App\Models\User;

interface FaceVerificationServiceInterface
{
    /**
     * Record explicit user consent for facial biometric processing
     */
    public function recordConsent(User $user, string $consentText, string $ipAddress): bool;

    /**
     * Revoke biometric consent and remove face data
     */
    public function revokeConsent(User $user): bool;

    /**
     * Enroll face template from client biometric embedding & liveness data
     */
    public function enrollFace(User $user, string|array $embeddingData, float $livenessScore, float $qualityScore): bool;

    /**
     * Verify whether probe face matches enrolled template of a specific user
     */
    public function verifyFace(User $user, string|array $probeEmbedding, float $livenessScore): array;

    /**
     * Authenticate an enrolled user for face login
     */
    public function authenticateFace(string|array $probeEmbedding, float $livenessScore, ?string $emailHint = null): ?User;

    /**
     * Remove enrolled face template and disable face authentication
     */
    public function removeFaceTemplate(User $user): bool;
}

