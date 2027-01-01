<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CareController;
use App\Http\Controllers\Admin\ChatController;
use App\Http\Controllers\Admin\ChildController;
use App\Http\Controllers\Admin\ChildImportController;
use App\Http\Controllers\Admin\ChildPhotoController;
use App\Http\Controllers\Admin\ChildTransportController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\FeeController;
use App\Http\Controllers\Admin\FeeItemController;
use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\LeaveController;
use App\Http\Controllers\Admin\ParentAccountController;
use App\Http\Controllers\Admin\MedicationController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\PenaltyController;
use App\Http\Controllers\Admin\PickupController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\StaffAttendanceController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\TripController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Platform\NurseryController;
use App\Http\Controllers\Platform\OverviewController;
use App\Http\Controllers\Platform\UserController as PlatformUserController;
use App\Http\Controllers\Platform\NurseryUserController;
use App\Http\Controllers\Platform\NotificationController as PlatformNotificationController;
use App\Http\Controllers\ParentPortal\ParentChatController;
use App\Http\Controllers\ParentPortal\ParentDashboardController;
use App\Http\Controllers\ParentPortal\ParentFeedController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shared\SharedInvoiceController;
use App\Http\Controllers\Teacher\TeacherActivityController;
use App\Http\Controllers\Teacher\TeacherAttendanceController;
use App\Http\Controllers\Teacher\BehaviorController;
use App\Http\Controllers\Teacher\CareLogController;
use App\Http\Controllers\Teacher\TeacherClassroomController;
use App\Http\Controllers\Teacher\TeacherChildController;
use App\Http\Controllers\Teacher\EvaluationController;
use App\Http\Controllers\Teacher\PhotoController;
use App\Http\Controllers\Utility\BranchSwitchController;
use App\Http\Controllers\Utility\LocaleController;
use App\Http\Controllers\Utility\NavStarController;
use App\Http\Controllers\Utility\NurserySwitchController;
use App\Http\Controllers\Utility\StoredMediaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

// Uploads are served by the app: hosts that block symlinks have no public/storage link.
Route::get('/storage/{path}', [StoredMediaController::class, 'show'])->where('path', '.*')->name('storage.media');

require __DIR__ . '/auth.php';

