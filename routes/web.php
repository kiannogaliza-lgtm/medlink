<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NurseDashboardController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MedicineRequestController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\PatientVerificationController;
use App\Http\Controllers\HomeServiceController;
use App\Http\Controllers\SchedulingController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\HomeServiceTypeController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');
Route::get('/login/verify', [AuthController::class, 'showLoginOtp'])->name('login.otp');
Route::post('/login/verify', [AuthController::class, 'verifyLoginOtp'])
    ->middleware('throttle:10,1')
    ->name('login.otp.submit');
Route::post('/login/verify/resend', [AuthController::class, 'resendLoginOtp'])
    ->middleware('throttle:5,1')
    ->name('login.otp.resend');
Route::post('/login/verify/cancel', [AuthController::class, 'cancelLoginOtp'])
    ->name('login.otp.cancel');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/forgot-account/reset-password', [AuthController::class, 'requestPasswordReset'])
    ->middleware('throttle:5,1')
    ->name('forgot.reset-password');
Route::get('/forgot-account/verify', [AuthController::class, 'showPasswordOtp'])
    ->name('password.otp');
Route::post('/forgot-account/verify', [AuthController::class, 'verifyPasswordOtp'])
    ->middleware('throttle:10,1')
    ->name('password.otp.submit');
Route::post('/forgot-account/verify/resend', [AuthController::class, 'resendPasswordOtp'])
    ->middleware('throttle:5,1')
    ->name('password.otp.resend');
Route::get('/forgot-account/new-password', [AuthController::class, 'showNewPassword'])
    ->name('password.new');
Route::post('/forgot-account/new-password', [AuthController::class, 'updatePassword'])
    ->middleware('throttle:5,1')
    ->name('password.new.submit');
Route::post('/forgot-account/find', [AuthController::class, 'findAccount'])
    ->middleware('throttle:5,1')
    ->name('forgot.find');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,10');
Route::get('/register/verify', [AuthController::class, 'showRegisterOtp'])->name('register.verify');
Route::post('/register/verify', [AuthController::class, 'verifyRegisterOtp'])
    ->middleware('throttle:10,1')
    ->name('register.verify.submit');
Route::post('/register/verify/resend', [AuthController::class, 'resendRegisterOtp'])
    ->middleware('throttle:5,1')
    ->name('register.verify.resend');

// Pending approval page — accessible while logged in but not yet approved
Route::get('/pending-approval', function () {
    if (!auth()->check()) return redirect()->route('login');
    if (auth()->user()->status !== 'pending') return redirect()->route('dashboard');
    return view('auth.pending');
})->name('pending.approval')->middleware('auth');

