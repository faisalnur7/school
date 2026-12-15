<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Models\Role;
use App\Models\User;
use App\Http\Controllers\{
    CommonController,
    FreeStudentshipController,
    FeeCategoryController,
    FeeSetController,
    FeeCollectionController,
    IncomeCategoryController,
    ExpenseCategoryController,
    IncomeController,
    ExpenseController,
    BankAccountController,
    MobileBankingAccountController,
    HandCashController,
    DashboardController,
    SchoolClassController,
    SectionController,
    GroupController,
    AcademicSessionController,
    SubjectController,
    RoutineController,
    ClassScheduleController,
    ClassroomController,
    LessonController,
    TopicController,
    LessonPlanController,
    StudentController,
    AttendanceController,
    TeacherSectionAssignmentController,
    ReportController,
    FeeController,
    PaymentController,
    AccountController,
    ExamController,
    MarkController,
    OnlineExamController,
    LibraryController,
    TransportController,
    DormitoryController,
    ChatController,
    NoticeController,
    EmailSmsController,
    UserController,
    RoleController,
    PermissionController,
    PermissionCategoryController,
    SettingController,
    TeacherController,
    StaffController,
    PayrollController,
    ResultController,
    AdmissionController,
    LMSController,
    HealthController,
    DisciplineController,
    ActivityController,
    SportsController,
    ClubController,
    CounselingController,
    ScholarshipController,
    FinancialAidController,
    ProcurementController,
    AnalyticsController,
    AssetController,
    AssetCategoryController,
    AssetPurchaseController,
    VisitorController,
    MobileController,
    SecurityController,
    PrivacyController,
    ParentController,
    AlumniController,
    InventoryController,
    InventoryItemController,
    InventoryCategoryController,
    SupplierController,
    StockController,
    OpeningStockController,
    PurchaseOrderController,
    IdCardController,
    CertificateController,
    TimetableController,
    MessageController,
    DivisionController,
    DistrictController,
    PoliceStationController,
    PostOfficeController,
    AuditTrailController,
    ProfileController,
    AccountSettingsController,
    StudentDueReportController,
    BuildingController,
    RoomController,
    AcademicsHubController,
    AttendanceHubController,
    StudentsHubController,
    FeesHubController,
    FinancialsHubController,
    ResultsHubController,
    ExamRoutineController,
    YearlyFinalReportController,
    HrHubController,
    AccountsHubController,
    AssetsHubController,
    InstituteHubController,
    LocationHubController,
    ShareholdersHubController,
    ShareholderContributionController,
    BudgetHubController,
    UsersHubController
};
use App\Http\Controllers\PlatformAdminController;
use App\Http\Controllers\Website\PublicWebsiteController;

// Public admission entry points intentionally live outside the authenticated admin group.
Route::get('/admission', [AdmissionController::class, 'publicForm'])->name('public.admission.form');
Route::post('/admission/applications', [AdmissionController::class, 'publicStore'])->name('public.admission.store');
// Address lookups for the public admission form (the staff versions need a login).
Route::middleware('throttle:120,1')->prefix('admission/locations')->group(function () {
    Route::get('/districts', [CommonController::class, 'load_districts'])->name('public.admission.districts');
    Route::get('/police-stations', [CommonController::class, 'load_police_stations'])->name('public.admission.police-stations');
    Route::get('/post-offices', [CommonController::class, 'load_post_offices'])->name('public.admission.post-offices');
});
Route::get('/admission/preview/{token}', [AdmissionController::class, 'publicPreview'])->name('public.admission.preview');
Route::post('/admission/preview/{token}/confirm', [AdmissionController::class, 'publicConfirm'])->name('public.admission.confirm');
Route::get('/admission/confirmation', [AdmissionController::class, 'publicConfirmation'])->name('public.admission.confirmation');
Route::get('/admission/search', [AdmissionController::class, 'publicSearch'])->middleware('throttle:30,1')->name('public.admission.search');
// Downloads are reachable only through short-lived signed links issued by the status page after the phone check.
Route::get('/admission/applications/{application}/pdf', [AdmissionController::class, 'publicApplicationPdf'])->middleware('signed')->name('public.admission.application-pdf');
Route::get('/admission/applications/{application}/admit-card', [AdmissionController::class, 'admitCardPdf'])->middleware('signed')->name('public.admission.admit-card');

Route::get('/language/{locale}', function (Request $request, string $locale) {
    $supportedLocales = config('app.supported_locales', ['en']);
    abort_unless(in_array($locale, $supportedLocales, true), 404);

    session(['locale' => $locale]);

    return redirect()->back();
})->name('locale.switch');

Route::match(['get', 'post'], '/platform-admin-setup/{token}', function (Request $request, string $token) {
    $expectedToken = (string) config('app.platform_admin_setup_token');
    abort_if($expectedToken === '' || ! hash_equals($expectedToken, $token), 404);

    $platformRole = Role::where('system_key', 'platform_admin')->first();
    $hasPlatformAdmin = $platformRole && User::where('role_id', $platformRole->id)->exists();
    abort_if($hasPlatformAdmin, 410, 'A Platform Admin already exists. Use the Platform Admins page to add another one.');

    if ($request->isMethod('get')) {
        return view('pages.platform-admins.bootstrap', ['token' => $token]);
    }

    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $platformRole ??= Role::where('name', 'Platform Admin')->first();
    $platformRole ??= Role::create([
        'name' => 'Platform Admin',
        'description' => 'Platform-level access and institute role visibility control',
        'system_key' => 'platform_admin',
        'is_reserved' => true,
    ]);

    User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'password' => Hash::make($validated['password']),
        'role_id' => $platformRole->id,
        'is_active' => true,
    ]);

    return redirect()->route('login')->with('status', 'Platform Admin created. You can now log in.');
})->middleware('throttle:10,1')
    // The unguessable setup token is the CSRF-equivalent bearer credential for this one-time route.
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('platform-admin.bootstrap');

Route::get('/reboot', function () {
    Artisan::call('optimize:clear');
    Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('config:clear');
    Artisan::call('view:clear');
    Artisan::call('clear-compiled');
    Artisan::call('migrate', ['--force' => true]);
    Artisan::call('config:cache');
    Artisan::call('route:cache');
    Artisan::call('view:cache');
    return 'rebooted & caches cleared!';
});

Route::get('/marks/seed', function (\Illuminate\Http\Request $request) {
    $options = [];
    if ($request->filled('session')) {
        $options['--session'] = (int) $request->query('session');
    }
    $options['--all'] = true;

    Artisan::call('results:seed-marks', $options);

    return nl2br(e(Artisan::output()));
})->name('marks.seed');

Route::get('/marks/sweep', function (\Illuminate\Http\Request $request) {
    $options = [];
    if ($request->filled('session')) {
        $options['--session'] = (int) $request->query('session');
    }
    $options['--all'] = true;

    Artisan::call('results:sweep-marks', $options);

    return nl2br(e(Artisan::output()));
})->name('marks.sweep');

Route::middleware('auth')->group(function () {
    Route::get('/admin-search/entries', \App\Http\Controllers\AdminSearchController::class)->name('admin.search-entries');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/profile', [AccountSettingsController::class, 'editProfile'])->name('profile.edit');
        Route::put('/profile', [AccountSettingsController::class, 'updateProfile'])->name('profile.update');
        Route::get('/change-password', [AccountSettingsController::class, 'editPassword'])->name('password.edit');
        Route::put('/change-password', [AccountSettingsController::class, 'updatePassword'])->name('password.update');
        Route::get('/change-password/verify', [AccountSettingsController::class, 'showVerifyPasswordCode'])->name('password.verify.form');
        Route::post('/change-password/verify', [AccountSettingsController::class, 'verifyPasswordCode'])->name('password.verify.submit');
        Route::get('/leave/apply', [AccountSettingsController::class, 'createLeave'])->name('leave.create');
        Route::post('/leave/apply', [AccountSettingsController::class, 'storeLeave'])->name('leave.store');
    });
});

require __DIR__.'/auth.php';

