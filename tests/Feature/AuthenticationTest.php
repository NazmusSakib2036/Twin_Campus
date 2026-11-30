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
        Role::firstOrCreate(
            ['slug' => 'student'],
            ['name' => 'Student', 'description' => 'Enrolled Student', 'is_system' => true]
        );

        SystemSetting::firstOrCreate(['key' => 'face_min_liveness'], ['value' => '0.70', 'group' => 'biometrics']);
        SystemSetting::firstOrCreate(['key' => 'face_min_quality'], ['value' => '0.65', 'group' => 'biometrics']);
        SystemSetting::firstOrCreate(['key' => 'face_similarity_threshold'], ['value' => '0.80', 'group' => 'biometrics']);
    }

    /**
     * Login page renders cleanly without Quick Role ID Switcher or prefilled demo credentials.
     */
    public function test_login_page_renders_professionally_without_quick_role_switcher(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Institutional Sign In')
            ->assertSee('Sign In with Face Verification')
            ->assertSee('data-theme-btn="dark"', false)
            ->assertDontSee('Quick Role ID Switcher')
            ->assertDontSee('fillCredentials(')
            ->assertDontSee('value="password"', false);
    }

    /**
     * Authenticated user can persist theme preference and receive user-theme meta on layout.
     */
    public function test_authenticated_user_can_update_theme_preference(): void
    {
        $user = User::create([
            'system_id' => '412601600088',
            'official_id' => '412601600088',
            'name' => 'Theme Tester',
            'email' => 'theme@twincampus.edu',
            'password' => Hash::make('SecretPass123!'),
            'account_type' => 'student',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->postJson('/profile/theme', ['theme_preference' => 'dark'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertEquals('dark', $user->fresh()->theme_preference);

        $this->actingAs($user->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('<meta name="user-theme" content="dark">', false);
    }

    /**
     * Users sign in strictly using their hyphen-free University Official/System ID + password.
     */
    public function test_user_can_login_with_valid_university_id_and_password(): void
    {
        $user = User::create([
            'system_id' => '412601600001',
            'official_id' => '412601600001',
            'name' => 'Alice Rahman',
            'email' => 'alice@twincampus.edu',
            'password' => Hash::make('SecretPass123!'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);

        $response = $this->post('/login', [
            'login_id' => '412601600001',
            'password' => 'SecretPass123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Email login and hyphenated IDs must be rejected on the login endpoint.
     */
    public function test_email_and_hyphenated_ids_are_rejected_at_login(): void
    {
        User::create([
            'system_id' => '412601600002',
            'official_id' => '412601600002',
            'name' => 'Email Blocked User',
            'email' => 'blocked.email@twincampus.edu',
            'password' => Hash::make('SecretPass123!'),
            'account_type' => 'student',
            'status' => 'active',
        ]);

        $emailResp = $this->from('/login')->post('/login', [
            'login_id' => 'blocked.email@twincampus.edu',
            'password' => 'SecretPass123!',
        ]);
        $emailResp->assertRedirect('/login');
        $emailResp->assertSessionHasErrors('login_id');
        $this->assertGuest();

        $hyphenResp = $this->from('/login')->post('/login', [
            'login_id' => '41-26-0002',
            'password' => 'SecretPass123!',
        ]);
        $hyphenResp->assertRedirect('/login');
        $hyphenResp->assertSessionHasErrors('login_id');
        $this->assertGuest();
    }

    /**
     * Test login failure with incorrect credentials.
     */
    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::create([
            'system_id' => '412601600003',
            'official_id' => '412601600003',
            'name' => 'Bob Ahmed',
            'email' => 'bob@twincampus.edu',
            'password' => Hash::make('SecretPass123!'),
            'account_type' => 'student',
            'status' => 'active',
        ]);

        $response = $this->from('/login')->post('/login', [
            'login_id' => '412601600003',
            'password' => 'WrongPassword',
        ]);

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * Strict Policy Test: No public user account /register endpoint is permitted.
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
                'login_id' => '412601609999',
                'password' => 'wrongpass',
            ]);
        }

        $response = $this->post('/login', [
            'login_id' => '412601609999',
            'password' => 'wrongpass',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('login_id');
    }

    /**
     * Test optional Face Login authentication via University ID.
     */
    public function test_face_login_authenticates_user_with_valid_template(): void
    {
        $user = User::create([
            'system_id' => '412601600004',
            'official_id' => '412601600004',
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

        $response = $this->postJson('/face-login', [
            'email_hint' => '412601600004',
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
            'system_id' => '412601600005',
            'official_id' => '412601600005',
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

        $differentVector = array_fill(0, 64, -0.5);
        $differentVector = array_merge($differentVector, array_fill(0, 64, 0.5));

        $response = $this->postJson('/face-login', [
            'email_hint' => '412601600005',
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