Route::middleware(['auth', 'single.device'])->group(function () {
    
    // Dashboard route checks the user's role and serves the correct view
    Route::get('/dashboard', function () {
        $role = auth()->user()->role;
        
        if ($role === 'nurse') {
            return app(NurseDashboardController::class)->index();
        } elseif ($role === 'resident') {
            return app(\App\Http\Controllers\ResidentDashboardController::class)->index();
        } elseif ($role === 'bhw') {
            return app(\App\Http\Controllers\BhwDashboardController::class)->index();
        }
        
        // Fallback (shouldn't happen with valid roles, but good for safety)
        return view('dashboard');
    })->name('dashboard');

    // Global Search API (Nurse, BHW, Resident)
    Route::get('/api/search', [GlobalSearchController::class, 'search'])->name('global.search');

    // Real-Time Auto-Sync API (Nurse, BHW, Resident)
    Route::get('/api/sync-version', [\App\Http\Controllers\SyncController::class, 'version'])->name('api.sync-version');

    // ── Nurse-only routes ────────────────────────────────────────────────────
    Route::middleware(['role:nurse'])->group(function () {
        Route::get('/nurse/medicine-requests', [MedicineRequestController::class, 'index'])->name('nurse.medicine-requests');
        Route::get('/nurse/inventory', [NurseDashboardController::class, 'inventory'])->name('nurse.inventory');
        Route::get('/nurse/returned-medicines', [NurseDashboardController::class, 'returnedMedicines'])->name('nurse.returns');
        Route::get('/nurse/reports', [ReportsController::class, 'index'])->name('nurse.reports');
        Route::get('/nurse/delivery-reports', [\App\Http\Controllers\DeliveryReportController::class, 'index'])->name('nurse.delivery-reports');
        Route::get('/nurse/delivery-reports/export-excel', [\App\Http\Controllers\DeliveryReportController::class, 'exportExcel'])->name('nurse.delivery-reports.export-excel');
        Route::get('/nurse/patient-verification', [PatientVerificationController::class, 'index'])->name('nurse.patient-verification');
        Route::get('/nurse/patient-verification/{user}/id-photo', [PatientVerificationController::class, 'idPhoto'])->name('patient.id-photo');
        Route::patch('/nurse/patient-verification/{user}/verify', [PatientVerificationController::class, 'verify'])->name('patient.verify');
        Route::patch('/nurse/patient-verification/{user}/reject', [PatientVerificationController::class, 'reject'])->name('patient.reject');
        Route::delete('/nurse/patient-verification/{user}', [PatientVerificationController::class, 'destroy'])->name('patient.destroy');

        // Medicine CRUD, FEFO Batches, Disposal & Inventory Parameters
        Route::post('/nurse/medicines', [MedicineController::class, 'store'])->name('medicines.store');
        Route::put('/nurse/medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');
        Route::delete('/nurse/medicines/{medicine}', [MedicineController::class, 'destroy'])->name('medicines.destroy');
        Route::post('/nurse/medicines/{medicine}/restock', [MedicineController::class, 'restock'])->name('medicines.restock');
        Route::put('/nurse/medicine-batches/{batch}', [MedicineController::class, 'updateBatch'])->name('medicine-batches.update');
        Route::post('/nurse/medicine-batches/{batch}/dispose', [MedicineController::class, 'disposeBatch'])->name('medicine-batches.dispose');
        Route::delete('/nurse/medicine-batches/{batch}', [MedicineController::class, 'destroyBatch'])->name('medicine-batches.destroy');
        Route::post('/nurse/inventory/parameters', [MedicineController::class, 'updateParameters'])->name('nurse.inventory.parameters');

        // Medicine Category Maintenance
        Route::post('/nurse/medicine-categories', [MedicineController::class, 'storeCategory'])->name('medicine-categories.store');
        Route::put('/nurse/medicine-categories/{medicineCategory}', [MedicineController::class, 'updateCategory'])->name('medicine-categories.update');
        Route::delete('/nurse/medicine-categories/{medicineCategory}', [MedicineController::class, 'destroyCategory'])->name('medicine-categories.destroy');

        // Purchase Requests on Critical / Low Stocks
        Route::post('/nurse/purchase-requests', [\App\Http\Controllers\PurchaseRequestController::class, 'store'])->name('nurse.purchase-requests.store');
        Route::patch('/nurse/purchase-requests/{purchaseRequest}/status', [\App\Http\Controllers\PurchaseRequestController::class, 'updateStatus'])->name('nurse.purchase-requests.status');
        Route::post('/nurse/purchase-requests/{purchaseRequest}/receive', [\App\Http\Controllers\PurchaseRequestController::class, 'receive'])->name('nurse.purchase-requests.receive');
        Route::delete('/nurse/purchase-requests/{purchaseRequest}', [\App\Http\Controllers\PurchaseRequestController::class, 'destroy'])->name('nurse.purchase-requests.destroy');

        // User Management
        Route::get('/nurse/users', [UserManagementController::class, 'index'])->name('nurse.users');
        Route::post('/nurse/users/check-inactive', [UserManagementController::class, 'checkInactive'])->name('nurse.users.check-inactive');
        Route::post('/nurse/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/nurse/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/nurse/users/{user}/toggle-nurse-access', [UserManagementController::class, 'toggleNurseAccess'])->name('users.toggle-nurse-access');
        Route::delete('/nurse/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        // Account History Logs
        Route::get('/nurse/account-history', [\App\Http\Controllers\AccountHistoryController::class, 'index'])->name('nurse.account-history');
        Route::get('/nurse/account-history/export-excel', [\App\Http\Controllers\AccountHistoryController::class, 'exportExcel'])->name('nurse.account-history.export-excel');
        Route::post('/nurse/account-history/clear', [\App\Http\Controllers\AccountHistoryController::class, 'clear'])->name('nurse.account-history.clear');

        // Home Service Types Maintenance (Nurse/Admin)
        Route::get('/nurse/home-service-types', [HomeServiceTypeController::class, 'index'])->name('home-service-types.index');
        Route::post('/nurse/home-service-types', [HomeServiceTypeController::class, 'store'])->name('home-service-types.store');
        Route::put('/nurse/home-service-types/{homeServiceType}', [HomeServiceTypeController::class, 'update'])->name('home-service-types.update');
        Route::delete('/nurse/home-service-types/{homeServiceType}', [HomeServiceTypeController::class, 'destroy'])->name('home-service-types.destroy');

        // Scheduling (Nurse)
        Route::get('/nurse/scheduling', [SchedulingController::class, 'index'])->name('nurse.scheduling');
        Route::post('/nurse/scheduling', [SchedulingController::class, 'store'])->name('scheduling.store');
        Route::put('/nurse/scheduling/{schedule}', [SchedulingController::class, 'update'])->name('scheduling.update');
        Route::patch('/nurse/scheduling/{schedule}/confirm', [SchedulingController::class, 'confirm'])->name('scheduling.confirm');
        Route::patch('/nurse/scheduling/{schedule}/assign-bhw', [SchedulingController::class, 'assignToBhw'])->name('scheduling.assign-bhw');
        Route::delete('/nurse/scheduling/{schedule}', [SchedulingController::class, 'destroy'])->name('scheduling.destroy');

        // Nurse Announcements page
        Route::get('/nurse/announcements', [AnnouncementController::class, 'nurseIndex'])->name('nurse.announcements');

        // Consultations & Communicable Disease Cases (Dengue, HIV, TB, etc.)
        Route::get('/nurse/consultations', [\App\Http\Controllers\ConsultationController::class, 'index'])->name('nurse.consultations');
        Route::get('/nurse/consultations/export-excel', [\App\Http\Controllers\ConsultationController::class, 'exportExcel'])->name('nurse.consultations.export-excel');
        Route::post('/nurse/consultations', [\App\Http\Controllers\ConsultationController::class, 'store'])->name('nurse.consultations.store');
        Route::post('/nurse/consultations/clear', [\App\Http\Controllers\ConsultationController::class, 'clear'])->name('nurse.consultations.clear');
        Route::delete('/nurse/consultations/{consultation}', [\App\Http\Controllers\ConsultationController::class, 'destroy'])->name('nurse.consultations.destroy');

        // Children & Infant Vaccinations (1st, 2nd, succeeding doses)
        Route::get('/nurse/vaccinations', [\App\Http\Controllers\ChildVaccinationController::class, 'index'])->name('nurse.vaccinations');
        Route::get('/nurse/vaccinations/export-excel', [\App\Http\Controllers\ChildVaccinationController::class, 'exportExcel'])->name('nurse.vaccinations.export-excel');
        Route::post('/nurse/vaccinations', [\App\Http\Controllers\ChildVaccinationController::class, 'store'])->name('nurse.vaccinations.store');
        Route::patch('/nurse/vaccinations/{childVaccination}/status', [\App\Http\Controllers\ChildVaccinationController::class, 'updateStatus'])->name('nurse.vaccinations.update-status');
        Route::delete('/nurse/vaccinations/{childVaccination}', [\App\Http\Controllers\ChildVaccinationController::class, 'destroy'])->name('nurse.vaccinations.destroy');

        // Nurse - notifications page & mark as read
        Route::get('/nurse/notifications', [NurseDashboardController::class, 'notifications'])->name('nurse.notifications');
        Route::post('/nurse/notifications/read', [NurseDashboardController::class, 'markNotificationsRead'])->name('nurse.notifications.read');

        // Nurse - Staff Profile
        Route::get('/nurse/profile', [NurseDashboardController::class, 'profile'])->name('nurse.profile');
        Route::post('/nurse/profile', [NurseDashboardController::class, 'updateProfile'])->name('nurse.profile.update');
        Route::put('/nurse/profile/password', [NurseDashboardController::class, 'updatePassword'])->name('nurse.profile.password');

        // Home Services destructive management (Nurse only)
        Route::delete('/nurse/home-services/{homeServiceRequest}', [HomeServiceController::class, 'destroy'])->name('home-services.destroy');
        Route::post('/nurse/home-services/clear', [HomeServiceController::class, 'clear'])->name('home-services.clear');
    });

    // ── Shared Staff routes (Nurse & BHW) ────────────────────────────────────
    Route::middleware(['role:nurse,bhw'])->group(function () {
        Route::get('/nurse/reports/export-excel', [ReportsController::class, 'exportExcel'])->name('nurse.reports.export-excel');

        // Request actions (nurse/BHW accept/approve/reject/update-quantity/complete-claim)
        Route::patch('/nurse/requests/{medicineRequest}/accept', [MedicineRequestController::class, 'accept'])->name('requests.accept');
        Route::patch('/nurse/requests/{medicineRequest}/approve', [MedicineRequestController::class, 'approve'])->name('requests.approve');
        Route::patch('/nurse/requests/{medicineRequest}/reject', [MedicineRequestController::class, 'reject'])->name('requests.reject');
        Route::patch('/nurse/requests/{medicineRequest}/quantity', [MedicineRequestController::class, 'updateQuantity'])->name('requests.update-quantity');
        Route::post('/nurse/requests/{medicineRequest}/complete', [MedicineRequestController::class, 'complete'])->name('requests.complete');

        // Home Services (shared actions between Nurse & BHW)
        Route::get('/nurse/home-services', [HomeServiceController::class, 'index'])->name('nurse.home-services');
        Route::post('/nurse/home-services', [HomeServiceController::class, 'store'])->name('home-services.store');
        Route::patch('/nurse/home-services/{homeServiceRequest}/accept', [HomeServiceController::class, 'accept'])->name('home-services.accept');
        Route::patch('/nurse/home-services/{homeServiceRequest}/approve', [HomeServiceController::class, 'approve'])->name('home-services.approve');
        Route::patch('/nurse/home-services/{homeServiceRequest}/reject', [HomeServiceController::class, 'reject'])->name('home-services.reject');
        Route::patch('/nurse/home-services/{homeServiceRequest}/complete', [HomeServiceController::class, 'complete'])->name('home-services.complete');
        Route::patch('/nurse/home-services/{homeServiceRequest}/assign', [HomeServiceController::class, 'assign'])->name('home-services.assign');

        // Announcements Management (Nurse & BHW)
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    // ── Resident-only routes ─────────────────────────────────────────────────
    Route::middleware(['role:resident'])->group(function () {
        Route::post('/resident/requests/medicine', [MedicineRequestController::class, 'store'])->name('resident.requests.medicine.store');
        Route::post('/resident/requests/home-service', [HomeServiceController::class, 'storeResident'])->name('resident.requests.home-service.store');
        Route::post('/resident/requests/schedule', [SchedulingController::class, 'storeResident'])->name('resident.requests.schedule.store');
        Route::post('/resident/notifications/read', [\App\Http\Controllers\ResidentDashboardController::class, 'markNotificationsRead'])->name('resident.notifications.read');
        Route::put('/resident/profile', [\App\Http\Controllers\ResidentDashboardController::class, 'updateProfile'])->name('resident.profile.update');
    });

    // ── Self-service Phone Number Change OTP (all roles) ─────────────────────
    Route::post('/account/phone/verify', [\App\Http\Controllers\PhoneChangeController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('account.phone.verify');
    Route::post('/account/phone/resend', [\App\Http\Controllers\PhoneChangeController::class, 'resend'])
        ->middleware('throttle:5,1')
        ->name('account.phone.resend');
    Route::post('/account/phone/cancel', [\App\Http\Controllers\PhoneChangeController::class, 'cancel'])
        ->name('account.phone.cancel');

    // ── Self-service Account Deactivation & Deletion (all roles) ─────────────
    Route::post('/account/deactivate', [AuthController::class, 'deactivateAccount'])->name('account.deactivate');
    Route::delete('/account/delete', [AuthController::class, 'deleteAccount'])->name('account.delete');

    // ── BHW-only routes ──────────────────────────────────────────────────────
    Route::middleware(['role:bhw'])->group(function () {
        Route::patch('/bhw/scheduling/{schedule}/confirm', [SchedulingController::class, 'confirmByBhw'])->name('bhw.scheduling.confirm');
        Route::post('/bhw/walkin', [\App\Http\Controllers\WalkinController::class, 'store'])->name('bhw.walkin.store');
        Route::get('/bhw/walkin/recent', [\App\Http\Controllers\WalkinController::class, 'recent'])->name('bhw.walkin.recent');
        Route::get('/bhw/nurses', [\App\Http\Controllers\BhwDashboardController::class, 'nursesList'])->name('bhw.nurses.index');
        Route::post('/bhw/nurses', [\App\Http\Controllers\BhwDashboardController::class, 'storeNurse'])->name('bhw.nurses.store');
        Route::delete('/bhw/nurses/{user}', [\App\Http\Controllers\BhwDashboardController::class, 'destroyNurse'])->name('bhw.nurses.destroy');
        Route::patch('/bhw/home-services/{homeService}/accept', [\App\Http\Controllers\BhwDashboardController::class, 'acceptHomeService'])->name('bhw.home-services.accept');
        Route::patch('/bhw/home-services/{homeService}/approve', [\App\Http\Controllers\BhwDashboardController::class, 'approveHomeService'])->name('bhw.home-services.approve');
        Route::patch('/bhw/home-services/{homeService}/confirm', [\App\Http\Controllers\BhwDashboardController::class, 'confirmHomeService'])->name('bhw.home-services.confirm');
        Route::patch('/bhw/home-services/{homeService}/complete', [\App\Http\Controllers\BhwDashboardController::class, 'completeHomeService'])->name('bhw.home-services.complete');
        Route::post('/bhw/medicine-requests/{medicineRequest}/consultation', [\App\Http\Controllers\ConsultationController::class, 'storeFromBhw'])->name('bhw.medicine-requests.consultation');
        Route::post('/bhw/notifications/read', [\App\Http\Controllers\BhwDashboardController::class, 'markNotificationsRead'])->name('bhw.notifications.read');
        Route::post('/bhw/profile', [\App\Http\Controllers\BhwDashboardController::class, 'updateProfile'])->name('bhw.profile.update');
        Route::put('/bhw/profile/password', [\App\Http\Controllers\BhwDashboardController::class, 'updatePassword'])->name('bhw.profile.password');
    });

});
