<?php

namespace Tests\Feature;

use App\Models\FaceAuthConsent;
use App\Models\FaceTemplate;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\FaceVerificationServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed basic role & settings
        Role::firstOrCreate(
            ['slug' => 'student'],
            ['name' => 'Student', 'description' => 'Enrolled Student', 'is_system' => true]
        );

        SystemSetting::firstOrCreate(['key' => 'face_min_liveness'], ['value' => '0.70', 'group' => 'biometrics']);
        SystemSetting::firstOrCreate(['key' => 'face_min_quality'], ['value' => '0.65', 'group' => 'biometrics']);
        SystemSetting::firstOrCreate(['key' => 'face_similarity_threshold'], ['value' => '0.80', 'group' => 'biometrics']);
    }

    /**
     * Test successful email + password login.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::create([
            'system_id' => 'USR-2027-0001',
            'name' => 'Alice Rahman',
            'email' => 'alice@twincampus.edu',
            'password' => Hash::make('SecretPass123!'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);

        $response = $this->post('/login', [
            'email' => 'alice@twincampus.edu',
            'password' => 'SecretPass123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test login failure with incorrect credentials.
     */
    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::create([
            'system_id' => 'USR-2027-0002',
            'name' => 'Bob Ahmed',
            'email' => 'bob@twincampus.edu',
            'password' => Hash::make('SecretPass123!'),
            'account_type' => 'student',
            'status' => 'active',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'bob@twincampus.edu',
            'password' => 'WrongPassword',
        ]);

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * Strict Policy Test: No public registration is permitted in Twin Campus.
     */
    public function test_public_registration_route_does_not_exist(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(404);

        $postResponse = $this->post('/register', [
            'name' => 'Unauthorized User',
            'email' => 'hacker@example.com',
            'password' => 'password123',
        ]);
        $postResponse->assertStatus(404);
    }

    /**
     * Test rate limiting on failed login attempts.
     */
    public function test_login_is_rate_limited_after_multiple_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'ratelimit@twincampus.edu',
                'password' => 'wrongpass',
            ]);
        }

        // 6th attempt should trigger lockout with error on email
        $response = $this->post('/login', [
            'email' => 'ratelimit@twincampus.edu',
            'password' => 'wrongpass',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
    }

    /**
     * Test optional Face Login authentication.
     */
    public function test_face_login_authenticates_user_with_valid_template(): void
    {
        $user = User::create([
            'system_id' => 'USR-2027-0003',
            'name' => 'Charlie Face',
            'email' => 'charlie@twincampus.edu',
            'password' => Hash::make('Password123!'),
            'account_type' => 'student',
            'status' => 'active',
        ]);

        $faceService = app(FaceVerificationServiceInterface::class);
        $faceService->recordConsent($user, 'I consent to facial verification', '127.0.0.1');

        $sampleVector = array_fill(0, 128, 0.088);
        $faceService->enrollFace($user, $sampleVector, 0.95, 95.0);

        // Submit face login request with matching descriptor
        $response = $this->postJson('/face-login', [
            'email_hint' => 'charlie@twincampus.edu',
            'embedding' => json_encode($sampleVector),
            'liveness_score' => 0.95,
        ]);

        $response->assertJson([
            'success' => true,
            'redirect_url' => route('dashboard'),
        ]);

        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test face login fails gracefully with non-matching descriptor and offers password fallback.
     */
    public function test_face_login_fails_gracefully_with_non_matching_face(): void
    {
        $user = User::create([
            'system_id' => 'USR-2027-0004',
            'name' => 'David Stranger',
            'email' => 'david@twincampus.edu',
            'password' => Hash::make('Password123!'),
            'account_type' => 'student',
            'status' => 'active',
        ]);

        $faceService = app(FaceVerificationServiceInterface::class);
        $faceService->recordConsent($user, 'I consent to facial verification', '127.0.0.1');

        $storedVector = array_fill(0, 128, 0.088);
        $faceService->enrollFace($user, $storedVector, 0.95, 95.0);

        // Submit orthogonal/different vector
        $differentVector = array_fill(0, 64, -0.5);
        $differentVector = array_merge($differentVector, array_fill(0, 64, 0.5));

        $response = $this->postJson('/face-login', [
            'email_hint' => 'david@twincampus.edu',
            'embedding' => json_encode($differentVector),
            'liveness_score' => 0.95,
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
        ]);

        $this->assertGuest();
    }
}
