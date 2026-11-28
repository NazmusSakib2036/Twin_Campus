<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. System Settings
        $settings = [
            ['key' => 'university_name', 'value' => 'Twin Campus International University', 'group' => 'general', 'type' => 'string', 'description' => 'Official University Title'],
            ['key' => 'university_short_name', 'value' => 'Twin Campus', 'group' => 'general', 'type' => 'string', 'description' => 'Brand Short Name'],
            ['key' => 'university_code', 'value' => 'TCIU', 'group' => 'general', 'type' => 'string', 'description' => 'Institution Prefix'],
            ['key' => 'academic_year', 'value' => '2027', 'group' => 'academic', 'type' => 'integer', 'description' => 'Current Academic Year'],
            ['key' => 'academic_semester', 'value' => 'Spring 2027', 'group' => 'academic', 'type' => 'string', 'description' => 'Current Active Semester'],
            ['key' => 'profile_correction_limit', 'value' => '1', 'group' => 'profile', 'type' => 'integer', 'description' => 'Maximum allowed profile correction resubmissions'],
            ['key' => 'face_similarity_threshold', 'value' => '0.82', 'group' => 'security', 'type' => 'string', 'description' => 'Cosine similarity match threshold for face verification'],
            ['key' => 'face_min_liveness', 'value' => '0.70', 'group' => 'security', 'type' => 'string', 'description' => 'Minimum liveness score required for biometric enrollment/login'],
            ['key' => 'face_min_quality', 'value' => '0.65', 'group' => 'security', 'type' => 'string', 'description' => 'Minimum face quality score'],
            ['key' => 'currency', 'value' => 'BDT', 'group' => 'finance', 'type' => 'string', 'description' => 'Default system currency'],
            ['key' => 'currency_symbol', 'value' => '৳', 'group' => 'finance', 'type' => 'string', 'description' => 'Currency symbol'],
            ['key' => 'contact_email', 'value' => 'info@twincampus.edu', 'group' => 'general', 'type' => 'string', 'description' => 'Official helpdesk email'],
            ['key' => 'admission_office_phone', 'value' => '+880-1711-000100, +880-2-9887711 (Ext. 101)', 'group' => 'general', 'type' => 'string', 'description' => 'Official Admission Office Helpline Number'],
            ['key' => 'admission_office_email', 'value' => 'admissions@twincampus.edu', 'group' => 'general', 'type' => 'string', 'description' => 'Official Admission Office Email'],
            ['key' => 'system_maintenance_mode', 'value' => 'false', 'group' => 'security', 'type' => 'boolean', 'description' => 'System Maintenance Mode status'],
        ];

        foreach ($settings as $s) {
            SystemSetting::updateOrCreate(['key' => $s['key']], $s);
        }

        // 2. Roles (18 required roles)
        $roles = [
            ['name' => 'Super Administrator', 'slug' => 'super-admin', 'is_system' => true, 'description' => 'Complete institutional authority and full root system privileges'],
            ['name' => 'University Administrator', 'slug' => 'university-administrator', 'is_system' => true, 'description' => 'Institutional administrative and operations management'],
            ['name' => 'Vice Chancellor', 'slug' => 'vice-chancellor', 'is_system' => true, 'description' => 'Executive academic leadership and institutional oversight'],
            ['name' => 'Pro Vice Chancellor', 'slug' => 'pro-vice-chancellor', 'is_system' => true, 'description' => 'Academic and student affairs executive leadership'],
            ['name' => 'Registrar', 'slug' => 'registrar', 'is_system' => true, 'description' => 'Official identity records, admissions, certifications and archive'],
            ['name' => 'Dean', 'slug' => 'dean', 'is_system' => true, 'description' => 'Faculty level governance and academic oversight'],
            ['name' => 'Department Head', 'slug' => 'department-head', 'is_system' => true, 'description' => 'Departmental leadership, course allocations and faculty oversight'],
            ['name' => 'Admission Officer', 'slug' => 'admission-officer', 'is_system' => true, 'description' => 'Candidate evaluations, merit lists, document verification and onboarding'],
            ['name' => 'Academic Officer', 'slug' => 'academic-officer', 'is_system' => true, 'description' => 'Course registrations, schedules, routines and degree audits'],
            ['name' => 'Examination Controller', 'slug' => 'examination-controller', 'is_system' => true, 'description' => 'Examination conduct, marks locking, results publication and transcripts'],
            ['name' => 'Accounts Officer', 'slug' => 'accounts-officer', 'is_system' => true, 'description' => 'Tuition billing, waivers, bank and gateway payments reconciliation'],
            ['name' => 'HR Manager', 'slug' => 'hr-manager', 'is_system' => true, 'description' => 'Faculty/staff appointments, payrolls, leaves and staff attendance'],
            ['name' => 'Librarian', 'slug' => 'librarian', 'is_system' => true, 'description' => 'Library catalog, circulation, book reservations and digital repositories'],
            ['name' => 'Teacher / Faculty', 'slug' => 'teacher-faculty', 'is_system' => true, 'description' => 'Course delivery, QR attendance, assessment grading and student mentoring'],
            ['name' => 'Student', 'slug' => 'student', 'is_system' => true, 'description' => 'Course registration, routines, class QR attendance, fee payments and results'],
            ['name' => 'Staff', 'slug' => 'staff', 'is_system' => true, 'description' => 'Campus operational tasks, facilities management and departmental support'],
            ['name' => 'Alumni', 'slug' => 'alumni', 'is_system' => true, 'description' => 'Graduate network, alumni directory and career connections'],
            ['name' => 'Auditor', 'slug' => 'auditor', 'is_system' => true, 'description' => 'Institutional compliance, financial and activity audit oversight'],
        ];

        $roleModels = [];
        foreach ($roles as $r) {
            $roleModels[$r['slug']] = Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        // 3. Permissions by Module
        $modules = [
            'users' => ['view-users', 'create-users', 'edit-users', 'delete-users'],
            'rbac' => ['manage-roles', 'manage-permissions', 'assign-roles'],
            'profile_approval' => ['review-profiles', 'approve-profiles', 'reject-profiles', 'request-profile-corrections', 'unlock-verified-profiles'],
            'identity' => ['generate-official-id', 'reissue-id-card', 'view-digital-id', 'verify-identity'],
            'academic' => ['manage-faculties', 'manage-departments', 'manage-programs', 'manage-courses', 'manage-curricula', 'approve-course-registration'],
            'routine' => ['manage-class-routine', 'publish-routine', 'view-routine'],
            'attendance' => ['take-attendance', 'generate-attendance-qr', 'scan-attendance-qr', 'approve-attendance-correction', 'view-attendance-reports'],
            'examination' => ['create-exams', 'enter-marks', 'lock-marks', 'publish-results', 'issue-transcripts'],
            'finance' => ['manage-fee-structures', 'generate-invoices', 'collect-payments', 'grant-waivers', 'view-financial-reports'],
            'campus' => ['manage-buildings', 'manage-rooms', 'view-2d-campus-map', 'book-rooms', 'approve-room-bookings', 'submit-maintenance', 'resolve-maintenance'],
            'library' => ['manage-catalog', 'issue-books', 'return-books', 'collect-fines'],
            'research' => ['submit-research', 'supervise-thesis', 'evaluate-research'],
            'obe' => ['manage-obe-matrix', 'map-clo-plo', 'view-accreditation-reports'],
            'communication' => ['publish-notices', 'manage-tickets', 'submit-grievance', 'resolve-grievances'],
            'settings' => ['manage-system-settings', 'view-audit-logs'],
        ];

        $allPermissionIds = [];
        foreach ($modules as $modName => $perms) {
            foreach ($perms as $pSlug) {
                $pName = ucwords(str_replace('-', ' ', $pSlug));
                $pModel = Permission::updateOrCreate(
                    ['slug' => $pSlug],
                    ['name' => $pName, 'module' => $modName, 'description' => "Allows user to {$pName}"]
                );
                $allPermissionIds[$pSlug] = $pModel->id;
            }
        }

        // Super Admin gets ALL permissions
        $roleModels['super-admin']->permissions()->sync(array_values($allPermissionIds));

        // University Admin gets operational permissions
        $adminPermSlugs = [
            'view-users', 'create-users', 'edit-users', 'review-profiles', 'approve-profiles', 'reject-profiles',
            'request-profile-corrections', 'unlock-verified-profiles', 'generate-official-id', 'reissue-id-card',
            'view-digital-id', 'verify-identity', 'manage-faculties', 'manage-departments', 'manage-programs',
            'manage-courses', 'manage-curricula', 'approve-course-registration', 'manage-class-routine', 'publish-routine',
            'view-routine', 'view-attendance-reports', 'create-exams', 'publish-results', 'issue-transcripts',
            'manage-fee-structures', 'generate-invoices', 'collect-payments', 'grant-waivers', 'view-financial-reports',
            'manage-buildings', 'manage-rooms', 'view-2d-campus-map', 'approve-room-bookings', 'resolve-maintenance',
            'publish-notices', 'manage-tickets', 'resolve-grievances', 'manage-system-settings', 'view-audit-logs',
        ];
        $roleModels['university-administrator']->permissions()->sync(
            collect($adminPermSlugs)->map(fn($s) => $allPermissionIds[$s] ?? null)->filter()->all()
        );

        // Teacher / Faculty permissions
        $facultyPermSlugs = [
            'view-digital-id', 'view-routine', 'take-attendance', 'generate-attendance-qr', 'approve-attendance-correction',
            'view-attendance-reports', 'enter-marks', 'view-2d-campus-map', 'book-rooms', 'supervise-thesis',
            'publish-notices', 'submit-grievance', 'map-clo-plo',
        ];
        $roleModels['teacher-faculty']->permissions()->sync(
            collect($facultyPermSlugs)->map(fn($s) => $allPermissionIds[$s] ?? null)->filter()->all()
        );

        // Department Head permissions
        $deptHeadPermSlugs = array_merge($facultyPermSlugs, [
            'approve-course-registration', 'manage-class-routine', 'lock-marks', 'approve-room-bookings', 'manage-obe-matrix',
        ]);
        $roleModels['department-head']->permissions()->sync(
            collect($deptHeadPermSlugs)->map(fn($s) => $allPermissionIds[$s] ?? null)->filter()->all()
        );

        // Student permissions
        $studentPermSlugs = [
            'view-digital-id', 'view-routine', 'scan-attendance-qr', 'view-2d-campus-map', 'book-rooms',
            'submit-research', 'submit-grievance',
        ];
        $roleModels['student']->permissions()->sync(
            collect($studentPermSlugs)->map(fn($s) => $allPermissionIds[$s] ?? null)->filter()->all()
        );

        // Staff permissions
        $staffPermSlugs = [
            'view-digital-id', 'view-2d-campus-map', 'submit-maintenance', 'submit-grievance',
        ];
        $roleModels['staff']->permissions()->sync(
            collect($staffPermSlugs)->map(fn($s) => $allPermissionIds[$s] ?? null)->filter()->all()
        );
    }
}

