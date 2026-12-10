<?php

use App\Http\Controllers\AcademicDirectoryController;
use App\Http\Controllers\AnalyticsDashboardController;
use App\Http\Controllers\ClearanceRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExtracurricularAchievementController;
use App\Http\Controllers\GroupSocialPassportController;
use App\Http\Controllers\HealthPassportController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PortfolioItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentGroupController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Controllers\StudentServiceRequestController;
use App\Http\Controllers\TestScoreReportController;
use App\Http\Controllers\UserManagementController;
use App\Http\Middleware\EnsureClearanceRequestsEnabled;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/instructions', function () {
    return Inertia::render('Instructions');
})->name('instructions.index');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/student-profile', [StudentProfileController::class, 'edit'])->name('student-profile.edit');
    Route::get('/student-profile/platonus/by-iin', [StudentProfileController::class, 'fetchPlatonusStudent'])->name('student-profile.platonus.fetch');
    Route::post('/student-profile', [StudentProfileController::class, 'update'])->name('student-profile.update');
    Route::post('/student-profile/submit', [StudentProfileController::class, 'submit'])->name('student-profile.submit');
    Route::post('/student-profile/achievements', [ExtracurricularAchievementController::class, 'store'])->name('student-profile.achievements.store');
    Route::delete('/student-profile/achievements/{achievement}', [ExtracurricularAchievementController::class, 'destroy'])->name('student-profile.achievements.destroy');
    Route::post('/student-profile/portfolio', [PortfolioItemController::class, 'store'])->name('student-profile.portfolio.store');
    Route::delete('/student-profile/portfolio/{portfolioItem}', [PortfolioItemController::class, 'destroy'])->name('student-profile.portfolio.destroy');

    Route::get('/student-profiles', [StudentProfileController::class, 'index'])->name('student-profiles.index');
    Route::get('/student-profiles/create', [StudentProfileController::class, 'createManaged'])->name('student-profiles.create');
    Route::post('/student-profiles', [StudentProfileController::class, 'storeManaged'])->name('student-profiles.store');
    Route::get('/student-profiles/{student}', [StudentProfileController::class, 'editManaged'])->name('student-profiles.show');
    Route::get('/student-profiles/{student}/edit', [StudentProfileController::class, 'editManaged'])->name('student-profiles.edit');
    Route::post('/student-profiles/{student}', [StudentProfileController::class, 'updateManaged'])->name('student-profiles.update');
    Route::post('/student-profiles/{student}/status', [StudentProfileController::class, 'updateStatus'])->name('student-profiles.status.update');
    Route::post('/student-profiles/{student}/password/reset', [StudentProfileController::class, 'resetPassword'])->name('student-profiles.password.reset');
    Route::post('/student-profiles/{student}/archive', [StudentProfileController::class, 'archive'])->name('student-profiles.archive');
    Route::post('/student-profiles/{student}/restore', [StudentProfileController::class, 'restore'])->name('student-profiles.restore');
    Route::post('/student-profiles/{student}/review-block', [StudentProfileController::class, 'updateReviewBlock'])->name('student-profiles.review-block.update');
    Route::post('/student-profiles/{student}/health-passport', [HealthPassportController::class, 'updateForStudent'])->name('student-profiles.health-passport.update');
    Route::post('/student-profiles/{student}/achievements', [ExtracurricularAchievementController::class, 'storeForStudent'])->name('student-profiles.achievements.store');
    Route::delete('/student-profiles/{student}/achievements/{achievement}', [ExtracurricularAchievementController::class, 'destroyForStudent'])->name('student-profiles.achievements.destroy');
    Route::post('/student-profiles/{student}/portfolio', [PortfolioItemController::class, 'storeForStudent'])->name('student-profiles.portfolio.store');
    Route::delete('/student-profiles/{student}/portfolio/{portfolioItem}', [PortfolioItemController::class, 'destroyForStudent'])->name('student-profiles.portfolio.destroy');

    Route::get('/health-passport', [HealthPassportController::class, 'index'])->name('health-passport.index');
    Route::post('/health-passport', [HealthPassportController::class, 'update'])->name('health-passport.update');

    Route::middleware(EnsureClearanceRequestsEnabled::class)->group(function () {
        Route::get('/clearance-requests', [ClearanceRequestController::class, 'index'])->name('clearance-requests.index');
        Route::post('/clearance-requests/lookup', [ClearanceRequestController::class, 'lookup'])->name('clearance-requests.lookup');
        Route::post('/clearance-requests', [ClearanceRequestController::class, 'store'])->name('clearance-requests.store');
        Route::post('/clearance-responses/{clearanceResponse}', [ClearanceRequestController::class, 'respond'])->name('clearance-responses.respond');
    });

    Route::get('/services', [StudentServiceRequestController::class, 'index'])->name('student-services.index');
    Route::get('/services/id-card', [StudentServiceRequestController::class, 'createIdCard'])->name('student-services.id-card.create');
    Route::post('/services/id-card', [StudentServiceRequestController::class, 'storeIdCard'])->name('student-services.id-card.store');
    Route::get('/services/face-id', [StudentServiceRequestController::class, 'createFaceId'])->name('student-services.face-id.create');
    Route::post('/services/face-id', [StudentServiceRequestController::class, 'storeFaceId'])->name('student-services.face-id.store');
    Route::get('/services/requests/{studentServiceRequest}', [StudentServiceRequestController::class, 'show'])->name('student-services.show');
    Route::post('/services/requests/{studentServiceRequest}/hikvision', [StudentServiceRequestController::class, 'sendToHikvision'])->name('student-services.hikvision.store');
    Route::post('/services/requests/{studentServiceRequest}/barcode', [StudentServiceRequestController::class, 'registerLibraryBarcode'])->name('student-services.library-barcode.store');
    Route::get('/services/requests/{studentServiceRequest}/print', [StudentServiceRequestController::class, 'printIdCard'])->name('student-services.id-card.print');
    Route::get('/services/requests/{studentServiceRequest}/photo', [StudentServiceRequestController::class, 'printPhoto'])->name('student-services.id-card.photo');
    Route::get('/services/requests/{studentServiceRequest}/files/{type}/preview', [StudentServiceRequestController::class, 'preview'])->whereIn('type', ['photo', 'receipt'])->name('student-services.preview');
    Route::get('/services/requests/{studentServiceRequest}/files/{type}', [StudentServiceRequestController::class, 'download'])->whereIn('type', ['photo', 'receipt'])->name('student-services.download');
    Route::post('/services/requests', [StudentServiceRequestController::class, 'store'])->name('student-services.store');
    Route::patch('/services/requests/{studentServiceRequest}', [StudentServiceRequestController::class, 'update'])->name('student-services.update');

    Route::get('/groups', [StudentGroupController::class, 'index'])->name('groups.index');
    Route::post('/groups', [StudentGroupController::class, 'store'])->name('groups.store');
    Route::patch('/groups/{studentGroup}', [StudentGroupController::class, 'update'])->name('groups.update');
    Route::patch('/groups/{studentGroup}/advisor', [StudentGroupController::class, 'assignAdvisor'])->name('groups.advisor.update');
    Route::delete('/groups/{studentGroup}', [StudentGroupController::class, 'destroy'])->name('groups.destroy');
    Route::get('/groups/{studentGroup}/social-passport', [GroupSocialPassportController::class, 'editGroup'])->name('groups.social-passport.edit');
    Route::post('/groups/{studentGroup}/social-passport', [GroupSocialPassportController::class, 'updateGroup'])->name('groups.social-passport.update');

    Route::get('/group-social-passport', [GroupSocialPassportController::class, 'edit'])->name('group-social-passport.edit');
    Route::post('/group-social-passport', [GroupSocialPassportController::class, 'update'])->name('group-social-passport.update');

    Route::get('/analytics-dashboard', [AnalyticsDashboardController::class, 'index'])->name('analytics-dashboard.index');
    Route::get('/reports/test-scores', [TestScoreReportController::class, 'index'])->name('reports.test-scores.index');
    Route::get('/reports/test-scores/export', [TestScoreReportController::class, 'export'])->name('reports.test-scores.export');
    Route::get('/reports/test-scores/export.xlsx', [TestScoreReportController::class, 'exportXlsx'])->name('reports.test-scores.xlsx');
    Route::get('/analytics-dashboard/reports/{type}/export', [AnalyticsDashboardController::class, 'export'])
        ->whereIn('type', ['student', 'group', 'course', 'faculty', 'academic-risks', 'social-risks', 'psychological-risks', 'medical-risks'])
        ->name('analytics-dashboard.reports.export');

    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/academic-directory', [AcademicDirectoryController::class, 'index'])->name('academic-directory.index');
    Route::patch('/academic-directory/faculties/{faculty}', [AcademicDirectoryController::class, 'updateFaculty'])->name('academic-directory.faculties.update');
    Route::post('/academic-directory/specialties', [AcademicDirectoryController::class, 'storeSpecialty'])->name('academic-directory.specialties.store');
    Route::patch('/academic-directory/specialties/{specialty}', [AcademicDirectoryController::class, 'updateSpecialty'])->name('academic-directory.specialties.update');
    Route::patch('/academic-directory/specialties/{specialty}/visibility', [AcademicDirectoryController::class, 'toggleSpecialty'])->name('academic-directory.specialties.visibility');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');
    Route::patch('/users/{user}/blocked', [UserManagementController::class, 'updateBlocked'])->name('users.blocked.update');
    Route::patch('/users/{user}/service-operator', [UserManagementController::class, 'updateServiceOperator'])->name('users.service-operator.update');
    Route::post('/users/{user}/impersonate', [UserManagementController::class, 'impersonate'])->name('users.impersonate');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::post('/impersonation/stop', [UserManagementController::class, 'stopImpersonating'])->name('impersonation.stop');
});

require __DIR__.'/auth.php';