Route::group(['middleware' => ['auth']], function () {
    Route::middleware('platform.admin')->prefix('platform-admins')->name('platform-admins.')->group(function () {
        Route::get('/', [PlatformAdminController::class, 'index'])->name('index');
        Route::get('/create', [PlatformAdminController::class, 'create'])->name('create');
        Route::post('/', [PlatformAdminController::class, 'store'])->name('store');
        Route::get('/mobile-app', [\App\Http\Controllers\PlatformMobileAppController::class, 'edit'])->name('mobile-app.edit');
        Route::put('/mobile-app', [\App\Http\Controllers\PlatformMobileAppController::class, 'update'])->name('mobile-app.update');
        Route::get('/{user}/edit', [PlatformAdminController::class, 'edit'])->name('edit');
        Route::put('/{user}', [PlatformAdminController::class, 'update'])->name('update');
        Route::delete('/{user}', [PlatformAdminController::class, 'destroy'])->name('destroy');
        Route::post('/permissions', [PlatformAdminController::class, 'saveVisibility'])->name('permissions.update');
    });

    Route::get('/dashboard/home', [DashboardController::class, 'index'])->name('homepage');
    Route::redirect('/', '/dashboard');

    // Shared lookup used by report and student-assignment filters.
    Route::get('/ajax/sections-by-class', [\App\Http\Controllers\ExamController::class, 'getSectionsByClass'])->name('ajax.sections-by-class');

    // ------------------- Dashboard -------------------
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:view_dashboard')->name('dashboard');

    // ------------------- Admission Management -------------------
    Route::middleware('permission:view_admission_management')->prefix('admissions')->group(function () {
        Route::get('/', [AdmissionController::class, 'hub'])->name('admissions.hub');
        Route::get('/applications', [AdmissionController::class, 'applications'])->name('admissions.applications');
        Route::get('/approved', [AdmissionController::class, 'approved'])->name('admissions.approved');
        Route::get('/converted', [AdmissionController::class, 'converted'])->name('admissions.converted');
        Route::get('/applications/{application}', [AdmissionController::class, 'showApplication'])->name('admissions.applications.show');
        Route::get('/admit-cards', [AdmissionController::class, 'admitCards'])->name('admissions.admit-cards');
        Route::get('/results', [AdmissionController::class, 'results'])->name('admissions.results');
        Route::get('/results/pdf', [AdmissionController::class, 'resultsPdf'])->name('admissions.results.pdf');
        Route::get('/form-sales', [\App\Http\Controllers\AdmissionFormSaleController::class, 'index'])->name('admissions.form-sales');
        Route::get('/form-sales/{sale}/receipt', [\App\Http\Controllers\AdmissionFormSaleController::class, 'receipt'])->name('admissions.form-sales.receipt');
    });
    Route::middleware('permission:sell_admission_forms')->prefix('admissions/form-sales')->group(function () {
        Route::post('/', [\App\Http\Controllers\AdmissionFormSaleController::class, 'store'])->name('admissions.form-sales.store');
        Route::post('/{sale}/cancel', [\App\Http\Controllers\AdmissionFormSaleController::class, 'cancel'])->name('admissions.form-sales.cancel');
    });
    Route::middleware('permission:view_admission_exams')->prefix('admissions/exams')->group(function () {
        Route::get('/', [AdmissionController::class, 'exams'])->name('admissions.exams');
        Route::get('/{exam}/details', [AdmissionController::class, 'examDetails'])->name('admissions.exams.details');
    });
    Route::middleware('permission:create_admission_exams')->prefix('admissions/exams')->group(function () {
        Route::get('/create', [AdmissionController::class, 'createExam'])->name('admissions.exams.create');
        Route::post('/', [AdmissionController::class, 'storeExam'])->name('admissions.exams.store');
    });
    Route::middleware('permission:edit_admission_exams')->prefix('admissions/exams')->group(function () {
        Route::get('/{exam}/edit', [AdmissionController::class, 'editExam'])->name('admissions.exams.edit');
        Route::put('/{exam}', [AdmissionController::class, 'updateExam'])->name('admissions.exams.update');
    });
    Route::middleware('permission:delete_admission_exams')->delete('/admissions/exams/{exam}', [AdmissionController::class, 'deleteExam'])->name('admissions.exams.delete');
    Route::middleware('permission:edit_admission_exams')->post('/admissions/exams/{exam}/toggle', [AdmissionController::class, 'toggleExam'])->name('admissions.exams.toggle');
    Route::middleware('permission:verify_admission_payments')->post('/admissions/applications/{application}/collect-payment', [AdmissionController::class, 'collectPayment'])->name('admissions.applications.collect-payment');
    Route::middleware('permission:enter_admission_marks')->get('/admissions/exams/{exam}/marks', [AdmissionController::class, 'marks'])->name('admissions.marks');
    Route::middleware('permission:enter_admission_marks')->post('/admissions/exams/{exam}/marks', [AdmissionController::class, 'storeMarksBatch'])->name('admissions.marks.batch');
    Route::middleware('permission:enter_admission_marks')->post('/admissions/applications/{application}/marks', [AdmissionController::class, 'storeMarks'])->name('admissions.marks.store');
    Route::middleware('permission:review_admission_applications')->post('/admissions/applications/{application}/review', [AdmissionController::class, 'review'])->name('admissions.applications.review');
    Route::middleware('permission:review_admission_applications')->post('/admissions/applications/bulk-review', [AdmissionController::class, 'bulkReview'])->name('admissions.applications.bulk-review');
    Route::middleware('permission:view_admission_applications')->get('/admissions/applications/{application}/download', [AdmissionController::class, 'applicationPdf'])->name('admissions.applications.download');
    Route::middleware('permission:view_admission_applications,manage_admission_admit_cards')->get('/admissions/admit-cards/pdf', [AdmissionController::class, 'admitCardsPdf'])->name('admissions.admit-cards.pdf');
    Route::middleware('permission:view_admission_applications,manage_admission_admit_cards')->get('/admissions/applications/{application}/admit-card', [AdmissionController::class, 'admitCardPdf'])->name('admissions.applications.admit-card');
    Route::middleware('permission:proceed_admission')->post('/admissions/applications/{application}/convert', [AdmissionController::class, 'convert'])->name('admissions.applications.convert');
    Route::middleware('permission:manage_admission_admit_cards')->post('/admissions/applications/{application}/admit-card', [AdmissionController::class, 'generateAdmitCard'])->name('admissions.admit-cards.generate');

    // ------------------- Hub Pages (accessible to respective module users) -------------------
    Route::middleware('permission:view_academics')->get('/academics', [AcademicsHubController::class, 'index'])->name('academics.hub');
    Route::middleware('permission:view_attendance')->get('/attendance/hub', [AttendanceHubController::class, 'index'])->name('attendance.hub');
    Route::middleware('permission:view_students')->get('/students/hub', [StudentsHubController::class, 'index'])->name('students.hub');
    Route::middleware('permission:view_fees')->get('/fees/hub', [FeesHubController::class, 'index'])->name('fees.hub');
    Route::middleware('permission:view_financials')->get('/financials/hub', [FinancialsHubController::class, 'index'])->name('financials.hub');
    Route::middleware('permission:view_results')->get('/results/hub', [ResultsHubController::class, 'index'])->name('results.hub');
    Route::middleware('permission:view_results')->get('/results/result-sheets', [\App\Http\Controllers\ExamController::class, 'resultSheets'])->name('results.result-sheets');
    Route::middleware('permission:view_results')->get('/results/result-sheets/exams', [\App\Http\Controllers\ExamController::class, 'resultSheetExams'])->name('results.result-sheets.exams');
    Route::middleware('permission:view_results')->prefix('results/exam-routines')->group(function () {
        Route::get('/', [ExamRoutineController::class, 'index'])->name('exam-routines.index');
        Route::get('/print', [ExamRoutineController::class, 'print'])->name('exam-routines.print');
        Route::get('/pdf', [ExamRoutineController::class, 'pdf'])->name('exam-routines.pdf');
        Route::get('/exams', [ExamRoutineController::class, 'exams'])->name('exam-routines.exams');
        Route::get('/groups', [ExamRoutineController::class, 'groups'])->name('exam-routines.groups');
        Route::post('/', [ExamRoutineController::class, 'store'])->name('exam-routines.store');
    });
    Route::middleware('permission:view_hr')->get('/hr/hub', [HrHubController::class, 'index'])->name('hr.hub');
    Route::middleware('permission:view_hr')->prefix('hr')->name('hr.')->group(function () {
        Route::get('/employee-id-cards', [\App\Http\Controllers\HR\EmployeeIdCardController::class, 'index'])->name('employee-id-cards');
        Route::get('/employee-id-cards/pdf', [\App\Http\Controllers\HR\EmployeeIdCardController::class, 'pdf'])->name('employee-id-cards.pdf');
        Route::get('/employee-id-cards/settings', [\App\Http\Controllers\HR\EmployeeIdCardController::class, 'settings'])->name('employee-id-cards.settings.edit');
        Route::post('/employee-id-cards/settings', [\App\Http\Controllers\HR\EmployeeIdCardController::class, 'saveSettings'])->name('employee-id-cards.settings');
    });
    Route::middleware('permission:view_accounts')->get('/accounts/hub', [AccountsHubController::class, 'index'])->name('accounts.hub');
    Route::middleware('permission:view_assets')->get('/assets/hub', [AssetsHubController::class, 'index'])->name('assets.hub');
    Route::middleware('permission:view_institute_settings')->get('/institute/hub', [InstituteHubController::class, 'index'])->name('institute.hub');
    Route::middleware('permission:view_institute_settings')->resource('educational-qualifications', \App\Http\Controllers\EducationalQualificationController::class)->except(['show']);
    Route::middleware('permission:view_location_settings')->get('/location/hub', [LocationHubController::class, 'index'])->name('location.hub');
    Route::middleware('permission:view_shareholders')->get('/shareholders/hub', [ShareholdersHubController::class, 'index'])->name('shareholders.hub');
    Route::middleware('permission:view_budget')->get('/budget/hub', [BudgetHubController::class, 'index'])->name('budget.hub');
    Route::middleware('permission:view_users')->get('/users/hub', [UsersHubController::class, 'index'])->name('users.hub');
    Route::middleware('platform.admin')->get('/audit-trails', [AuditTrailController::class, 'index'])->name('audit-trails.index');
    Route::middleware('platform.admin')->get('/audit-trails/{auditTrail}', [AuditTrailController::class, 'show'])->name('audit-trails.show');
    Route::middleware('permission:view_inventory')->get('/inventory/hub', [InventoryController::class, 'hub'])->name('inventory.hub');
    Route::middleware('permission:view_inventory')->get('/inventory/sales/hub', [InventoryController::class, 'salesHub'])->name('inventory.sales.hub');

    // ------------------- Academics -------------------
    Route::middleware('permission:view_classes')->prefix('classes')->group(function () {
        Route::get('/', [SchoolClassController::class, 'index'])->name('classes.index');
    });

    Route::middleware('permission:create_classes')->prefix('classes')->group(function () {
        Route::get('/create', [SchoolClassController::class, 'create'])->name('classes.create');
        Route::post('/store', [SchoolClassController::class, 'store'])->name('classes.store');
    });

    Route::middleware('permission:edit_classes')->prefix('classes')->group(function () {
        Route::get('/{id}/edit', [SchoolClassController::class, 'edit'])->name('classes.edit');
        Route::post('/{id}/update', [SchoolClassController::class, 'update'])->name('classes.update');
        Route::post('/{id}/toggle_status', [SchoolClassController::class, 'toggleStatus'])->name('classes.toggle-status');
    });

    Route::middleware('permission:delete_classes')->prefix('classes')->group(function () {
        Route::delete('/{id}/delete', [SchoolClassController::class, 'destroy'])->name('classes.delete');
    });

    // ------------------- Student Lists (BANBEIS lookup lists) -------------------
    Route::middleware('permission:view_lookup_lists')->get('/lookups/{list?}', [\App\Http\Controllers\LookupListController::class, 'index'])->name('lookups.index');
    Route::middleware('permission:manage_lookup_lists')->prefix('lookups')->group(function () {
        Route::post('/{list}', [\App\Http\Controllers\LookupListController::class, 'store'])->name('lookups.store');
        Route::put('/{list}/{id}', [\App\Http\Controllers\LookupListController::class, 'update'])->whereNumber('id')->name('lookups.update');
        Route::post('/{list}/{id}/toggle', [\App\Http\Controllers\LookupListController::class, 'toggle'])->whereNumber('id')->name('lookups.toggle');
    });

    Route::middleware('permission:view_sections')->prefix('sections')->group(function () {
        Route::get('/', [SectionController::class, 'index'])->name('sections.index');
    });

    Route::middleware('permission:create_sections')->prefix('sections')->group(function () {
        Route::get('/create', [SectionController::class, 'create'])->name('sections.create');
        Route::post('/store', [SectionController::class, 'store'])->name('sections.store');
    });

    Route::middleware('permission:edit_sections')->prefix('sections')->group(function () {
        Route::get('/{id}/edit', [SectionController::class, 'edit'])->name('sections.edit');
        Route::post('/{id}/update', [SectionController::class, 'update'])->name('sections.update');
        Route::post('/{id}/toggle_status', [SectionController::class, 'toggleStatus'])->name('sections.toggle-status');
    });

    Route::middleware('permission:delete_sections')->prefix('sections')->group(function () {
        Route::delete('/{id}/delete', [SectionController::class, 'destroy'])->name('sections.delete');
    });

    Route::middleware('permission:view_groups')->prefix('groups')->group(function () {
        Route::get('/', [GroupController::class, 'index'])->name('groups.index');
    });

    Route::middleware('permission:create_groups')->prefix('groups')->group(function () {
        Route::get('/create', [GroupController::class, 'create'])->name('groups.create');
        Route::post('/store', [GroupController::class, 'store'])->name('groups.store');
    });

    Route::middleware('permission:edit_groups')->prefix('groups')->group(function () {
        Route::get('/{id}/edit', [GroupController::class, 'edit'])->name('groups.edit');
        Route::post('/{id}/update', [GroupController::class, 'update'])->name('groups.update');
        Route::post('/{id}/toggle_status', [GroupController::class, 'toggleStatus'])->name('groups.toggle-status');
    });

    Route::middleware('permission:delete_groups')->prefix('groups')->group(function () {
        Route::delete('/{id}/delete', [GroupController::class, 'destroy'])->name('groups.delete');
    });

    Route::middleware('permission:view_sessions')->prefix('sessions')->group(function () {
        Route::get('/', [AcademicSessionController::class, 'index'])->name('sessions.index');
    });

    Route::middleware('permission:create_sessions')->prefix('sessions')->group(function () {
        Route::get('/create', [AcademicSessionController::class, 'create'])->name('sessions.create');
        Route::post('/store', [AcademicSessionController::class, 'store'])->name('sessions.store');
    });

    Route::middleware('permission:edit_sessions')->prefix('sessions')->group(function () {
        Route::get('/{id}/edit', [AcademicSessionController::class, 'edit'])->name('sessions.edit');
        Route::post('/{id}/update', [AcademicSessionController::class, 'update'])->name('sessions.update');
        Route::post('/{id}/toggle_status', [AcademicSessionController::class, 'toggleStatus'])->name('sessions.toggle-status');
    });

    Route::middleware('permission:delete_sessions')->prefix('sessions')->group(function () {
        Route::delete('/{id}/delete', [AcademicSessionController::class, 'destroy'])->name('sessions.delete');
    });

    Route::middleware('permission:view_subjects')->prefix('subjects')->group(function () {
        Route::get('/', [SubjectController::class, 'index'])->name('subjects.index');
        Route::get('/classwise', [SubjectController::class, 'indexClasswise'])->name('subjects.classwise');
        Route::get('/print', [SubjectController::class, 'print'])->name('subjects.print');
        Route::get('/pdf', [SubjectController::class, 'pdf'])->name('subjects.pdf');
        Route::get('/by-class', [SubjectController::class, 'getSubjectsByClass'])->name('subjects.by-class');
    });

    Route::middleware('permission:create_subjects')->prefix('subjects')->group(function () {
        Route::get('/create', [SubjectController::class, 'create'])->name('subjects.create');
        Route::post('/store', [SubjectController::class, 'store'])->name('subjects.store');
    });

    Route::middleware('permission:view_subjects')->prefix('subjects')->group(function () {
        Route::get('/{subject}', [SubjectController::class, 'show'])->name('subjects.show');
    });

    Route::middleware('permission:edit_subjects')->prefix('subjects')->group(function () {
        Route::get('/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
        Route::put('/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::post('/{subject}/toggle-status', [SubjectController::class, 'toggleStatus'])->name('subjects.toggle-status');
        Route::post('/{subject}/toggle-tutorial-exam', [SubjectController::class, 'toggleTutorialExam'])->name('subjects.toggle-tutorial-exam');
        Route::post('/assign-to-class', [SubjectController::class, 'assignToClass'])->name('subjects.assign');
        Route::post('/reorder', [SubjectController::class, 'reorder'])->name('subjects.reorder');
        Route::delete('/assignment/{id}', [SubjectController::class, 'removeAssignment'])->name('subjects.removeAssignment');
        Route::post('/assignment/{id}/archive', [SubjectController::class, 'removeAssignment'])->name('subjects.archiveAssignment');
        Route::delete('/{subject}/class-config/{config}', [SubjectController::class, 'removeClassConfig'])->name('subjects.class-config.delete');
        Route::post('/{subject}/class-config/{config}/remove', [SubjectController::class, 'removeClassConfig'])->name('subjects.class-config.remove');
    });

    Route::middleware('permission:delete_subjects')->prefix('subjects')->group(function () {
        Route::delete('/{subject}', [SubjectController::class, 'destroy'])->name('subjects.delete');
    });

    Route::middleware('permission:create_routines')->prefix('routines')->group(function () {
        Route::get('/create', [RoutineController::class, 'create'])->name('routines.create');
        Route::post('/store', [RoutineController::class, 'store'])->name('routines.store');
    });

    Route::middleware('permission:view_routines')->prefix('routines')->group(function () {
        Route::get('/', [RoutineController::class, 'index'])->name('routines.index');
        Route::get('/print', [RoutineController::class, 'print'])->name('routines.print');
        Route::get('/pdf', [RoutineController::class, 'pdf'])->name('routines.pdf');
        Route::post('/playground/save', [RoutineController::class, 'savePlayground'])->middleware('permission:edit_routines')->name('routines.playground.save');
        Route::post('/teacherwise-playground/save', [RoutineController::class, 'saveTeacherwisePlayground'])->middleware('permission:edit_routines')->name('routines.teacherwise-playground.save');
        Route::post('/teacherwise-playground/teachers', [RoutineController::class, 'saveTeacherVisibility'])->middleware('permission:edit_routines')->name('routines.teacherwise-playground.teachers');
        Route::get('/{id}', [RoutineController::class, 'show'])->whereNumber('id')->name('routines.show');
    });

    Route::middleware('permission:edit_routines')->prefix('routines')->group(function () {
        Route::get('/{id}/edit', [RoutineController::class, 'edit'])->whereNumber('id')->name('routines.edit');
        Route::post('/{id}/update', [RoutineController::class, 'update'])->whereNumber('id')->name('routines.update');
    });

    Route::middleware('permission:delete_routines')->prefix('routines')->group(function () {
        Route::delete('/{id}/delete', [RoutineController::class, 'destroy'])->whereNumber('id')->name('routines.delete');
    });

    Route::middleware('permission:view_routines')->prefix('class-schedules')->group(function () {
        Route::get('/', [ClassScheduleController::class, 'index'])->name('class-schedules.index');
    });

    Route::middleware('permission:create_routines')->prefix('class-schedules')->group(function () {
        Route::get('/create', [ClassScheduleController::class, 'create'])->name('class-schedules.create');
        Route::post('/store', [ClassScheduleController::class, 'store'])->name('class-schedules.store');
    });

    Route::middleware('permission:edit_routines')->prefix('class-schedules')->group(function () {
        Route::get('/{id}/edit', [ClassScheduleController::class, 'edit'])->whereNumber('id')->name('class-schedules.edit');
        Route::post('/{id}/update', [ClassScheduleController::class, 'update'])->whereNumber('id')->name('class-schedules.update');
    });

    Route::middleware('permission:delete_routines')->prefix('class-schedules')->group(function () {
        Route::delete('/{id}/delete', [ClassScheduleController::class, 'destroy'])->whereNumber('id')->name('class-schedules.delete');
    });

    Route::middleware('permission:view_classrooms')->prefix('classrooms')->group(function () {
        Route::get('/', [ClassroomController::class, 'index'])->name('classrooms.index');
    });

    Route::middleware('permission:create_classrooms')->prefix('classrooms')->group(function () {
        Route::get('/create', [ClassroomController::class, 'create'])->name('classrooms.create');
        Route::post('/store', [ClassroomController::class, 'store'])->name('classrooms.store');
    });

    Route::middleware('permission:edit_classrooms')->prefix('classrooms')->group(function () {
        Route::get('/{id}/edit', [ClassroomController::class, 'edit'])->name('classrooms.edit');
        Route::post('/{id}/update', [ClassroomController::class, 'update'])->name('classrooms.update');
    });

    Route::middleware('permission:delete_classrooms')->prefix('classrooms')->group(function () {
        Route::delete('/{id}/delete', [ClassroomController::class, 'destroy'])->name('classrooms.delete');
    });

    // ------------------- Online Learning & LMS -------------------
    Route::middleware('permission:view_academics')->prefix('lms')->group(function () {
        Route::get('/courses', [LMSController::class, 'courses'])->name('lms.courses');
        Route::get('/courses/create', [LMSController::class, 'createCourse'])->name('lms.courses.create');
        Route::post('/courses/store', [LMSController::class, 'storeCourse'])->name('lms.courses.store');
        Route::get('/assignments', [LMSController::class, 'assignments'])->name('lms.assignments');
        Route::get('/assignments/create', [LMSController::class, 'createAssignment'])->name('lms.assignments.create');
        Route::post('/assignments/store', [LMSController::class, 'storeAssignment'])->name('lms.assignments.store');
        Route::get('/digital-classroom', [LMSController::class, 'digitalClassroom'])->name('lms.digital_classroom');
        Route::get('/video-conference', [LMSController::class, 'videoConference'])->name('lms.video_conference');
        Route::get('/content-management', [LMSController::class, 'contentManagement'])->name('lms.content_management');
    });

    // ------------------- Lesson Plan -------------------
    Route::middleware('permission:view_academics')->prefix('lessonplan')->group(function () {
        Route::get('/', [LessonPlanController::class, 'index'])->name('lessonplan.index');
        Route::get('/create', [LessonPlanController::class, 'create'])->name('lessonplan.create');
        Route::post('/store', [LessonPlanController::class, 'store'])->name('lessonplan.store');
        Route::get('/{id}/edit', [LessonPlanController::class, 'edit'])->name('lessonplan.edit');
        Route::post('/{id}/update', [LessonPlanController::class, 'update'])->name('lessonplan.update');
        Route::delete('/{id}', [LessonPlanController::class, 'destroy'])->name('lessonplan.destroy');
        Route::get('/overview', [LessonPlanController::class, 'overview'])->name('lessonplan.overview');
        Route::get('/{id}/view', [LessonPlanController::class, 'view'])->name('lessonplan.view');
    });

    Route::middleware('permission:view_academics')->group(function () {
        Route::get('/lessons', [LessonController::class, 'index'])->name('lessons.index');
        Route::get('/lessons/create', [LessonController::class, 'create'])->name('lessons.create');
        Route::post('/lessons/store', [LessonController::class, 'store'])->name('lessons.store');
        Route::get('/lessons/{id}/edit', [LessonController::class, 'edit'])->name('lessons.edit');
        Route::post('/lessons/{id}/update', [LessonController::class, 'update'])->name('lessons.update');
        Route::delete('/lessons/{id}/delete', [LessonController::class, 'destroy'])->name('lessons.delete');

        Route::get('/topics', [TopicController::class, 'index'])->name('topics.index');
        Route::get('/topics/create', [TopicController::class, 'create'])->name('topics.create');
        Route::post('/topics/store', [TopicController::class, 'store'])->name('topics.store');
        Route::get('/topics/{id}/edit', [TopicController::class, 'edit'])->name('topics.edit');
        Route::post('/topics/{id}/update', [TopicController::class, 'update'])->name('topics.update');
        Route::delete('/topics/{id}/delete', [TopicController::class, 'destroy'])->name('topics.delete');

        Route::get('/lessonplans', [LessonPlanController::class, 'index'])->name('lessonplans.index');
        Route::get('/lessonplans/create', [LessonPlanController::class, 'create'])->name('lessonplans.create');
        Route::post('/lessonplans/store', [LessonPlanController::class, 'store'])->name('lessonplans.store');
        Route::get('/lessonplans/{id}/edit', [LessonPlanController::class, 'edit'])->name('lessonplans.edit');
        Route::post('/lessonplans/{id}/update', [LessonPlanController::class, 'update'])->name('lessonplans.update');
        Route::delete('/lessonplans/{id}/delete', [LessonPlanController::class, 'destroy'])->name('lessonplans.delete');

        Route::get('/homework', [LessonPlanController::class, 'homework'])->name('homework.index');
    });

    // ------------------- Students -------------------
    // Used by the admission, create and edit forms, so any permission that opens one of them will do.
    Route::post('/students/scan-document', \App\Http\Controllers\DocumentScanController::class)
        ->middleware(['permission:view_students,view_card_add_student,create_students,edit_students', 'throttle:20,1'])
        ->name('students.scan-document');

    // ------------------- BANBEIS -------------------
    Route::middleware('permission:manage_annual_survey_settings')->prefix('annual-survey/settings')->name('annual-survey.surveys.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Banbeis\SurveySettingsController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Banbeis\SurveySettingsController::class, 'store'])->name('store');
        Route::put('/{survey}', [\App\Http\Controllers\Banbeis\SurveySettingsController::class, 'update'])->name('update');
    });

    Route::middleware('permission:view_annual_survey_reports')->prefix('annual-survey/reports')->name('annual-survey.reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Banbeis\BanbeisReportController::class, 'index'])->name('index');
        Route::get('/print', [\App\Http\Controllers\Banbeis\BanbeisReportController::class, 'print'])->name('print');
        Route::get('/{number}', [\App\Http\Controllers\Banbeis\BanbeisReportController::class, 'show'])->whereNumber('number')->name('show');
        Route::get('/{number}/cell', [\App\Http\Controllers\Banbeis\BanbeisReportController::class, 'cell'])->whereNumber('number')->name('cell');
    });

    // Before the /students/{id}/... routes, which would otherwise catch these URLs.
    Route::middleware('permission:view_student_strength_report')->group(function () {
        Route::get('/students/strength-report', [\App\Http\Controllers\StudentStrengthReportController::class, 'index'])->name('students.strength-report');
        Route::get('/students/strength-report/pdf', [\App\Http\Controllers\StudentStrengthReportController::class, 'pdf'])->name('students.strength-report.pdf');
    });
    Route::middleware('permission:view_students,view_card_add_student')->group(function () {
        Route::get('/students/admission', [\App\Http\Controllers\StudentLifecycleController::class, 'admissionForm'])->name('students.admission');
        Route::post('/students/admission', [\App\Http\Controllers\StudentLifecycleController::class, 'admissionStore'])->name('students.admission.store');
        Route::get('/students/promote', [\App\Http\Controllers\StudentLifecycleController::class, 'promoteIndex'])->name('students.promote');
        Route::post('/students/promote', [\App\Http\Controllers\StudentLifecycleController::class, 'promoteStore'])->name('students.promote.store');
        Route::get('/students/correction', [\App\Http\Controllers\StudentLifecycleController::class, 'correctionIndex'])->name('students.correction');
        Route::post('/students/correction/{id}', [\App\Http\Controllers\StudentLifecycleController::class, 'correctionUpdate'])->name('students.correction.update');
        Route::get('/students/checkout', [\App\Http\Controllers\StudentLifecycleController::class, 'checkoutIndex'])->name('students.checkout');
        Route::post('/students/checkout/{id}', [\App\Http\Controllers\StudentLifecycleController::class, 'checkoutStore'])->name('students.checkout.store');
        Route::get('/students/checked-out', [\App\Http\Controllers\StudentLifecycleController::class, 'checkedOutIndex'])->name('students.checked-out');
        Route::post('/students/checked-out/{id}/restore', [\App\Http\Controllers\StudentLifecycleController::class, 'restoreCheckedOut'])->name('students.checked-out.restore');
        Route::get('/students/history', [\App\Http\Controllers\StudentLifecycleController::class, 'historyIndex'])->name('students.history');
        Route::get('/students/history/{student}', [\App\Http\Controllers\StudentLifecycleController::class, 'historyShow'])->name('students.history.show');
        Route::get('/students/certificates', [\App\Http\Controllers\StudentLifecycleController::class, 'certificateIndex'])->name('students.certificates');
        Route::get('/students/certificates/{student}/types/{certificate}', [\App\Http\Controllers\StudentLifecycleController::class, 'certificatePreview'])->name('students.certificate.preview');
        Route::get('/students/certificates/{student}/types/{certificate}/pdf', [\App\Http\Controllers\StudentLifecycleController::class, 'certificatePdf'])->name('students.certificate.pdf');
        Route::get('/students/certificates/{student}/tc', [\App\Http\Controllers\StudentLifecycleController::class, 'transferCertificate'])->name('students.tc');
        Route::get('/students/certificates/{student}/tc/pdf', [\App\Http\Controllers\StudentLifecycleController::class, 'transferCertificatePdf'])->name('students.tc.pdf');
        Route::get('/students/certificates/{student}/testimonial', [\App\Http\Controllers\StudentLifecycleController::class, 'testimonial'])->name('students.testimonial');
        Route::get('/students/certificates/{student}/testimonial/pdf', [\App\Http\Controllers\StudentLifecycleController::class, 'testimonialPdf'])->name('students.testimonial.pdf');

        Route::get('/students/birthdays', [\App\Http\Controllers\StudentBirthdayController::class, 'index'])->name('students.birthdays');
        Route::get('/students/birthdays/{student}/card/preview', [\App\Http\Controllers\StudentBirthdayController::class, 'birthdayCardPreview'])->name('students.birthdays.card.preview');
        Route::get('/students/id-cards', [\App\Http\Controllers\GenerateIdCardController::class, 'index'])->name('students.id-cards');
        Route::post('/students/id-cards/settings', [\App\Http\Controllers\GenerateIdCardController::class, 'saveSettings'])->name('students.id-cards.settings');
        Route::get('/students/id-cards/pdf', [\App\Http\Controllers\GenerateIdCardController::class, 'pdf'])->name('students.id-cards.pdf');
        Route::get('/students/id-cards/settings', [\App\Http\Controllers\GenerateIdCardController::class, 'settings'])->name('students.id-cards.settings.edit');
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/{id}', [StudentController::class, 'show'])->whereNumber('id')->name('students.show');
        Route::get('/students/{id}/pdf', [StudentController::class, 'pdf'])->name('students.pdf');
        Route::get('/students/{id}/documents/{document}', [StudentController::class, 'document'])->name('students.document');
        Route::get('/students/pdf/list', [StudentController::class, 'listPdf'])->name('students.list-pdf');
        Route::get('/students/progress', [StudentController::class, 'progressTracking'])->name('students.progress');
        Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
    });

    Route::middleware('permission:create_students')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students/store', [StudentController::class, 'store'])->name('students.store');
        Route::get('/create_mobile_account', [StudentController::class, 'createMobileAccounts'])->name('students.mobile-accounts.create');
    });

    Route::middleware('permission:edit_students')->group(function () {
        Route::get('/students/{id}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::post('/students/{id}/update', [StudentController::class, 'update'])->name('students.update');
        Route::post('students/{id}/toggle-status', [StudentController::class, 'toggleStatus'])->name('students.toggle-status');
    });

    Route::middleware('permission:delete_students')->delete('/students/{id}/delete', [StudentController::class, 'destroy'])->name('students.delete');

    // ------------------- Attendance -------------------
    Route::middleware('permission:view_attendance,view_card_mark_attendance')->prefix('teacher')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/load', [AttendanceController::class, 'load'])->name('attendance.load');
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::match(['put', 'patch'], '/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
        Route::get('/attendance/report/daily', [\App\Http\Controllers\DailyAttendanceReportController::class, 'index'])
            ->middleware('permission:view_card_monthly_attendance_report')
            ->name('attendance.report.daily');
        Route::get('/attendance/report/daily/pdf', [\App\Http\Controllers\DailyAttendanceReportController::class, 'pdf'])
            ->middleware('permission:view_card_monthly_attendance_report')
            ->name('attendance.report.daily.pdf');
        Route::get('/attendance/report/monthly', [\App\Http\Controllers\MonthlyAttendanceReportController::class, 'index'])->name('attendance.report.monthly');
        Route::get('/attendance/report/monthly/load', [\App\Http\Controllers\MonthlyAttendanceReportController::class, 'load'])->name('attendance.report.monthly.load');
        Route::get('/attendance/report/monthly/pdf', [\App\Http\Controllers\MonthlyAttendanceReportController::class, 'pdf'])->name('attendance.report.monthly.pdf');
    });

    Route::middleware('auth')->prefix('attendance/settings')->name('attendance.settings.')->group(function () {
        Route::get('/', [\App\Http\Controllers\AttendanceSettingsController::class, 'index'])->name('index');
        Route::post('/access', [\App\Http\Controllers\AttendanceSettingsController::class, 'saveAccess'])->name('access');
        Route::post('/weekends', [\App\Http\Controllers\AttendanceSettingsController::class, 'saveWeekends'])->name('weekends');
        Route::post('/holidays', [\App\Http\Controllers\AttendanceSettingsController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [\App\Http\Controllers\AttendanceSettingsController::class, 'destroyHoliday'])->name('holidays.destroy');
    });

    Route::middleware('permission:manage_teacher_section_assignments')->group(function () {
        Route::get('/teacher-section-assignments', [TeacherSectionAssignmentController::class, 'index'])->name('teacher-section-assignments.index');
        Route::post('/teacher-section-assignments', [TeacherSectionAssignmentController::class, 'store'])->name('teacher-section-assignments.store');
        Route::delete('/teacher-section-assignments/{teacherSectionAssignment}', [TeacherSectionAssignmentController::class, 'destroy'])->name('teacher-section-assignments.destroy');
    });

    // ------------------- Student Services (Aggregate permission for student wellbeing) -------------------
    Route::middleware('permission:view_students')->prefix('health')->group(function () {
        Route::get('/', [HealthController::class, 'index'])->name('health.index');
        Route::get('/create', [HealthController::class, 'create'])->name('health.create');
        Route::post('/store', [HealthController::class, 'store'])->name('health.store');
        Route::get('/{id}/edit', [HealthController::class, 'edit'])->name('health.edit');
        Route::post('/{id}/update', [HealthController::class, 'update'])->name('health.update');
        Route::delete('/{id}', [HealthController::class, 'destroy'])->name('health.destroy');
    });

    Route::middleware('permission:view_students')->prefix('discipline')->group(function () {
        Route::get('/', [DisciplineController::class, 'index'])->name('discipline.index');
        Route::get('/create', [DisciplineController::class, 'create'])->name('discipline.create');
        Route::post('/store', [DisciplineController::class, 'store'])->name('discipline.store');
        Route::get('/incidents', [DisciplineController::class, 'incidents'])->name('discipline.incidents');
        Route::get('/reports', [DisciplineController::class, 'reports'])->name('discipline.reports');
    });

    Route::middleware('permission:view_students')->prefix('activities')->group(function () {
        Route::get('/', [ActivityController::class, 'index'])->name('activities.index');
        Route::get('/create', [ActivityController::class, 'create'])->name('activities.create');
        Route::post('/store', [ActivityController::class, 'store'])->name('activities.store');
        Route::get('/{id}/edit', [ActivityController::class, 'edit'])->name('activities.edit');
        Route::post('/{id}/update', [ActivityController::class, 'update'])->name('activities.update');
    });

    Route::middleware('permission:view_students')->prefix('sports')->group(function () {
        Route::get('/', [SportsController::class, 'index'])->name('sports.index');
        Route::get('/create', [SportsController::class, 'create'])->name('sports.create');
        Route::post('/store', [SportsController::class, 'store'])->name('sports.store');
        Route::get('/teams', [SportsController::class, 'teams'])->name('sports.teams');
        Route::get('/tournaments', [SportsController::class, 'tournaments'])->name('sports.tournaments');
    });

    Route::middleware('permission:view_students')->prefix('clubs')->group(function () {
        Route::get('/', [ClubController::class, 'index'])->name('clubs.index');
        Route::get('/create', [ClubController::class, 'create'])->name('clubs.create');
        Route::post('/store', [ClubController::class, 'store'])->name('clubs.store');
        Route::get('/memberships', [ClubController::class, 'memberships'])->name('clubs.memberships');
    });

    Route::middleware('permission:view_students')->prefix('counseling')->group(function () {
        Route::get('/', [CounselingController::class, 'index'])->name('counseling.index');
        Route::get('/sessions', [CounselingController::class, 'sessions'])->name('counseling.sessions');
        Route::get('/records', [CounselingController::class, 'records'])->name('counseling.records');
    });

    // ------------------- Reports -------------------
    Route::middleware('permission:view_reports_hub,view_card_view_reports')->group(function () {
        Route::get('/reports/hub', [ReportController::class, 'hub'])->name('reports.hub');
        // Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::middleware('permission:view_student_payment_report')->group(function () {
        Route::get('/reports/student-payment', [\App\Http\Controllers\StudentPaymentReportController::class, 'index'])->name('reports.student-payment');
        Route::get('/reports/student-payment/pdf', [\App\Http\Controllers\StudentPaymentReportController::class, 'pdf'])->name('reports.student-payment.pdf');
        Route::get('/reports/student', [\App\Http\Controllers\StudentPaymentReportController::class, 'index'])->name('reports.student');
    });

    // ------------------- Fees & Accounts -------------------
    Route::middleware('auth')->prefix('fee-categories')->group(function () {
        Route::get('/', [FeeCategoryController::class, 'index'])->name('fee-categories.index');
        Route::get('/create', [FeeCategoryController::class, 'create'])->name('fee-categories.create');
        Route::post('/', [FeeCategoryController::class, 'store'])->name('fee-categories.store');
        Route::get('{id}/edit', [FeeCategoryController::class, 'edit'])->name('fee-categories.edit');
        Route::put('{id}', [FeeCategoryController::class, 'update'])->name('fee-categories.update');
        Route::post('{id}/toggle-status', [FeeCategoryController::class, 'toggleStatus'])->name('fee-categories.toggle-status');
        Route::delete('{id}', [FeeCategoryController::class, 'destroy'])->name('fee-categories.delete');
    });

    Route::middleware('auth')->prefix('fee-sets')->group(function () {
        Route::get('/', [FeeSetController::class, 'index'])->name('fee-sets.index');
        Route::get('/create', [FeeSetController::class, 'create'])->name('fee-sets.create');
        Route::post('/', [FeeSetController::class, 'store'])->name('fee-sets.store');
        Route::post('/duplicate', [FeeSetController::class, 'duplicate'])->name('fee-sets.duplicate');
        Route::get('{id}/edit', [FeeSetController::class, 'edit'])->name('fee-sets.edit');
        Route::put('{id}', [FeeSetController::class, 'update'])->name('fee-sets.update');
        Route::delete('{id}', [FeeSetController::class, 'destroy'])->name('fee-sets.destroy');
    });

    Route::middleware('auth')->prefix('fees')->group(function () {
        Route::get('/{id}/edit', [FeeController::class, 'edit'])->name('fees.edit');
        Route::post('/{id}/update', [FeeController::class, 'update'])->name('fees.update');
        Route::post('/{id}/toggle-status', [FeeController::class, 'toggleStatus'])->name('fees.toggle-status');
        Route::post('/bulk-toggle-status', [FeeController::class, 'bulkToggleStatus'])->name('fees.bulk-toggle-status');
        Route::delete('/{id}/delete', [FeeController::class, 'destroy'])->name('fees.delete');
    });

    Route::middleware('permission:manage_income_categories')->prefix('income-categories')->group(function () {
        Route::get('/', [IncomeCategoryController::class, 'index'])->name('income-categories.index');
        Route::get('/create', [IncomeCategoryController::class, 'create'])->name('income-categories.create');
        Route::post('/store', [IncomeCategoryController::class, 'store'])->name('income-categories.store');
        Route::get('/{incomeCategory}/edit', [IncomeCategoryController::class, 'edit'])->name('income-categories.edit');
        Route::put('/{incomeCategory}/update', [IncomeCategoryController::class, 'update'])->name('income-categories.update');
        Route::delete('/{incomeCategory}/destroy', [IncomeCategoryController::class, 'destroy'])->name('income-categories.destroy');
    });

    Route::middleware('permission:manage_expense_categories')->prefix('expense-categories')->group(function () {
        Route::get('/', [ExpenseCategoryController::class, 'index'])->name('expense-categories.index');
        Route::get('/create', [ExpenseCategoryController::class, 'create'])->name('expense-categories.create');
        Route::post('/store', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
        Route::get('/{expenseCategory}/edit', [ExpenseCategoryController::class, 'edit'])->name('expense-categories.edit');
        Route::put('/{expenseCategory}/update', [ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
        Route::delete('/{expenseCategory}/destroy', [ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');
    });

    Route::middleware('permission:manage_incomes')->prefix('incomes')->group(function () {
        Route::get('/', [IncomeController::class, 'index'])->name('incomes.index');
        Route::get('/create', [IncomeController::class, 'create'])->name('incomes.create');
        Route::post('/store', [IncomeController::class, 'store'])->name('incomes.store');
        Route::get('/{income}/edit', [IncomeController::class, 'edit'])->name('incomes.edit');
        Route::put('/{income}/update', [IncomeController::class, 'update'])->name('incomes.update');
        Route::delete('/{income}/destroy', [IncomeController::class, 'destroy'])->name('incomes.destroy');
        Route::get('/{income}/voucher', [IncomeController::class, 'voucher'])->name('incomes.voucher');
    });

    Route::middleware('permission:manage_expenses')->prefix('expenses')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/store', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/{expense}/update', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/{expense}/destroy', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/{expense}/voucher', [ExpenseController::class, 'voucher'])->name('expenses.voucher');
    });

    Route::middleware('permission:manage_bank_accounts')->prefix('bank-accounts')->group(function () {
        Route::get('/', [BankAccountController::class, 'index'])->name('bank-accounts.index');
        Route::get('/create', [BankAccountController::class, 'create'])->name('bank-accounts.create');
        Route::post('/store', [BankAccountController::class, 'store'])->name('bank-accounts.store');
        Route::get('/{bankAccount}/edit', [BankAccountController::class, 'edit'])->name('bank-accounts.edit');
        Route::put('/{bankAccount}/update', [BankAccountController::class, 'update'])->name('bank-accounts.update');
        Route::delete('/{bankAccount}/destroy', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');
    });

    Route::middleware('permission:manage_mobile_banking_accounts')->prefix('mobile-banking-accounts')->group(function () {
        Route::get('/', [MobileBankingAccountController::class, 'index'])->name('mobile-banking-accounts.index');
        Route::get('/create', [MobileBankingAccountController::class, 'create'])->name('mobile-banking-accounts.create');
        Route::post('/store', [MobileBankingAccountController::class, 'store'])->name('mobile-banking-accounts.store');
        Route::get('/{mobileBankingAccount}/edit', [MobileBankingAccountController::class, 'edit'])->name('mobile-banking-accounts.edit');
        Route::put('/{mobileBankingAccount}/update', [MobileBankingAccountController::class, 'update'])->name('mobile-banking-accounts.update');
        Route::delete('/{mobileBankingAccount}/destroy', [MobileBankingAccountController::class, 'destroy'])->name('mobile-banking-accounts.destroy');
    });

    Route::middleware('permission:manage_hand_cash')->prefix('hand-cash')->group(function () {
        Route::get('/', [HandCashController::class, 'index'])->name('hand-cash.index');
        Route::get('/create', [HandCashController::class, 'create'])->name('hand-cash.create');
        Route::post('/store', [HandCashController::class, 'store'])->name('hand-cash.store');
        Route::post('/transfer-to-bank', [HandCashController::class, 'transferToBank'])->name('hand-cash.transfer-to-bank');
        Route::get('/{handCash}/edit', [HandCashController::class, 'edit'])->name('hand-cash.edit');
        Route::put('/{handCash}/update', [HandCashController::class, 'update'])->name('hand-cash.update');
        Route::delete('/{handCash}/destroy', [HandCashController::class, 'destroy'])->name('hand-cash.destroy');
    });

    // Fee Collection & Reports
    Route::middleware('auth')->group(function () {
        Route::get('/fees/due-report', [\App\Http\Controllers\FeeDueReportController::class, 'index'])->name('fees.due-report');
        Route::get('/fees/due-report/pdf', [\App\Http\Controllers\FeeDueReportController::class, 'pdf'])->name('fees.due-report.pdf');
        Route::get('/fees/payment-report', [\App\Http\Controllers\StudentPaymentReportController::class, 'index'])->name('fees.payment-report');
        Route::get('/fees/payment-report/pdf', [\App\Http\Controllers\StudentPaymentReportController::class, 'pdf'])->name('fees.payment-report.pdf');
        Route::get('/fees/student-receive-report', [\App\Http\Controllers\StudentPaymentReportController::class, 'receiveIndex'])->name('fees.student-receive-report');
        Route::get('/fees/student-receive-report/pdf', [\App\Http\Controllers\StudentPaymentReportController::class, 'receivePdf'])->name('fees.student-receive-report.pdf');
        Route::get('/fees/student-receivable-report', [\App\Http\Controllers\StudentReceivableReportController::class, 'index'])->name('fees.student-receivable-report');
        Route::get('/fees/student-receivable-report/pdf', [\App\Http\Controllers\StudentReceivableReportController::class, 'pdf'])->name('fees.student-receivable-report.pdf');
        Route::get('/fees/all-in-one-report', [\App\Http\Controllers\AllInOneReportController::class, 'index'])->name('fees.all-in-one-report');
        Route::get('/fees/all-in-one-report/pdf', [\App\Http\Controllers\AllInOneReportController::class, 'pdf'])->name('fees.all-in-one-report.pdf');
        Route::get('/fees/student-due-report', [\App\Http\Controllers\StudentDueReportController::class, 'index'])->name('fees.student-due-report');
        Route::get('/fees/student-due-report/pdf', [\App\Http\Controllers\StudentDueReportController::class, 'pdf'])->name('fees.student-due-report.pdf');
        Route::get('/fees/student-due-report/monthwise-pdf', [\App\Http\Controllers\StudentDueReportController::class, 'monthwisePdf'])->name('fees.student-due-report.monthwise-pdf');
        Route::get('/fees/student-ledger', [\App\Http\Controllers\StudentLedgerReportController::class, 'index'])->name('fees.student-ledger.index');
        Route::get('/fees/student-ledger/{student}', [\App\Http\Controllers\StudentLedgerReportController::class, 'show'])->name('fees.student-ledger.show');
        Route::get('/fees/student-ledger/{student}/pdf', [\App\Http\Controllers\StudentLedgerReportController::class, 'pdf'])->name('fees.student-ledger.pdf');
        Route::get('/fees/discount-list', [\App\Http\Controllers\DiscountListController::class, 'index'])->name('fees.discount-list');
        Route::get('/fees/discount-list/pdf', [\App\Http\Controllers\DiscountListController::class, 'pdf'])->name('fees.discount-list.pdf');
    });

    Route::middleware('permission:view_fees,view_card_collect_fees')->group(function () {
        Route::get('/fees/collect', [FeeCollectionController::class, 'index'])->name('fees.collect');
        Route::get('/fees/collect_payment', [FeeCollectionController::class, 'collect_payment'])->name('fees.collect_payment');
        Route::post('/fees/{student}/individual', [FeeCollectionController::class, 'storeIndividualFee'])->name('fees.individual.store');
        Route::post('/fees/switch-student', [FeeCollectionController::class, 'switchStudent'])->name('fees.switch_student');
        Route::get('/fees/search-student', [FeeCollectionController::class, 'searchStudents'])->name('fees.search-student');
        Route::post('/fees/pay', [FeeCollectionController::class, 'pay'])->name('fees.pay');
        Route::get('/fees/category-pay', [FeeCollectionController::class, 'categoryPay'])->name('fees.category.pay');
        Route::get('/fees/load-category-fees', [FeeCollectionController::class, 'loadCategoryFees'])->name('fees.load.category');
        Route::post('/fees/category-pay', [FeeCollectionController::class, 'storeCategoryPayment'])->name('fees.category.store');
        Route::get('/fees/search', [FeeCollectionController::class, 'searchStudents'])->name('fees.search');
    });

    Route::middleware('permission:view_payment_requests')->prefix('fees/payment-requests')->name('payment-requests.')->group(function () {
        Route::get('/', [\App\Http\Controllers\PaymentRequestController::class, 'index'])->name('index');
        Route::get('/{paymentRequest}', [\App\Http\Controllers\PaymentRequestController::class, 'show'])->whereNumber('paymentRequest')->name('show');
    });

    Route::middleware('permission:collect_payment_requests')->get('/fees/payment-requests/{paymentRequest}/collect', [\App\Http\Controllers\PaymentRequestController::class, 'collect'])->whereNumber('paymentRequest')->name('payment-requests.collect');
    Route::middleware('permission:cancel_payment_requests')->post('/fees/payment-requests/{paymentRequest}/cancel', [\App\Http\Controllers\PaymentRequestController::class, 'cancel'])->whereNumber('paymentRequest')->name('payment-requests.cancel');

    Route::middleware('permission:manage_transactions')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/store', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
        Route::put('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
        Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
        Route::delete('/payment-items/{paymentItem}', [PaymentController::class, 'removeItem'])->name('payment-items.remove');
        Route::delete('/inventory-sale-items/{saleItem}', [PaymentController::class, 'removeInventoryItem'])->name('inventory-sale-items.remove');
    });

    Route::middleware('permission:view_accounts')->get('/accounts', [AccountController::class, 'getAccounts'])->name('accounts.index');

    Route::middleware('permission:manage_scholarships')->prefix('scholarships')->group(function () {
        Route::get('/', [ScholarshipController::class, 'index'])->name('scholarships.index');
        Route::get('/pdf', [ScholarshipController::class, 'pdf'])->name('scholarships.pdf');
        Route::get('/create', [ScholarshipController::class, 'create'])->name('scholarships.create');
        Route::get('/students', [ScholarshipController::class, 'getStudents'])->name('scholarships.students');
        Route::post('/bulk', [ScholarshipController::class, 'storeBulk'])->name('scholarships.storeBulk');
        Route::delete('/{scholarship}', [ScholarshipController::class, 'destroy'])->name('scholarships.destroy');
    });

    Route::middleware('permission:manage_free_studentships')->prefix('free-studentships')->group(function () {
        Route::get('/', [FreeStudentshipController::class, 'index'])->name('free-studentships.index');
        Route::get('/pdf', [FreeStudentshipController::class, 'pdf'])->name('free-studentships.pdf');
        Route::get('/create', [FreeStudentshipController::class, 'create'])->name('free-studentships.create');
        Route::get('/students', [FreeStudentshipController::class, 'getStudents'])->name('free-studentships.students');
        Route::post('/bulk', [FreeStudentshipController::class, 'storeBulk'])->name('free-studentships.storeBulk');
        Route::delete('/{freeStudentship}', [FreeStudentshipController::class, 'destroy'])->name('free-studentships.destroy');
    });

    // ------------------- Procurement & Budget -------------------
    Route::middleware('permission:view_budget')->prefix('procurement')->group(function () {
        Route::get('/orders', [ProcurementController::class, 'orders'])->name('procurement.orders');
        Route::get('/orders/create', [ProcurementController::class, 'createOrder'])->name('procurement.orders.create');
        Route::post('/orders/store', [ProcurementController::class, 'storeOrder'])->name('procurement.orders.store');
        Route::get('/vendors', [ProcurementController::class, 'vendors'])->name('procurement.vendors');
        Route::get('/vendors/create', [ProcurementController::class, 'createVendor'])->name('procurement.vendors.create');
        Route::post('/vendors/store', [ProcurementController::class, 'storeVendor'])->name('procurement.vendors.store');
        Route::get('/budget', [ProcurementController::class, 'budget'])->name('procurement.budget');
        Route::get('/allocation', [ProcurementController::class, 'allocation'])->name('procurement.allocation');
    });

    // ------------------- Exams & Results -------------------
    Route::middleware('permission:manage_exams')->prefix('exams')->name('exams.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExamController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\ExamController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\ExamController::class, 'store'])->name('store');
        Route::get('/{exam}', [\App\Http\Controllers\ExamController::class, 'show'])->name('show');
        Route::get('/{exam}/edit', [\App\Http\Controllers\ExamController::class, 'edit'])->name('edit');
        Route::put('/{exam}', [\App\Http\Controllers\ExamController::class, 'update'])->name('update');
        Route::delete('/{exam}', [\App\Http\Controllers\ExamController::class, 'destroy'])->name('destroy');
        Route::post('/{exam}/restore', [\App\Http\Controllers\ExamController::class, 'restore'])->name('restore');
        Route::get('/{exam}/marks-entry', [\App\Http\Controllers\ExamController::class, 'marksEntry'])->name('marks-entry');
        Route::post('/{exam}/marks-entry', [\App\Http\Controllers\ExamController::class, 'saveMarks'])->name('save-marks');
        Route::post('/{exam}/marks-entry/student-wise', [\App\Http\Controllers\ExamController::class, 'saveStudentWiseMarks'])->name('save-student-wise-marks');
        Route::get('/{exam}/marks-entry/csv/export', [\App\Http\Controllers\ExamController::class, 'exportMarksCsv'])->name('marks-entry.csv-export');
        Route::post('/{exam}/marks-entry/csv/import', [\App\Http\Controllers\ExamController::class, 'importMarksCsv'])->name('marks-entry.csv-import');
        Route::get('/{exam}/preview', [\App\Http\Controllers\ExamController::class, 'preview'])->name('preview');
        Route::get('/{exam}/preview/pdf', [\App\Http\Controllers\ExamController::class, 'previewPdf'])->name('preview-pdf');
        Route::get('/{exam}/terminal-result', [\App\Http\Controllers\ExamController::class, 'terminalResult'])->name('terminal-result');
        Route::get('/{exam}/terminal-result/pdf', [\App\Http\Controllers\ExamController::class, 'terminalResultPdf'])->name('terminal-result-pdf');
    });

    Route::middleware('permission:manage_exams')->group(function () {
        Route::get('/marks', [MarkController::class, 'index'])->name('marks.index');
        Route::post('/marks/store', [MarkController::class, 'store'])->name('marks.store');
        Route::get('/onlineexams', [OnlineExamController::class, 'index'])->name('onlineexams.index');
    });

    Route::middleware('permission:manage_student_subjects')->prefix('student-subjects')->name('student-subjects.')->group(function () {
        Route::get('/', [\App\Http\Controllers\StudentSubjectController::class, 'index'])->name('index');
        Route::get('/ajax/exams-by-session', [\App\Http\Controllers\StudentSubjectController::class, 'getExamsBySession'])->name('ajax.exams-by-session');
        Route::get('/{student}/assign', [\App\Http\Controllers\StudentSubjectController::class, 'assign'])->name('assign');
        Route::post('/{student}/save', [\App\Http\Controllers\StudentSubjectController::class, 'saveAssignment'])->name('save');
        Route::post('/bulk-assign', [\App\Http\Controllers\StudentSubjectController::class, 'bulkAssign'])->name('bulk-assign');
    });

Route::middleware('permission:view_results')->prefix('result/progress-report')->name('result.progress-report.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProgressReportController::class, 'index'])->name('index');
    Route::get('/results', [\App\Http\Controllers\ProgressReportController::class, 'show'])->name('show');
    Route::get('/pdf', [\App\Http\Controllers\ProgressReportController::class, 'pdf'])->name('pdf');
    Route::post('/send-email', [\App\Http\Controllers\ProgressReportController::class, 'sendEmail'])->name('email');
    Route::get('/template-settings', [\App\Http\Controllers\ProgressReportTemplateSettingController::class, 'edit'])->name('template-settings.edit');
    Route::post('/template-settings', [\App\Http\Controllers\ProgressReportTemplateSettingController::class, 'update'])->name('template-settings.update');
});

    Route::middleware('permission:view_card_yearly_final_report')->prefix('result/yearly-final-report')->name('result.yearly-final-report.')->group(function () {
        Route::get('/', [\App\Http\Controllers\YearlyFinalReportController::class, 'index'])->name('index');
        Route::get('/results', [\App\Http\Controllers\YearlyFinalReportController::class, 'show'])->name('show');
        Route::get('/preview', [\App\Http\Controllers\YearlyFinalReportController::class, 'preview'])->name('preview');
        Route::get('/pdf', [\App\Http\Controllers\YearlyFinalReportController::class, 'pdf'])->name('pdf');
        Route::post('/send-email', [\App\Http\Controllers\YearlyFinalReportController::class, 'sendEmail'])->name('email');
        Route::get('/template-settings', [\App\Http\Controllers\YearlyFinalReportTemplateSettingController::class, 'edit'])->name('template-settings.edit');
        Route::post('/template-settings', [\App\Http\Controllers\YearlyFinalReportTemplateSettingController::class, 'update'])->name('template-settings.update');
    });

    Route::middleware('permission:view_results')->prefix('result/tutorial-report')->name('result.tutorial-report.')->group(function () {
        Route::get('/', [\App\Http\Controllers\TutorialReportController::class, 'index'])->name('index');
        Route::get('/results', [\App\Http\Controllers\TutorialReportController::class, 'show'])->name('show');
        Route::get('/pdf', [\App\Http\Controllers\TutorialReportController::class, 'pdf'])->name('pdf');
        Route::post('/send-email', [\App\Http\Controllers\TutorialReportController::class, 'sendEmail'])->name('email');
        Route::get('/settings', [\App\Http\Controllers\TutorialReportSettingController::class, 'edit'])->name('settings.edit');
        Route::post('/settings', [\App\Http\Controllers\TutorialReportSettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('permission:view_results')->prefix('results')->group(function () {
        Route::get('/', [ResultController::class, 'index'])->name('results.index');
        Route::get('/create', [ResultController::class, 'create'])->name('results.create');
        Route::post('/store', [ResultController::class, 'store'])->name('results.store');
        Route::get('/{id}/edit', [ResultController::class, 'edit'])->name('results.edit');
        Route::post('/{id}/update', [ResultController::class, 'update'])->name('results.update');
        Route::delete('/{id}', [ResultController::class, 'destroy'])->name('results.destroy');
        Route::get('/reports', [ResultController::class, 'reports'])->name('results.reports');
        Route::get('/admit-seat-cards', [\App\Http\Controllers\AdmitSeatCardController::class, 'index'])->name('results.admit-seat-cards.index');
        Route::get('/admit-seat-cards/settings', [\App\Http\Controllers\AdmitSeatCardController::class, 'settings'])->name('results.admit-seat-cards.settings.edit');
        Route::get('/admit-seat-cards/exams', [\App\Http\Controllers\AdmitSeatCardController::class, 'examsByType'])->name('results.admit-seat-cards.exams');
        Route::post('/admit-seat-cards/settings', [\App\Http\Controllers\AdmitSeatCardController::class, 'saveSettings'])->name('results.admit-seat-cards.settings');
        Route::get('/admit-seat-cards/pdf', [\App\Http\Controllers\AdmitSeatCardController::class, 'pdf'])->name('results.admit-seat-cards.pdf');
    });

    // ------------------- Analytics -------------------
    Route::middleware('permission:view_academics')->prefix('analytics')->group(function () {
        Route::get('/dashboard', [AnalyticsController::class, 'dashboard'])->name('analytics.dashboard');
        Route::get('/performance', [AnalyticsController::class, 'performance'])->name('analytics.performance');
        Route::get('/trends', [AnalyticsController::class, 'trends'])->name('analytics.trends');
        Route::get('/predictive', [AnalyticsController::class, 'predictive'])->name('analytics.predictive');
        Route::get('/reports', [AnalyticsController::class, 'reports'])->name('analytics.reports');
    });

    // ------------------- Library -------------------
    Route::middleware('permission:view_academics')->get('/library', [LibraryController::class, 'index'])->name('library.index');

    // ------------------- Transport -------------------
    Route::middleware('permission:manage_transports')->prefix('transports')->group(function () {
        Route::get('/', [TransportController::class, 'index'])->name('transports.index');
        Route::get('/create', [TransportController::class, 'create'])->name('transports.create');
        Route::get('/edit/{id}', [TransportController::class, 'edit'])->name('transports.edit');
        Route::put('/{transport}', [TransportController::class, 'update'])->name('transports.update');
        Route::post('/toggle-status/{transport}', [TransportController::class, 'toggleStatus'])->name('transports.toggle-status');
        Route::get('/students', [TransportController::class, 'getStudents'])->name('transports.get-students');
        Route::post('/bulk', [TransportController::class, 'storeBulk'])->name('transports.store-bulk');
        Route::delete('/{transport}', [TransportController::class, 'destroy'])->name('transports.destroy');
    });

    Route::middleware('permission:manage_transports')->get('/transport', [TransportController::class, 'index'])->name('transport.index');

    // ------------------- Dormitory -------------------
    Route::middleware('permission:view_students')->get('/dormitory', [DormitoryController::class, 'index'])->name('dormitory.index');

    // ------------------- Shareholders -------------------
    Route::middleware('permission:manage_shareholders')->group(function () {
        Route::get('/shareholders/contribution', [ShareholderContributionController::class, 'index'])->name('shareholders.contribution');
        Route::get('/shareholders/contribution/pdf', [ShareholderContributionController::class, 'pdf'])->name('shareholders.contribution.pdf');
        Route::resource('shareholders', \App\Http\Controllers\ShareholderController::class);
        Route::resource('shareholder-transactions', \App\Http\Controllers\ShareholderTransactionController::class);
        Route::get('/shareholder-transactions/{shareholderTransaction}/voucher', [\App\Http\Controllers\ShareholderTransactionController::class, 'voucher'])->name('shareholder-transactions.voucher');
    });

    // ------------------- Financials -------------------
    Route::middleware('permission:view_financials')->group(function () {
        Route::resource('professions', \App\Http\Controllers\ProfessionController::class)->except(['create', 'edit', 'show']);
        Route::get('/ledger', [\App\Http\Controllers\LedgerController::class, 'index'])->name('ledger.index');
    });

    Route::middleware('permission:manage_shareholder_transactions')->group(function () {
        Route::get('/transactions', [\App\Http\Controllers\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/pdf', [\App\Http\Controllers\TransactionController::class, 'pdf'])->name('transactions.pdf');
        Route::get('/transactions/create', [\App\Http\Controllers\ShareholderTransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [\App\Http\Controllers\ShareholderTransactionController::class, 'store'])->name('transactions.store');
        Route::get('/transactions/{shareholderTransaction}/edit', [\App\Http\Controllers\ShareholderTransactionController::class, 'edit'])->name('transactions.edit');
        Route::put('/transactions/{shareholderTransaction}', [\App\Http\Controllers\ShareholderTransactionController::class, 'update'])->name('transactions.update');
        Route::delete('/transactions/{shareholderTransaction}', [\App\Http\Controllers\ShareholderTransactionController::class, 'destroy'])->name('transactions.destroy');
    });

    // ------------------- Accounts Module -------------------
    Route::middleware('permission:manage_account_groups')->resource('account-groups', \App\Http\Controllers\AccountGroupController::class)->except(['create','edit','show']);
    Route::middleware('permission:manage_accounts_list')->resource('accounts-list', \App\Http\Controllers\AccountsController::class)->except(['show']);

    // ------------------- Accounting Reports -------------------
    Route::middleware('permission:view_reports')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/trial-balance', [\App\Http\Controllers\ReportsController::class, 'trialBalance'])->name('trial-balance');
        Route::get('/balance-sheet', [\App\Http\Controllers\ReportsController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('/cash-book', [\App\Http\Controllers\ReportsController::class, 'cashBook'])->name('cash-book');
        Route::get('/day-book', [\App\Http\Controllers\ReportsController::class, 'dayBook'])->name('day-book');
        Route::get('/income-expenditure', [\App\Http\Controllers\ReportsController::class, 'incomeExpenditure'])->name('income-expenditure');
        Route::get('/cash-summary', [\App\Http\Controllers\ReportsController::class, 'cashSummary'])->name('cash-summary');
        Route::get('/receipt-payment', [\App\Http\Controllers\ReportsController::class, 'receiptPayment'])->name('receipt-payment');
        Route::get('/cash-flow', [\App\Http\Controllers\ReportsController::class, 'cashFlow'])->name('cash-flow');
        Route::get('/supplier-dues', [\App\Http\Controllers\ReportsController::class, 'supplierDues'])->name('supplier-dues');
        Route::get('/chart-of-accounts', [\App\Http\Controllers\ReportsController::class, 'chartOfAccounts'])->name('chart-of-accounts');
        Route::get('/headwise-transactions', [\App\Http\Controllers\ReportsController::class, 'headwiseTransactions'])->name('headwise-transactions');
        Route::get('/trial-balance/pdf', [\App\Http\Controllers\ReportsController::class, 'trialBalancePdf'])->name('trial-balance.pdf');
        Route::get('/balance-sheet/pdf', [\App\Http\Controllers\ReportsController::class, 'balanceSheetPdf'])->name('balance-sheet.pdf');
        Route::get('/cash-book/pdf', [\App\Http\Controllers\ReportsController::class, 'cashBookPdf'])->name('cash-book.pdf');
        Route::get('/day-book/pdf', [\App\Http\Controllers\ReportsController::class, 'dayBookPdf'])->name('day-book.pdf');
        Route::get('/income-expenditure/pdf', [\App\Http\Controllers\ReportsController::class, 'incomeExpenditurePdf'])->name('income-expenditure.pdf');
        Route::get('/cash-summary/pdf', [\App\Http\Controllers\ReportsController::class, 'cashSummaryPdf'])->name('cash-summary.pdf');
        Route::get('/receipt-payment/pdf', [\App\Http\Controllers\ReportsController::class, 'receiptPaymentPdf'])->name('receipt-payment.pdf');
        Route::get('/cash-flow/pdf', [\App\Http\Controllers\ReportsController::class, 'cashFlowPdf'])->name('cash-flow.pdf');
        Route::get('/supplier-dues/pdf', [\App\Http\Controllers\ReportsController::class, 'supplierDuesPdf'])->name('supplier-dues.pdf');
        Route::get('/chart-of-accounts/pdf', [\App\Http\Controllers\ReportsController::class, 'chartOfAccountsPdf'])->name('chart-of-accounts.pdf');
        Route::get('/headwise-transactions/pdf', [\App\Http\Controllers\ReportsController::class, 'headwiseTransactionsPdf'])->name('headwise-transactions.pdf');
        Route::get('/details-trial-balance', [\App\Http\Controllers\ReportsController::class, 'detailedTrialBalance'])->name('details-trial-balance');
        Route::get('/details-trial-balance/pdf', [\App\Http\Controllers\ReportsController::class, 'detailedTrialBalancePdf'])->name('details-trial-balance.pdf');
    });

    // ------------------- Asset Tracking -------------------
    Route::middleware('permission:manage_asset_issues')->group(function () {
        Route::resource('asset-issues', \App\Http\Controllers\AssetIssueController::class)->except(['show','edit','update']);
        Route::patch('/asset-issues/{assetIssue}/return', [\App\Http\Controllers\AssetIssueController::class, 'returnAsset'])->name('asset-issues.return');
        Route::get('/asset-stock', [\App\Http\Controllers\AssetIssueController::class, 'stock'])->name('asset-issues.stock');
    });

    // ------------------- Budget Control -------------------
    Route::middleware('permission:manage_budget_allocations')->group(function () {
        Route::resource('budget-allocations', \App\Http\Controllers\BudgetAllocationController::class)->except(['create','edit','show']);
        Route::get('/budget-allocations/report', [\App\Http\Controllers\BudgetAllocationController::class, 'report'])->name('budget-allocations.report');
        Route::get('/budget-allocations/report/pdf', [\App\Http\Controllers\BudgetAllocationController::class, 'reportPdf'])->name('budget-allocations.report.pdf');
    });

    // ------------------- HR & Payroll -------------------
    Route::middleware('permission:view_hr')->prefix('hr')->name('hr.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\HR\DashboardController::class, 'index'])->name('dashboard');

        Route::middleware('permission:manage_designations')->group(function () {
            Route::resource('designations', \App\Http\Controllers\HR\DesignationController::class);
            Route::patch('designations/{designation}/toggle-status', [\App\Http\Controllers\HR\DesignationController::class, 'toggleStatus'])->name('designations.toggle-status');
        });

        Route::middleware('permission:manage_departments')->resource('departments', \App\Http\Controllers\HR\DepartmentController::class)->except(['show']);

        Route::middleware('permission:manage_employees')->group(function () {
            Route::resource('employees', \App\Http\Controllers\HR\EmployeeController::class);
            Route::get('employees/{id}/payment', [\App\Http\Controllers\HR\PaymentInformationController::class, 'createOrEdit'])->name('employees.payment.edit');
            Route::post('employees/{id}/payment', [\App\Http\Controllers\HR\PaymentInformationController::class, 'store'])->name('employees.payment.store');
            Route::get('employees/{id}/documents', [\App\Http\Controllers\HR\EmployeeDocumentController::class, 'index'])->name('employees.documents');
            Route::post('employees/{id}/documents', [\App\Http\Controllers\HR\EmployeeDocumentController::class, 'store'])->name('employees.documents.store');
            Route::delete('documents/{document}', [\App\Http\Controllers\HR\EmployeeDocumentController::class, 'destroy'])->name('documents.destroy');
        });

        Route::middleware('permission:manage_salary_structures')->group(function () {
            Route::resource('salary-structures', \App\Http\Controllers\HR\SalaryStructureController::class)->except(['show']);
            Route::get('salary/load-defaults/{designation}', [\App\Http\Controllers\HR\SalaryStructureController::class, 'loadDefaults'])->name('salary.load-defaults');
            Route::get('salary/defaults', [\App\Http\Controllers\HR\DesignationSalaryDefaultController::class, 'index'])->name('salary.defaults.index');
            Route::post('salary/defaults', [\App\Http\Controllers\HR\DesignationSalaryDefaultController::class, 'store'])->name('salary.defaults.store');
            Route::get('salary/defaults/{id}', [\App\Http\Controllers\HR\DesignationSalaryDefaultController::class, 'show'])->name('salary.defaults.show');
        });

        Route::middleware('permission:manage_payroll')->group(function () {
            Route::get('payroll', [\App\Http\Controllers\HR\PayrollController::class, 'index'])->name('payroll.index');
            Route::post('payroll/preview', [\App\Http\Controllers\HR\PayrollController::class, 'preview'])->name('payroll.preview');
            Route::post('payroll/generate', [\App\Http\Controllers\HR\PayrollController::class, 'generate'])->name('payroll.generate');
            Route::get('payroll/{id}/slip', [\App\Http\Controllers\HR\PayrollController::class, 'slip'])->name('payroll.slip');
            Route::get('payroll/{month}/{year}', [\App\Http\Controllers\HR\PayrollController::class, 'show'])->whereNumber('month')->whereNumber('year')->name('payroll.show');
            Route::patch('payroll/{id}/paid', [\App\Http\Controllers\HR\PayrollController::class, 'markPaid'])->name('payroll.paid');
            Route::post('payroll/lock', [\App\Http\Controllers\HR\PayrollController::class, 'lock'])->name('payroll.lock');
        });

        Route::middleware('permission:manage_leave_requests')->group(function () {
            Route::get('leave', [\App\Http\Controllers\HR\LeaveController::class, 'index'])->name('leave.index');
            Route::get('leave/create', [\App\Http\Controllers\HR\LeaveController::class, 'create'])->name('leave.create');
            Route::post('leave', [\App\Http\Controllers\HR\LeaveController::class, 'store'])->name('leave.store');
            Route::patch('leave/{id}/approve', [\App\Http\Controllers\HR\LeaveController::class, 'approve'])->name('leave.approve');
            Route::patch('leave/{id}/reject', [\App\Http\Controllers\HR\LeaveController::class, 'reject'])->name('leave.reject');
            Route::get('leave/balances', [\App\Http\Controllers\HR\LeaveController::class, 'balances'])->name('leave.balances');
            Route::post('leave/balances/set', [\App\Http\Controllers\HR\LeaveController::class, 'setBalance'])->name('leave.balances.set');
        });

        Route::get('reports/salary-sheet', [\App\Http\Controllers\HR\ReportController::class, 'salarySheet'])->name('reports.salary-sheet');
        Route::get('reports/payroll-summary', [\App\Http\Controllers\HR\ReportController::class, 'payrollSummary'])->name('reports.payroll-summary');
        Route::get('reports/leave', [\App\Http\Controllers\HR\ReportController::class, 'leaveReport'])->name('reports.leave');
        Route::get('reports/hierarchy', [\App\Http\Controllers\HR\ReportController::class, 'hierarchyReport'])->name('reports.hierarchy');
    });

    // ------------------- Institute Settings -------------------
    Route::middleware('permission:manage_school_settings')->group(function () {
        Route::get('/school-settings', [\App\Http\Controllers\SchoolSettingController::class, 'index'])->name('school-settings.index');
        Route::put('/school-settings', [\App\Http\Controllers\SchoolSettingController::class, 'update'])->name('school-settings.update');
        Route::get('/ai-settings', [\App\Http\Controllers\AiModelSettingController::class, 'edit'])->name('ai-settings.edit');
        Route::put('/ai-settings', [\App\Http\Controllers\AiModelSettingController::class, 'update'])->name('ai-settings.update');
    });

    Route::middleware('permission:manage_id_card_templates')->resource('id-card-templates', \App\Http\Controllers\IdCardTemplateController::class)->except(['show']);
    Route::middleware('permission:manage_buildings')->resource('buildings', BuildingController::class)->except(['show']);
    Route::middleware('permission:manage_buildings')->resource('rooms', RoomController::class)->except(['show']);

    // ------------------- Accounting Entries -------------------
    Route::middleware('permission:manage_journal_entries')->group(function () {
        Route::get('journal-entries', [\App\Http\Controllers\JournalEntryController::class, 'index'])->name('journal-entries.index');
        Route::get('journal-entries/{journalEntry}', [\App\Http\Controllers\JournalEntryController::class, 'show'])->name('journal-entries.show');
        Route::delete('journal-entries/{journalEntry}', [\App\Http\Controllers\JournalEntryController::class, 'destroy'])->name('journal-entries.destroy');
    });

    // ------------------- Accounting Periods -------------------
    Route::middleware('permission:manage_accounting_periods')->group(function () {
        Route::resource('accounting-periods', \App\Http\Controllers\AccountingPeriodController::class)->except(['create','edit','show']);
        Route::post('/accounting-periods/{accountingPeriod}/close', [\App\Http\Controllers\AccountingPeriodController::class, 'close'])->name('accounting-periods.close');
    });

    // ------------------- Asset Management -------------------
    Route::middleware('permission:manage_asset_categories')->prefix('asset-categories')->group(function () {
        Route::get('/', [AssetCategoryController::class, 'index'])->name('asset-categories.index');
        Route::post('/', [AssetCategoryController::class, 'store'])->name('asset-categories.store');
        Route::put('/{assetCategory}', [AssetCategoryController::class, 'update'])->name('asset-categories.update');
        Route::delete('/{assetCategory}', [AssetCategoryController::class, 'destroy'])->name('asset-categories.destroy');
    });

    Route::middleware('permission:manage_assets')->prefix('manage-assets')->group(function () {
        Route::get('/', [AssetController::class, 'index'])->name('assets.index');
        Route::get('/create', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/', [AssetController::class, 'store'])->name('assets.store');
        Route::get('/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
        Route::put('/{asset}', [AssetController::class, 'update'])->name('assets.update');
        Route::delete('/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
    });

    Route::middleware('permission:manage_asset_purchases')->prefix('asset-purchases')->group(function () {
        Route::get('/accounts/load', [AssetPurchaseController::class, 'getAccounts'])->name('asset-purchases.accounts');
        Route::get('/', [AssetPurchaseController::class, 'index'])->name('asset-purchases.index');
        Route::get('/create', [AssetPurchaseController::class, 'create'])->name('asset-purchases.create');
        Route::post('/', [AssetPurchaseController::class, 'store'])->name('asset-purchases.store');
        Route::get('/{assetPurchase}', [AssetPurchaseController::class, 'show'])->name('asset-purchases.show');
        Route::get('/{assetPurchase}/voucher', [AssetPurchaseController::class, 'voucher'])->name('asset-purchases.voucher');
    });

    Route::middleware('permission:view_assets')->prefix('facilities')->group(function () {
        Route::get('/booking', [AssetController::class, 'facilityBooking'])->name('facilities.booking');
        Route::get('/booking/create', [AssetController::class, 'createBooking'])->name('facilities.booking.create');
        Route::post('/booking/store', [AssetController::class, 'storeBooking'])->name('facilities.booking.store');
    });

    // ------------------- Facility Bookings -------------------
    Route::middleware('permission:view_assets')->group(function () {
        Route::get('/facility-bookings/hub', [\App\Http\Controllers\FacilityBookingController::class, 'hub'])->name('facilities.bookings.hub');
        Route::resource('facility-bookings', \App\Http\Controllers\FacilityBookingController::class)->names([
            'index'   => 'facilities.bookings.index',
            'create'  => 'facilities.bookings.create',
            'store'   => 'facilities.bookings.store',
            'show'    => 'facilities.bookings.show',
            'edit'    => 'facilities.bookings.edit',
            'update'  => 'facilities.bookings.update',
            'destroy' => 'facilities.bookings.destroy',
        ]);
    });

    // ------------------- Inventory -------------------
    Route::middleware('permission:view_inventory')->group(function () {
        Route::prefix('inventory')->group(function () {
            Route::middleware('permission:manage_inventory_categories')->group(function () {
                Route::get('/categories', [InventoryCategoryController::class, 'index'])->name('inventory.categories.index');
                Route::get('/categories/create', [InventoryCategoryController::class, 'create'])->name('inventory.categories.create');
                Route::post('/categories', [InventoryCategoryController::class, 'store'])->name('inventory.categories.store');
                Route::get('/categories/{id}/edit', [InventoryCategoryController::class, 'edit'])->name('inventory.categories.edit');
                Route::put('/categories/{id}', [InventoryCategoryController::class, 'update'])->name('inventory.categories.update');
                Route::delete('/categories/{id}', [InventoryCategoryController::class, 'destroy'])->name('inventory.categories.destroy');
            });

            Route::middleware('permission:manage_inventory_products')->group(function () {
                Route::get('/products', [InventoryItemController::class, 'index'])->name('inventory.products.index');
                Route::get('/products/create', [InventoryItemController::class, 'create'])->name('inventory.products.create');
                Route::post('/products', [InventoryItemController::class, 'store'])->name('inventory.products.store');
                Route::get('/products/{id}/edit', [InventoryItemController::class, 'edit'])->name('inventory.products.edit');
                Route::put('/products/{id}', [InventoryItemController::class, 'update'])->name('inventory.products.update');
                Route::delete('/products/{id}', [InventoryItemController::class, 'destroy'])->name('inventory.products.destroy');
            });

            Route::middleware('permission:manage_inventory_suppliers')->group(function () {
                Route::get('/suppliers', [SupplierController::class, 'index'])->name('inventory.suppliers.index');
                Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('inventory.suppliers.create');
                Route::post('/suppliers', [SupplierController::class, 'store'])->name('inventory.suppliers.store');
                Route::get('/suppliers/{id}/edit', [SupplierController::class, 'edit'])->name('inventory.suppliers.edit');
                Route::put('/suppliers/{id}', [SupplierController::class, 'update'])->name('inventory.suppliers.update');
                Route::delete('/suppliers/{id}', [SupplierController::class, 'destroy'])->name('inventory.suppliers.destroy');
            });

            Route::middleware('permission:manage_inventory_purchases')->group(function () {
                Route::get('/purchases', [PurchaseOrderController::class, 'index'])->name('inventory.purchases.index');
                Route::get('/purchases/create', [PurchaseOrderController::class, 'create'])->name('inventory.purchases.create');
                Route::post('/purchases', [PurchaseOrderController::class, 'store'])->name('inventory.purchases.store');
                Route::get('/purchases/{id}', [PurchaseOrderController::class, 'show'])->name('inventory.purchases.show');
                Route::post('/purchases/{id}/payments', [PurchaseOrderController::class, 'storePayment'])->name('inventory.purchases.payments.store');
                Route::get('/purchases/{id}/voucher', [PurchaseOrderController::class, 'voucher'])->name('inventory.purchases.voucher');
            });

            Route::middleware('permission:manage_inventory_products')->group(function () {
                Route::get('/opening-stock', [OpeningStockController::class, 'create'])->name('inventory.opening-stock.create');
                Route::post('/opening-stock', [OpeningStockController::class, 'store'])->name('inventory.opening-stock.store');
            });

            Route::middleware('permission:view_inventory_reports')->group(function () {
                Route::get('/reports/stock', [StockController::class, 'stockReport'])->name('inventory.reports.stock');
                Route::get('/reports/low-stock', [StockController::class, 'lowStock'])->name('inventory.reports.lowStock');
            });
        });
    });

    // ------------------- ID Cards & Certificates -------------------
    Route::middleware('permission:manage_id_card_templates')->prefix('idcards')->group(function () {
        Route::get('/', [IdCardController::class, 'index'])->name('idcards.index');
        Route::get('/create', [IdCardController::class, 'create'])->name('idcards.create');
        Route::post('/store', [IdCardController::class, 'store'])->name('idcards.store');
        Route::get('/{id}/edit', [IdCardController::class, 'edit'])->name('idcards.edit');
        Route::post('/{id}/update', [IdCardController::class, 'update'])->name('idcards.update');
        Route::delete('/{id}', [IdCardController::class, 'destroy'])->name('idcards.destroy');
    });

    Route::middleware('permission:view_students')->prefix('certificates')->group(function () {
        Route::get('/', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/create', [CertificateController::class, 'create'])->name('certificates.create');
        Route::post('/store', [CertificateController::class, 'store'])->name('certificates.store');
        Route::get('/{certificate}/edit', [CertificateController::class, 'edit'])->name('certificates.edit');
        Route::post('/{certificate}/update', [CertificateController::class, 'update'])->name('certificates.update');
        Route::delete('/{certificate}', [CertificateController::class, 'destroy'])->name('certificates.destroy');
        Route::post('/{certificate}/templates', [CertificateController::class, 'templateStore'])->name('certificates.templates.store');
        Route::post('/{certificate}/templates/{template}/update', [CertificateController::class, 'templateUpdate'])->name('certificates.templates.update');
        Route::delete('/{certificate}/templates/{template}', [CertificateController::class, 'templateDestroy'])->name('certificates.templates.destroy');
        Route::post('/{certificate}/templates/{template}/activate', [CertificateController::class, 'templateActivate'])->name('certificates.templates.activate');
    });

    // ------------------- Timetable Generator -------------------
    Route::middleware('permission:view_routines')->prefix('timetable')->group(function () {
        Route::get('/', [TimetableController::class, 'index'])->name('timetable.index');
        Route::get('/create', [TimetableController::class, 'create'])->name('timetable.create');
        Route::post('/store', [TimetableController::class, 'store'])->name('timetable.store');
        Route::get('/{id}/edit', [TimetableController::class, 'edit'])->name('timetable.edit');
        Route::post('/{id}/update', [TimetableController::class, 'update'])->name('timetable.update');
        Route::delete('/{id}', [TimetableController::class, 'destroy'])->name('timetable.destroy');
    });

    // ------------------- Teachers -------------------
    Route::middleware('permission:manage_employees')->prefix('teachers')->group(function () {
        Route::get('/', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/create', [TeacherController::class, 'create'])->name('teachers.create');
        Route::post('/store', [TeacherController::class, 'store'])->name('teachers.store');
        Route::get('/{id}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
        Route::post('/{id}/update', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('/{id}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
    });

    Route::middleware('permission:manage_employees')->prefix('hr')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff/store', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{id}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::post('/staff/{id}/update', [StaffController::class, 'update'])->name('staff.update');
        Route::delete('/staff/{id}', [StaffController::class, 'destroy'])->name('staff.destroy');
        Route::get('/attendance', [StaffController::class, 'attendance'])->name('attendance.staff');
        Route::post('/attendance/store', [StaffController::class, 'attendanceStore'])->name('attendance.staff.store');
    });

    // ------------------- Communications -------------------
    Route::middleware('permission:view_communications')->group(function () {
        Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
        Route::prefix('communications')->name('communications.')->group(function () {
            Route::get('/', [ChatController::class, 'index'])->name('index');
            Route::post('/conversations', [ChatController::class, 'storeConversation'])->name('conversations.store');
            Route::get('/conversations/{conversation}', [ChatController::class, 'show'])->name('conversations.show');
            Route::post('/conversations/{conversation}/messages', [ChatController::class, 'storeMessage'])->name('messages.store');
            Route::patch('/conversations/{conversation}/messages/{message}', [ChatController::class, 'updateMessage'])->name('messages.update');
            Route::delete('/conversations/{conversation}/messages/{message}', [ChatController::class, 'destroyMessage'])->name('messages.destroy');
            Route::post('/conversations/{conversation}/messages/{message}/reactions', [ChatController::class, 'toggleMessageReaction'])->name('messages.reactions.toggle');
            Route::post('/conversations/{conversation}/read', [ChatController::class, 'markConversationRead'])->name('conversations.read');
            Route::get('/conversations/{conversation}/messages/{message}/attachment', [ChatController::class, 'attachment'])->name('messages.attachment');
            Route::patch('/conversations/{conversation}', [ChatController::class, 'updateConversation'])->name('conversations.update');
            Route::post('/conversations/{conversation}/participants', [ChatController::class, 'addParticipants'])->name('participants.store');
            Route::delete('/conversations/{conversation}/participants/{user}', [ChatController::class, 'removeParticipant'])->name('participants.destroy');
        });
    });

    // ------------------- Communication -------------------
    Route::middleware('permission:view_students')->group(function () {
        Route::get('/notice', [NoticeController::class, 'index'])->name('notice.index');
        Route::get('/notice/create', [NoticeController::class, 'create'])->name('notice.create');
        Route::post('/notice', [NoticeController::class, 'store'])->name('notice.store');
        Route::get('/notice/{notice}/edit', [NoticeController::class, 'edit'])->name('notice.edit');
        Route::put('/notice/{notice}', [NoticeController::class, 'update'])->name('notice.update');
        Route::delete('/notice/{notice}', [NoticeController::class, 'destroy'])->name('notice.destroy');
        Route::get('/emailsms', [EmailSmsController::class, 'index'])->name('emailsms.index');

        Route::prefix('communication')->group(function () {
            Route::get('/notices', [NoticeController::class, 'index'])->name('communication.notices');
            Route::get('/messages', [MessageController::class, 'index'])->name('communication.messages');
            Route::get('/emailsms', [EmailSmsController::class, 'index'])->name('communication.emailsms');
            Route::get('/parents', [ParentController::class, 'index'])->name('communication.parent');
            Route::get('/alumni', [AlumniController::class, 'index'])->name('communication.alumni');
            Route::get('/notifications', [MobileController::class, 'notifications'])->name('communication.notifications');
            Route::get('/social-integration', [MobileController::class, 'socialIntegration'])->name('social.integration');
        });

        Route::get('/parents', [ParentController::class, 'index'])->name('parents.index');
        Route::get('/parents/create', [ParentController::class, 'create'])->name('parents.create');
        Route::post('/parents/store', [ParentController::class, 'store'])->name('parents.store');

        Route::get('/alumni', [AlumniController::class, 'index'])->name('alumni.index');
        Route::get('/alumni/create', [AlumniController::class, 'create'])->name('alumni.create');
        Route::post('/alumni/store', [AlumniController::class, 'store'])->name('alumni.store');
    });

    // ------------------- Mobile App Management -------------------
    Route::middleware('permission:view_institute_settings')->prefix('mobile')->group(function () {
        Route::get('/notifications', [MobileController::class, 'notifications'])->name('mobile.notifications');
        Route::post('/notifications/send', [MobileController::class, 'sendNotification'])->name('mobile.notifications.send');
        Route::get('/settings', [MobileController::class, 'settings'])->name('mobile.settings');
        Route::post('/settings/update', [MobileController::class, 'updateSettings'])->name('mobile.settings.update');
        Route::get('/offline', [MobileController::class, 'offlineManagement'])->name('mobile.offline');
    });

    // ------------------- Users & Roles -------------------
    Route::middleware('permission:view_users')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });

    Route::middleware('permission:create_users')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users/store', [UserController::class, 'store'])->name('users.store');
    });

    Route::middleware('permission:edit_users')->group(function () {
        Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::post('/users/{id}/update', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/bulk-role', [UserController::class, 'bulkRole'])->name('users.bulk-role');
        Route::post('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{id}/make-super-admin', [UserController::class, 'makeSuperAdmin'])->name('users.make-super-admin');
        Route::post('/users/{id}/revoke-super-admin', [UserController::class, 'revokeSuperAdmin'])->name('users.revoke-super-admin');
    });

    Route::middleware('permission:delete_users')->delete('/users/{id}/delete', [UserController::class, 'destroy'])->name('users.delete');

    Route::middleware('permission:view_roles')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    });

    Route::middleware('permission:create_roles')->group(function () {
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles/store', [RoleController::class, 'store'])->name('roles.store');
    });

    Route::middleware('permission:edit_roles')->group(function () {
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::post('/roles/{role}/update', [RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('permission:delete_roles')->delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::middleware('permission:view_permissions')->group(function () {
        Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::get('/permission-categories', [PermissionCategoryController::class, 'index'])->name('permission-categories.index');
    });

    Route::middleware('permission:edit_permissions')->group(function () {
        Route::get('/permissions/create', [PermissionController::class, 'create'])->name('permissions.create');
        Route::post('/permissions/store', [PermissionController::class, 'store'])->name('permissions.store');
        Route::get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
        Route::post('/permissions/{permission}/update', [PermissionController::class, 'update'])->name('permissions.update');
        Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
        Route::get('/permission-categories/create', [PermissionCategoryController::class, 'create'])->name('permission-categories.create');
        Route::post('/permission-categories/store', [PermissionCategoryController::class, 'store'])->name('permission-categories.store');
        Route::get('/permission-categories/{permissionCategory}/edit', [PermissionCategoryController::class, 'edit'])->name('permission-categories.edit');
        Route::post('/permission-categories/{permissionCategory}/update', [PermissionCategoryController::class, 'update'])->name('permission-categories.update');
        Route::delete('/permission-categories/{permissionCategory}', [PermissionCategoryController::class, 'destroy'])->name('permission-categories.destroy');
    });

    // ------------------- Settings -------------------
    Route::middleware('permission:view_institute_settings')->get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::middleware('permission:view_institute_settings')->group(function () {
        Route::get('/settings/general', [SettingController::class, 'general'])->name('general.settings');
        Route::get('/settings/email', [SettingController::class, 'email'])->name('email.settings');
        Route::get('/settings/payment', [SettingController::class, 'payment'])->name('payment.settings');
        Route::get('/settings/backup', [SettingController::class, 'backup'])->name('backup.index');
    });

    Route::middleware('permission:manage_school_settings')->group(function () {
        Route::post('/settings/general/update', [SettingController::class, 'updateGeneral'])->name('general.settings.update');
        Route::post('/settings/email/update', [SettingController::class, 'updateEmail'])->name('email.settings.update');
        Route::post('/settings/payment/update', [SettingController::class, 'updatePayment'])->name('payment.settings.update');
        Route::post('/settings/backup/create', [SettingController::class, 'createBackup'])->name('backup.create');
        Route::get('/settings/backup/download/{file}', [SettingController::class, 'downloadBackup'])->name('backup.download');
    });

    // ------------------- Location Settings -------------------
    Route::middleware('permission:manage_divisions')->prefix('division')->group(function () {
        Route::get('/list', [DivisionController::class, 'index'])->name('division.index');
        Route::get('/create', [DivisionController::class, 'create'])->name('division.create');
        Route::post('/store', [DivisionController::class, 'store'])->name('division.store');
        Route::get('/edit/{id}', [DivisionController::class, 'edit'])->name('division.edit');
        Route::post('/update/{id}', [DivisionController::class, 'update'])->name('division.update');
        Route::delete('/delete/{id}', [DivisionController::class, 'destroy'])->name('division.destroy');
    });

    Route::middleware('permission:manage_districts')->prefix('district')->group(function () {
        Route::get('/list', [DistrictController::class, 'index'])->name('district.index');
        Route::get('/create', [DistrictController::class, 'create'])->name('district.create');
        Route::post('/store', [DistrictController::class, 'store'])->name('district.store');
        Route::get('/edit/{id}', [DistrictController::class, 'edit'])->name('district.edit');
        Route::post('/update/{id}', [DistrictController::class, 'update'])->name('district.update');
        Route::delete('/delete/{id}', [DistrictController::class, 'destroy'])->name('district.destroy');
    });

    Route::middleware('permission:manage_police_stations')->prefix('police-station')->group(function () {
        Route::get('/list', [PoliceStationController::class, 'index'])->name('police-station.index');
        Route::get('/create', [PoliceStationController::class, 'create'])->name('police-station.create');
        Route::post('/store', [PoliceStationController::class, 'store'])->name('police-station.store');
        Route::get('/edit/{id}', [PoliceStationController::class, 'edit'])->name('police-station.edit');
        Route::post('/update/{id}', [PoliceStationController::class, 'update'])->name('police-station.update');
        Route::delete('/delete/{id}', [PoliceStationController::class, 'destroy'])->name('police-station.destroy');
    });

    Route::middleware('permission:manage_post_offices')->prefix('post-office')->group(function () {
        Route::get('/list', [PostOfficeController::class, 'index'])->name('post-office.index');
        Route::get('/create', [PostOfficeController::class, 'create'])->name('post-office.create');
        Route::post('/store', [PostOfficeController::class, 'store'])->name('post-office.store');
        Route::get('/edit/{id}', [PostOfficeController::class, 'edit'])->name('post-office.edit');
        Route::post('/update/{id}', [PostOfficeController::class, 'update'])->name('post-office.update');
        Route::delete('/delete/{id}', [PostOfficeController::class, 'destroy'])->name('post-office.destroy');
    });

    // ------------------- AJAX Calls (no permission needed) -------------------
    Route::get('load_districts', [CommonController::class,'load_districts'])->name('load_districts');
    Route::get('load_police_stations',[CommonController::class,'load_police_stations'])->name('load_police_stations');
    Route::get('load_post_offices',[CommonController::class,'load_post_offices'])->name('load_post_offices');
    Route::get('load_section_groups',[CommonController::class,'load_section_groups'])->name('load_section_groups');
    Route::get('load_groups',[CommonController::class,'load_groups'])->name('load_groups');
    Route::get('get_next_roll_cid',[CommonController::class,'getNextRollAndCid'])->name('get_next_roll_cid');

});

// ------------------- Public Website -------------------
Route::prefix('/website')->name('website.')->group(function () {
    Route::get('/home', [PublicWebsiteController::class, 'home'])->name('home');
    Route::redirect('/', '/dashboard');
    Route::get('/about', [PublicWebsiteController::class, 'about'])->name('about');
    Route::get('/teachers', [PublicWebsiteController::class, 'teachers'])->name('teachers');
    Route::get('/teachers/{employee}', [PublicWebsiteController::class, 'teacherProfile'])->name('teacher.show');
    Route::get('/staff', [PublicWebsiteController::class, 'staff'])->name('staff');
    Route::get('/staff/{employee}', [PublicWebsiteController::class, 'staffProfile'])->name('staff.show');
    Route::get('/notices', [PublicWebsiteController::class, 'notices'])->name('notices');
    Route::get('/notices/{notice}', [PublicWebsiteController::class, 'noticeShow'])->name('notice.show');
    Route::get('/events', [PublicWebsiteController::class, 'events'])->name('events');
    Route::get('/events/{event}', [PublicWebsiteController::class, 'eventShow'])->name('event.show');
    Route::get('/academic-calendar', [PublicWebsiteController::class, 'academicCalendar'])->name('academic-calendar');
    Route::get('/gallery', [PublicWebsiteController::class, 'gallery'])->name('gallery');
    Route::get('/holidays', [PublicWebsiteController::class, 'holidays'])->name('holidays');
    Route::get('/exam-schedule', [PublicWebsiteController::class, 'examSchedule'])->name('exam-schedule');
    Route::get('/contact', [PublicWebsiteController::class, 'contact'])->name('contact');
    Route::post('/contact', [PublicWebsiteController::class, 'submitContact'])->middleware('throttle:5,1')->name('contact.submit');
    Route::get('/page/{slug}', [PublicWebsiteController::class, 'page'])->where('slug', '[A-Za-z0-9\-]+')->name('page.show');

    // Result checking
    Route::get('/result', [PublicWebsiteController::class, 'resultCheck'])->name('result.check');
    Route::post('/result', [PublicWebsiteController::class, 'resultShow'])->name('result.show');
    Route::get('/result/final-report', [PublicWebsiteController::class, 'finalReport'])->name('result.final-report');
});
