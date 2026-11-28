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

class FaceVerificationFullWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;
    protected User $admin;
    protected FaceVerificationServiceInterface $faceService;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'is_system' => true]);
        Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Administrator', 'is_system' => true]);

        SystemSetting::firstOrCreate(['key' => 'face_min_liveness'], ['value' => '0.70', 'group' => 'biometrics']);
        SystemSetting::firstOrCreate(['key' => 'face_min_quality'], ['value' => '0.65', 'group' => 'biometrics']);
        SystemSetting::firstOrCreate(['key' => 'face_similarity_threshold'], ['value' => '0.78', 'group' => 'biometrics']);

        $this->faceService = app(FaceVerificationServiceInterface::class);

        $this->student = User::create([
            'system_id' => '412601600001',
            'official_id' => '412601600001',
            'name' => 'Nazmus Sakib Student',
            'email' => 'sakib.test@twincampus.edu',
            'password' => Hash::make('Student@2027'),
            'account_type' => 'student',
            'status' => 'active',
            'face_auth_enabled' => false,
        ]);

        $this->admin = User::create([
            'system_id' => '102600000001',
            'official_id' => '102600000001',
            'name' => 'Dr. Shamsul Alam',
            'email' => 'admin.test@twincampus.edu',
            'password' => Hash::make('Admin@2027'),
            'account_type' => 'admin',
            'status' => 'active',
            'face_auth_enabled' => false,
        ]);
    }

    /**
     * Test full face enrollment workflow.
     */
    public function test_user_can_consent_and_enroll_face(): void
    {
        // 1. Give consent
        $response = $this->actingAs($this->student)->post('/face-auth/consent', [
            'consent_given' => '1',
        ]);
        $response->assertRedirect('/face-auth');
        $this->assertDatabaseHas('face_auth_consents', [
            'user_id' => $this->student->id,
            'consent_given' => true,
        ]);

        // 2. Generate sample normalized 128-d descriptor
        $sampleVector = array_fill(0, 128, 0.088);

        // 3. Enroll face
        $enrollResponse = $this->actingAs($this->student)->postJson('/face-auth/enroll', [
            'embedding' => json_encode($sampleVector),
            'liveness_score' => 0.94,
            'quality_score' => 0.91,
        ]);

        $enrollResponse->assertJson(['success' => true]);
        $this->student->refresh();
        $this->assertTrue((bool)$this->student->face_auth_enabled);
        $this->assertDatabaseHas('face_templates', [
            'user_id' => $this->student->id,
            'status' => 'active',
        ]);

        // 4. Test live verification test with matching probe
        $testResponse = $this->actingAs($this->student)->postJson('/face-auth/verify-test', [
            'embedding' => json_encode($sampleVector),
            'liveness_score' => 0.95,
        ]);
        $testResponse->assertJson(['success' => true]);
    }

    /**
     * Test face login rejects email hint and accepts hyphen-free University ID hint.
     */
    public function test_face_login_with_university_id_hint(): void
    {
        $this->faceService->recordConsent($this->student, 'Consent given', '127.0.0.1');
        $vector = array_fill(0, 128, 0.088);
        $this->faceService->enrollFace($this->student, $vector, 0.95, 0.90);

        $emailHintResp = $this->postJson('/face-login', [
            'embedding' => json_encode($vector),
            'liveness_score' => 0.94,
            'email_hint' => 'sakib.test@twincampus.edu',
        ]);
        $emailHintResp->assertStatus(401)->assertJson(['success' => false]);
        $this->assertGuest();

        $response = $this->postJson('/face-login', [
            'embedding' => json_encode($vector),
            'liveness_score' => 0.94,
            'email_hint' => '412601600001',
        ]);

        $response->assertJson([
            'success' => true,
            'redirect_url' => route('dashboard'),
        ]);

        $this->assertAuthenticatedAs($this->student);
    }

    /**
     * Test automated face login without hint (1:N matching across all enrolled users).
     */
    public function test_face_login_without_hint_identifies_matching_user(): void
    {
        $this->faceService->recordConsent($this->student, 'Consent given', '127.0.0.1');
        $vector = array_fill(0, 128, 0.088);
        $this->faceService->enrollFace($this->student, $vector, 0.95, 0.90);

        $response = $this->postJson('/face-login', [
            'embedding' => json_encode($vector),
            'liveness_score' => 0.94,
            'email_hint' => null,
        ]);

        $response->assertJson([
            'success' => true,
            'redirect_url' => route('dashboard'),
        ]);

        $this->assertAuthenticatedAs($this->student);
    }

    /**
     * Test removing face data revokes template and disables face login.
     */
    public function test_user_can_remove_enrolled_face_template(): void
    {
        $this->faceService->recordConsent($this->student, 'Consent given', '127.0.0.1');
        $vector = array_fill(0, 128, 0.088);
        $this->faceService->enrollFace($this->student, $vector, 0.95, 0.90);

        $this->assertTrue((bool)$this->student->fresh()->face_auth_enabled);

        $response = $this->actingAs($this->student)->post('/face-auth/remove');
        $response->assertRedirect('/face-auth');

        $this->assertFalse((bool)$this->student->fresh()->face_auth_enabled);
        $this->assertDatabaseMissing('face_templates', [
            'user_id' => $this->student->id,
        ]);
    }
}

