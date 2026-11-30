<?php

use App\Http\Controllers\AcademicOperationsController;
use App\Http\Controllers\AdminErpControlController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AdminProfileApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DigitalIdCardController;
use App\Http\Controllers\ExamPermissionController;
use App\Http\Controllers\FaceAuthController;
use App\Http\Controllers\FacultyCourseAssignmentController;
use App\Http\Controllers\FacultyResultController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicAdmissionController;
use App\Http\Controllers\PublicPortfolioController;
use App\Http\Controllers\RecycleBinController;
use App\Http\Controllers\StudentInfoController;
use App\Http\Controllers\StudentPortalController;
use Illuminate\Support\Facades\Route;

// Public University Portfolio & Official Showcase
Route::get('/', [PublicPortfolioController::class, 'index'])->name('home');

// Public Self-Service Online Student Admission Portal
Route::get('/apply', [PublicAdmissionController::class, 'create'])->name('public.admission.create');
Route::post('/apply', [PublicAdmissionController::class, 'store'])->name('public.admission.store');
Route::get('/apply/track', [PublicAdmissionController::class, 'track'])->name('public.admission.track');
Route::get('/apply/status/{applicationNumber}', [PublicAdmissionController::class, 'status'])->name('public.admission.status');
Route::put('/apply/resubmit/{applicationNumber}', [PublicAdmissionController::class, 'resubmit'])->name('public.admission.resubmit');