// A parent opens an invoice from a WhatsApp message without an account: the expiring signature is the credential.
Route::get('/shared/invoices/{invoice}', SharedInvoiceController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('shared.invoices.show');

Route::middleware(['auth', 'verified', 'route-permission'])->group(function () {

    // Dashboard (role-aware)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ========================================
    // Platform area (every nursery — super admins only)
    // ========================================
    Route::prefix('platform')->name('platform.')->middleware('super-admin')->group(function () {
        Route::post('leave', [NurseryController::class, 'leave'])->name('leave');
        Route::get('/', [OverviewController::class, 'index'])->name('overview');

        Route::get('users', [PlatformUserController::class, 'index'])->name('users.index');
        Route::get('users/create', [PlatformUserController::class, 'create'])->name('users.create');
        Route::post('users', [PlatformUserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [PlatformUserController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::put('users/{user}', [PlatformUserController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::delete('users/{user}', [PlatformUserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
        Route::get('notifications', [PlatformNotificationController::class, 'index'])->name('notifications.index');

        Route::prefix('nurseries')->name('nurseries.')->group(function () {
            Route::get('/', [NurseryController::class, 'index'])->name('index');
            Route::get('create', [NurseryController::class, 'create'])->name('create');
            Route::post('/', [NurseryController::class, 'store'])->name('store');
            Route::post('{tenant}/active', [NurseryController::class, 'toggleActive'])->name('active');
            Route::post('{tenant}/enter', [NurseryController::class, 'enter'])->name('enter');
            Route::delete('{tenant}', [NurseryController::class, 'destroy'])->name('destroy');
            Route::get('{tenant}/edit', [NurseryController::class, 'edit'])->name('edit');
            Route::put('{tenant}', [NurseryController::class, 'update'])->name('update');
            Route::get('{tenant}', [NurseryController::class, 'show'])->name('show');

            Route::post('{tenant}/users', [NurseryUserController::class, 'store'])->name('users.store');
            Route::put('{tenant}/users/{user}/password', [NurseryUserController::class, 'updatePassword'])
                ->whereNumber('user')->name('users.password');
            Route::post('{tenant}/users/{user}/manager', [NurseryUserController::class, 'makeManager'])
                ->whereNumber('user')->name('users.manager');
            Route::delete('{tenant}/users/{user}', [NurseryUserController::class, 'removeMember'])
                ->whereNumber('user')->name('users.destroy');
        });
    });

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');

    // Shell utilities
    Route::post('/locale', LocaleController::class)->name('locale.switch');
    Route::post('/branch', BranchSwitchController::class)->name('branch.switch');
    Route::get('/nursery/select', [NurserySwitchController::class, 'select'])->name('nursery.select');
    Route::post('/nursery/switch', [NurserySwitchController::class, 'switch'])->name('nursery.switch');
    Route::post('/nav/star', NavStarController::class)->name('nav.star');

    // ========================================
    // Admin area
    // ========================================
    Route::prefix('admin')->name('admin.')->group(function () {

        // Children. The import pages sit above the resource: "children/import" must not read as a child id.
        Route::get('children/import', [ChildImportController::class, 'create'])->name('children.import');
        Route::get('children/import/template', [ChildImportController::class, 'template'])->name('children.import.template');
        Route::post('children/import', [ChildImportController::class, 'store'])->name('children.import.store');
        Route::resource('children', ChildController::class)->withTrashed(['show']);
        Route::post('children/{child}/pickups', [PickupController::class, 'store'])->name('children.pickups.store');
        Route::delete('pickups/{pickup}', [PickupController::class, 'destroy'])->name('pickups.destroy');
        Route::put('children/{child}/transport', [ChildTransportController::class, 'update'])->name('children.transport.update');
        Route::delete('children/{child}/transport', [ChildTransportController::class, 'destroy'])->name('children.transport.destroy');
        Route::get('children/{child}/qr-card', [ChildController::class, 'qrCard'])->name('children.qr-card');

        // Guardians hold the Parent role and reach the children through their account.
        Route::resource('parents', ParentAccountController::class)->except(['show', 'destroy']);
        Route::post('parents/{user}/reset-password', [ParentAccountController::class, 'resetPassword'])->whereNumber('user')->name('parents.reset-password');

        // Attendance
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
        Route::post('attendance/mark', [AttendanceController::class, 'mark'])->name('attendance.mark');
        Route::get('attendance/kiosk', [AttendanceController::class, 'kiosk'])->name('attendance.kiosk');
        Route::post('attendance/kiosk', [AttendanceController::class, 'kioskAction'])->name('attendance.kiosk-action');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        // Subscriptions
        Route::resource('subscriptions', SubscriptionController::class)->except('show');
        Route::get('fee-items', [FeeItemController::class, 'index'])->name('fee-items.index');
        Route::post('fee-items', [FeeItemController::class, 'store'])->name('fee-items.store');
        Route::put('fee-items/{feeItem}', [FeeItemController::class, 'update'])->name('fee-items.update');
        Route::delete('fee-items/{feeItem}', [FeeItemController::class, 'destroy'])->name('fee-items.destroy');

        // Fee plans
        Route::get('fee-plans', [FeeController::class, 'feePlans'])->name('fee-plans.index');
        Route::post('fee-plans', [FeeController::class, 'storeFeePlan'])->name('fee-plans.store');
        Route::put('fee-plans/{feePlan}', [FeeController::class, 'updateFeePlan'])->name('fee-plans.update');
        Route::delete('fee-plans/{feePlan}', [FeeController::class, 'destroyFeePlan'])->name('fee-plans.destroy');

        // Invoices
        Route::get('fees', [FeeController::class, 'index'])->name('fees.index');
        Route::get('fees/create', [FeeController::class, 'create'])->name('fees.create');
        Route::post('fees', [FeeController::class, 'store'])->name('fees.store');
        Route::get('fees/overdue/list', [FeeController::class, 'overdue'])->name('fees.overdue');
        Route::post('fees/overdue/remind', [FeeController::class, 'sendOverdueReminders'])->name('fees.remind');
        Route::post('fees/generate', [FeeController::class, 'generate'])->name('fees.generate');
        Route::post('fees/payment', [FeeController::class, 'addPayment'])->name('fees.payment');
        Route::get('fees/{invoice}', [FeeController::class, 'show'])->name('fees.show');
        Route::get('fees/{invoice}/print', [FeeController::class, 'print'])->name('fees.print');
        Route::get('fees/{invoice}/pdf', [FeeController::class, 'pdf'])->name('fees.pdf');
        Route::delete('fees/{invoice}', [FeeController::class, 'destroy'])->name('fees.destroy');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        // Finance
        Route::resource('expenses', ExpenseController::class)->except('show');
        Route::resource('vouchers', VoucherController::class)->except(['show', 'edit', 'update']);
        Route::get('vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('reports/finance', [ReportsController::class, 'finance'])->name('reports.finance');
        Route::get('reports/assessments', [ReportsController::class, 'assessments'])->name('reports.assessments');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        // Staff
        Route::resource('users', UserController::class)->except('show');
        Route::get('staff/attendance', [StaffAttendanceController::class, 'index'])->name('staff.attendance.index');
        Route::post('staff/attendance/mark', [StaffAttendanceController::class, 'mark'])->name('staff.attendance.mark');
        Route::get('leaves', [LeaveController::class, 'index'])->name('leaves.index');
        Route::put('leaves/{leave}/decide', [LeaveController::class, 'decide'])->name('leaves.decide');
        Route::resource('penalties', PenaltyController::class)->except(['show', 'edit', 'update']);
        Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::put('payroll/{payment}/pay', [PayrollController::class, 'pay'])->name('payroll.pay');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        // Care
        Route::get('care', [CareController::class, 'index'])->name('care.index');
        Route::resource('incidents', IncidentController::class)->only(['index', 'create', 'store', 'destroy']);
        Route::get('medications', [MedicationController::class, 'index'])->name('medications.index');
        Route::post('medications', [MedicationController::class, 'store'])->name('medications.store');
        Route::put('medications/{medication}', [MedicationController::class, 'update'])->name('medications.update');
        Route::delete('medications/{medication}', [MedicationController::class, 'destroy'])->name('medications.destroy');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        // Transport
        Route::resource('routes', RouteController::class);
        Route::post('routes/{route}/stops', [RouteController::class, 'storeStop'])->name('routes.stops.store');
        Route::delete('stops/{stop}', [RouteController::class, 'destroyStop'])->name('routes.stops.destroy');
        Route::get('trips', [TripController::class, 'index'])->name('trips.index');
        Route::post('trips', [TripController::class, 'store'])->name('trips.store');
        Route::put('trips/passengers/{passenger}', [TripController::class, 'markPassenger'])->name('trips.passengers.mark');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        // Learning
        Route::resource('skills', SkillController::class)->except('show');
        Route::resource('activities', ActivityController::class)->except('show');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        // Structure
        Route::resource('stages', \App\Http\Controllers\Admin\StageController::class)->except('show');
        Route::resource('classrooms', \App\Http\Controllers\Admin\ClassroomController::class)->except('show');
        Route::resource('subjects', \App\Http\Controllers\Admin\SubjectController::class)->except('show');

        // Settings & audit
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::resource('branches', BranchController::class)->except(['create', 'show', 'edit']);
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');
    });

    Route::prefix('admin')->name('admin.')->group(function () {

        Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('chat/{guardian}', [ChatController::class, 'show'])->whereNumber('guardian')->name('chat.show');
        Route::post('chat/{guardian}', [ChatController::class, 'store'])->whereNumber('guardian')->middleware('throttle:30,1')->name('chat.store');
        Route::resource('posts', PostController::class)->except('show');
        Route::resource('photos', ChildPhotoController::class)->only(['index', 'create', 'store', 'destroy']);
    });

    // ========================================
    // Teacher area
    // ========================================
    Route::prefix('teacher')->name('teacher.')->middleware(['role:Teacher|Supervisor|Nurse|Driver'])->group(function () {

        // Classrooms & children
        Route::get('classrooms', [TeacherClassroomController::class, 'index'])->name('classrooms.index');
        Route::get('children', [TeacherChildController::class, 'index'])->name('children.index');

        // Attendance (own classrooms)
        Route::get('attendance', [TeacherAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance/check-in', [TeacherAttendanceController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('attendance/check-out', [TeacherAttendanceController::class, 'checkOut'])->name('attendance.check-out');
        Route::post('attendance/mark', [TeacherAttendanceController::class, 'mark'])->name('attendance.mark');

        // Daily care (meals + nap)
        Route::get('care', [CareLogController::class, 'index'])->name('care.index');
        Route::post('care', [CareLogController::class, 'store'])->name('care.store');

        // Evaluations
        Route::get('evaluations/daily-report', [EvaluationController::class, 'dailyReport'])->name('evaluations.daily-report');
        Route::resource('evaluations', EvaluationController::class)->except(['show', 'destroy']);

        // Photos
        Route::get('photos', [PhotoController::class, 'index'])->name('photos.index');
        Route::get('photos/create', [PhotoController::class, 'create'])->name('photos.create');
        Route::post('photos', [PhotoController::class, 'store'])->name('photos.store');
        Route::delete('photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');

        // Behavior
        Route::resource('behavior', BehaviorController::class)->except(['show', 'destroy']);

        // Activities
        Route::get('activities', [TeacherActivityController::class, 'index'])->name('activities.index');
        Route::post('activities', [TeacherActivityController::class, 'store'])->name('activities.store');
    });

    // ========================================
    // Parent portal
    // ========================================
    Route::prefix('parent')->name('parent.')->middleware('role:Parent')->group(function () {

        Route::get('children', [ParentDashboardController::class, 'children'])->name('children.index');
        Route::get('children/{child}', [ParentDashboardController::class, 'childProfile'])->name('children.show');

        Route::get('attendance', [ParentDashboardController::class, 'attendance'])->name('attendance.index');
        Route::get('care', [ParentDashboardController::class, 'care'])->name('care.index');
        Route::get('transport', [ParentDashboardController::class, 'transport'])->name('transport.index');

        Route::get('evaluations', [ParentDashboardController::class, 'evaluations'])->name('evaluations.index');
        Route::get('behavior', [ParentDashboardController::class, 'behavior'])->name('behavior.index');
        Route::get('photos', [ParentDashboardController::class, 'photos'])->name('photos.index');
        Route::get('incidents', [ParentDashboardController::class, 'incidents'])->name('incidents.index');
        Route::get('assessments', [ParentDashboardController::class, 'assessments'])->name('assessments.index');

        Route::get('feed', [ParentFeedController::class, 'index'])->name('feed.index');
        Route::post('feed/{post}/like', [ParentFeedController::class, 'like'])->middleware('throttle:60,1')->name('feed.like');
        Route::get('chat', [ParentChatController::class, 'index'])->name('chat.index');
        Route::post('chat', [ParentChatController::class, 'store'])->middleware('throttle:30,1')->name('chat.store');

        Route::get('invoices', [ParentDashboardController::class, 'invoices'])->name('invoices.index');
        Route::get('invoices/{invoice}', [ParentDashboardController::class, 'invoiceDetail'])->name('invoices.show');
        Route::get('invoices/{invoice}/print', [ParentDashboardController::class, 'invoicePrint'])->name('invoices.print');
    });
});