// Authentication (No Public Registration allowed)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/face-login', [AuthController::class, 'showFaceLogin'])->name('face-login');
    Route::post('/face-login', [AuthController::class, 'faceLogin']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Public Identity Verification Page (No login required - scanned via QR code on ID Card)
Route::get('/verify-id/{token}', [DigitalIdCardController::class, 'verifyPublic'])->name('digital-id.verify-public');

// Public Payment Receipt Verification (No login required - scanned via QR code on Printed/Digital Receipt)
Route::get('/verify-receipt/{receipt}', [FinanceController::class, 'verifyPublic'])->name('finance.verify-public');
Route::get('/verify-receipt/{receipt}/download', [FinanceController::class, 'downloadPublicPdf'])->name('finance.verify-public.pdf');

// Public Single-Day Exam Permission QR Verification (6-digit short code, secure non-sensitive view)
Route::get('/exam-permission/{code}', [ExamPermissionController::class, 'verifyPublic'])->name('exam-permission.verify-public');
Route::get('/exam-permission/{code}/download', [ExamPermissionController::class, 'downloadPublicPdf'])->name('exam-permission.verify-public.pdf');

// Authenticated Ecosystem Routes (Enforce Active Account guard so deleted/suspended accounts halt immediately)
Route::middleware(['auth', 'active.account'])->group(function () {
    // Core Dashboard & Global Search
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [GlobalSearchController::class, 'search'])->name('search');

    // Theme Preference Persistence
    Route::post('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');

    // Profile & Official Identity
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/submit', [ProfileController::class, 'submit'])->name('profile.submit');
    Route::get('/profile/edit-request', [ProfileController::class, 'editRequest'])->name('profile.edit-request');
    Route::post('/profile/edit-request', [ProfileController::class, 'submitEditRequest'])->name('profile.edit-request.submit');
    Route::get('/profile/correction', [ProfileController::class, 'correctionForm'])->name('profile.correction');
    Route::post('/profile/correction', [ProfileController::class, 'resubmitCorrection'])->name('profile.resubmit-correction');

    // Digital ID Card
    Route::get('/digital-id', [DigitalIdCardController::class, 'index'])->name('digital-id.index');
    Route::get('/digital-id/download', [DigitalIdCardController::class, 'downloadPdf'])->name('digital-id.download');

    // Optional Face Verification
    Route::get('/face-auth', [FaceAuthController::class, 'index'])->name('face-auth.index');
    Route::post('/face-auth/consent', [FaceAuthController::class, 'storeConsent'])->name('face-auth.consent');
    Route::post('/face-auth/enroll', [FaceAuthController::class, 'enroll'])->name('face-auth.enroll');
    Route::post('/face-auth/verify-test', [FaceAuthController::class, 'verifyTest'])->name('face-auth.verify-test');
    Route::post('/face-auth/remove', [FaceAuthController::class, 'remove'])->name('face-auth.remove');

    // Academic Operations (Routine & Auto-Generated Room Assignments, Courses, Exams, Transcript)
    Route::get('/routine', [AcademicOperationsController::class, 'routine'])->name('routine.index');
    Route::post('/routine/assign', [AcademicOperationsController::class, 'assignSectionRoutine'])
        ->middleware('role:super-admin,department-head')
        ->name('routine.assign');
    Route::delete('/routine/schedule/{schedule}', [AcademicOperationsController::class, 'deleteSchedule'])
        ->middleware('role:super-admin,department-head')
        ->name('routine.schedule.destroy');
    Route::get('/courses', [AcademicOperationsController::class, 'courses'])->name('courses.index');
    Route::post('/courses/register', [AcademicOperationsController::class, 'registerCourse'])->name('courses.register');
    Route::post('/academic/register-course', [AcademicOperationsController::class, 'registerCourse'])->name('academic.register-course');
    Route::get('/examinations', [AcademicOperationsController::class, 'examinations'])->name('examinations.index');
    Route::get('/transcript', [AcademicOperationsController::class, 'transcript'])->name('academic.transcript');

    // Finance & Fee Invoices
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::get('/finance/invoice/{invoice}', [FinanceController::class, 'showInvoice'])->name('finance.invoice');
    Route::post('/finance/invoice/{invoice}/pay', [FinanceController::class, 'processPayment'])->name('finance.pay');
    Route::post('/finance/student/{student}/generate-invoice', [FinanceController::class, 'generateStudentInvoice'])->name('finance.generate-invoice');
    Route::get('/finance/payment/{payment}/receipt', [FinanceController::class, 'receipt'])->name('finance.receipt');
    Route::get('/finance/payment/{payment}/receipt/download', [FinanceController::class, 'downloadReceiptPdf'])->name('finance.receipt.pdf');

    // Student ERP 9 Core Modules (with Admin Inspection support)
    Route::prefix('student')->name('student.')->group(function () {
        Route::get('/waiver-info', [StudentPortalController::class, 'waiverInfo'])->name('waiver-info');
        Route::get('/cost-package', [StudentPortalController::class, 'costPackage'])->name('cost-package');
        Route::get('/semester-schedule', [StudentPortalController::class, 'semesterSchedule'])->name('semester-schedule');
        Route::get('/semester-registration', [StudentPortalController::class, 'semesterRegistration'])->name('semester-registration');
        Route::post('/semester-registration/register', [StudentPortalController::class, 'registerCourse'])->name('semester-registration.register');
        Route::post('/semester-registration/{registration}/ter', [StudentPortalController::class, 'submitTer'])->name('semester-registration.ter');
        Route::delete('/semester-registration/{registration}/drop', [StudentPortalController::class, 'dropCourse'])->name('semester-registration.drop');
        Route::get('/result', [StudentPortalController::class, 'results'])->name('result');
        Route::get('/course-plan', [StudentPortalController::class, 'coursePlan'])->name('course-plan');
        Route::get('/payable-list', [StudentPortalController::class, 'payableList'])->name('payable-list');
        Route::get('/payment-information', [StudentPortalController::class, 'paymentInfo'])->name('payment-information');
        Route::get('/financial-summary', [StudentPortalController::class, 'financialSummary'])->name('financial-summary');
        Route::get('/financial-details', [StudentPortalController::class, 'financialDetails'])->name('financial-details');
        Route::get('/admit-card', [ExamPermissionController::class, 'studentIndex'])->name('admit-card');
        Route::get('/admit-card/pdf', [ExamPermissionController::class, 'downloadPdf'])->name('admit-card.pdf');
        Route::post('/admit-card/permission/online', [ExamPermissionController::class, 'storeOnlinePermission'])->name('admit-card.permission.online');
        Route::post('/admit-card/permission/manual', [ExamPermissionController::class, 'storeManualPermission'])->name('admit-card.permission.manual');
    });

    // Faculty 100-Mark Assessment & Result Publishing Portal
    Route::prefix('faculty')->name('faculty.')->middleware('role:super-admin,examination-controller,department-head,dean,teacher-faculty,faculty')->group(function () {
        Route::get('/results', [FacultyResultController::class, 'index'])->name('results.index');
        Route::post('/results/save', [FacultyResultController::class, 'saveMarks'])->name('results.save');
        Route::post('/results/{section}/request-edit', [FacultyResultController::class, 'requestEdit'])->name('results.request-edit');
    });

    // Institutional & Faculty Student Info Lookup
    Route::get('/student-info', [StudentInfoController::class, 'index'])
        ->middleware('role:super-admin,vice-chancellor,pro-vice-chancellor,registrar,dean,department-head,admission-officer,academic-officer,examination-controller,accounts-officer,teacher-faculty,faculty')
        ->name('student-info.index');

    // Notices & Notifications
    Route::get('/notices', [CommunicationController::class, 'notices'])->name('notices.index');
    Route::get('/notices/{notice}', [CommunicationController::class, 'showNotice'])->name('notices.show');
    Route::post('/notifications/read-all', [CommunicationController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    // Exam Permission Review Queue (Accounts, Examination Controller, Dean, Dept Head, Super Admin)
    Route::prefix('admin/exam-permissions')->name('admin.exam-permissions.')->middleware('role:super-admin,vice-chancellor,pro-vice-chancellor,registrar,dean,department-head,accounts-officer,examination-controller')->group(function () {
        Route::get('/', [ExamPermissionController::class, 'adminIndex'])->name('index');
        Route::post('/{permission}/approve', [ExamPermissionController::class, 'approve'])->name('approve');
        Route::post('/{permission}/reject', [ExamPermissionController::class, 'reject'])->name('reject');
    });

    // Faculty Course Allocation (Strictly Super Admin & Department Head)
    Route::prefix('admin/faculty-courses')->name('admin.faculty-courses.')->middleware('role:super-admin,department-head')->group(function () {
        Route::get('/', [FacultyCourseAssignmentController::class, 'index'])->name('index');
        Route::post('/', [FacultyCourseAssignmentController::class, 'store'])->name('store');
        Route::post('/bulk', [FacultyCourseAssignmentController::class, 'storeBulk'])->name('store-bulk');
        Route::post('/{assignment}/toggle', [FacultyCourseAssignmentController::class, 'toggle'])->name('toggle');
        Route::delete('/{assignment}', [FacultyCourseAssignmentController::class, 'destroy'])->name('destroy');
    });

    // Administrative Governance Modules (Protected by Role/Permission)
    Route::prefix('admin')->name('admin.')->middleware('role:super-admin,vice-chancellor,pro-vice-chancellor,registrar,dean,department-head,admission-officer,accounts-officer')->group(function () {
        // Profile Approvals Center (Strict Review & One-Time Workflow)
        Route::get('/profile-approvals', [AdminProfileApprovalController::class, 'index'])->name('profile-approvals.index');
        Route::get('/profile-approvals/{submission}', [AdminProfileApprovalController::class, 'show'])->name('profile-approvals.show');
        Route::post('/profile-approvals/{submission}/approve', [AdminProfileApprovalController::class, 'approve'])->name('profile-approvals.approve');
        Route::post('/profile-approvals/{submission}/correction', [AdminProfileApprovalController::class, 'requestCorrection'])->name('profile-approvals.correction');
        Route::post('/profile-approvals/{submission}/reject', [AdminProfileApprovalController::class, 'reject'])->name('profile-approvals.reject');
        Route::post('/users/{user}/unlock-profile', [AdminProfileApprovalController::class, 'unlock'])->name('users.unlock-profile');

        // User Accounts & RBAC (Full 360 Inspector, Dedicated Create & Soft-Delete to Recycle Bin)
        Route::get('/users', [AdminManagementController::class, 'users'])->name('users.index');
        Route::get('/users/create', [AdminManagementController::class, 'createUser'])->name('users.create');
        Route::post('/users', [AdminManagementController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{user}', [AdminManagementController::class, 'showUser'])->name('users.show');
        Route::delete('/users/{user}', [AdminManagementController::class, 'destroyUser'])->name('users.destroy');
        Route::post('/users/{user}/toggle-status', [AdminManagementController::class, 'toggleUserStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/issue-id', [AdminManagementController::class, 'issueOfficialId'])->name('users.issue-id');
        Route::post('/users/{user}/reset-password', [AdminManagementController::class, 'resetUserPassword'])->name('users.reset-password');
        Route::post('/users/{user}/update-role', [AdminManagementController::class, 'updateUserRole'])->name('users.update-role');
        Route::post('/users/{user}/force-logout', [AdminManagementController::class, 'forceLogoutUser'])->name('users.force-logout');
        Route::post('/users/{user}/clear-face', [AdminManagementController::class, 'clearUserFaceAuth'])->name('users.clear-face');
        Route::post('/users/{user}/approve-profile-direct', [AdminManagementController::class, 'approveUserProfileDirect'])->name('users.approve-direct');

        // Admissions
        Route::get('/admissions', [AdminManagementController::class, 'admissions'])->name('admissions.index');
        Route::get('/admissions/create', [AdminManagementController::class, 'createAdmission'])->name('admissions.create');
        Route::post('/admissions', [AdminManagementController::class, 'storeAdmission'])->name('admissions.store');
        Route::get('/admissions/{admission}', [AdminManagementController::class, 'showAdmission'])->name('admissions.show');
        Route::patch('/admissions/{admission}/email', [AdminManagementController::class, 'updateAdmissionEmail'])->name('admissions.update-email');
        Route::post('/admissions/{admission}/approve', [AdminManagementController::class, 'approveAdmission'])->name('admissions.approve');
        Route::post('/admissions/{admission}/reject', [AdminManagementController::class, 'rejectAdmission'])->name('admissions.reject');
        Route::post('/admissions/{admission}/request-modification', [AdminManagementController::class, 'requestAdmissionModification'])->name('admissions.modify');
        Route::delete('/admissions/{admission}', [AdminManagementController::class, 'destroyAdmission'])->name('admissions.destroy');

        // Academic Structure
        Route::get('/academics', [AdminManagementController::class, 'academics'])->name('academics.index');
        Route::delete('/courses/{course}', [AdminManagementController::class, 'destroyCourse'])->name('courses.destroy');
        Route::delete('/departments/{department}', [AdminManagementController::class, 'destroyDepartment'])->name('departments.destroy');

        // Super Admin ERP & Registration Controls (Registration Toggle, Schedules, Cost Packages, Waivers)
        Route::get('/erp-controls', [AdminErpControlController::class, 'index'])->name('erp-controls.index');
        Route::post('/erp-controls/semester/{semester}/toggle-registration', [AdminErpControlController::class, 'toggleRegistration'])->name('erp-controls.toggle-registration');
        Route::post('/erp-controls/semester/{semester}/set-current', [AdminErpControlController::class, 'setCurrentSemester'])->name('erp-controls.set-current');
        Route::post('/erp-controls/semester/{semester}/schedule', [AdminErpControlController::class, 'saveSemesterSchedule'])->name('erp-controls.save-schedule');
        Route::post('/erp-controls/cost-packages', [AdminErpControlController::class, 'storeCostPackage'])->name('erp-controls.cost-packages.store');
        Route::post('/erp-controls/assign-package', [AdminErpControlController::class, 'assignStudentPackage'])->name('erp-controls.assign-package');
        Route::post('/erp-controls/waivers', [AdminErpControlController::class, 'grantWaiver'])->name('erp-controls.waivers.store');
        Route::delete('/erp-controls/waivers/{waiver}', [AdminErpControlController::class, 'revokeWaiver'])->name('erp-controls.waivers.destroy');
        Route::post('/erp-controls/generate-invoice', [AdminErpControlController::class, 'generateStudentInvoice'])->name('erp-controls.generate-invoice');
        Route::post('/erp-controls/semester/{semester}/result-window', [AdminErpControlController::class, 'saveResultWindow'])->name('erp-controls.result-window');
        Route::post('/erp-controls/section/{section}/grant-reopen', [AdminErpControlController::class, 'grantSectionReopen'])->name('erp-controls.grant-reopen');
        Route::post('/erp-controls/section/{section}/lock', [AdminErpControlController::class, 'lockSectionResults'])->name('erp-controls.lock-section');
        Route::post('/erp-controls/student-registration/{lock}/unlock', [AdminErpControlController::class, 'unlockStudentRegistration'])->name('erp-controls.unlock-student-reg');
        Route::post('/erp-controls/offer-section', [AdminErpControlController::class, 'offerSection'])->name('erp-controls.offer-section');

        // Facilities & Campus Management
        Route::get('/facilities', [AdminManagementController::class, 'facilities'])->name('facilities.index');
        Route::post('/bookings/{booking}/approve', [AdminManagementController::class, 'approveBooking'])->name('bookings.approve');
        Route::delete('/rooms/{room}', [AdminManagementController::class, 'destroyRoom'])->name('rooms.destroy');

        // Communication Moderation
        Route::delete('/notices/{notice}', [AdminManagementController::class, 'destroyNotice'])->name('notices.destroy');

        // Student Intelligence & Analytics
        Route::get('/intelligence', [AdminManagementController::class, 'intelligence'])->name('intelligence.index');

        // System Settings & Audit Logs
        Route::get('/settings', [AdminManagementController::class, 'settings'])->name('settings.index');
        Route::post('/settings', [AdminManagementController::class, 'updateSettings'])->name('settings.update');

        // Centralized Recycle Bin & Retention Policy Management
        Route::get('/recycle-bin', [RecycleBinController::class, 'index'])->name('recycle-bin.index');
        Route::post('/recycle-bin/{entry}/restore', [RecycleBinController::class, 'restore'])->name('recycle-bin.restore');
        Route::delete('/recycle-bin/{entry}/permanent', [RecycleBinController::class, 'destroyPermanent'])->name('recycle-bin.destroy');
        Route::post('/recycle-bin/retention', [RecycleBinController::class, 'updateRetention'])->name('recycle-bin.retention');
        Route::post('/recycle-bin/purge-expired', [RecycleBinController::class, 'purgeExpiredNow'])->name('recycle-bin.purge-expired');
        Route::delete('/recycle-bin/empty', [RecycleBinController::class, 'emptyBin'])->name('recycle-bin.empty');
    });
});
