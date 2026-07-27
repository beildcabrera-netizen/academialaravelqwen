<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashController;
use App\Http\Controllers\Api\StaffAttendanceController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\ReminderMessageController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\Academy\StudentController;
use App\Http\Controllers\Api\Academy\EnrollmentController;
use App\Http\Controllers\Api\Academy\ScheduleController;
use App\Http\Controllers\Api\Academy\AttendanceController;
use App\Http\Controllers\Api\Academy\PaymentController;
use App\Http\Controllers\Api\Academy\PayrollController;
use App\Http\Controllers\Api\Academy\PlanController;
use App\Http\Controllers\Api\Academy\GroupController;
use App\Http\Controllers\Api\Academy\EnrollmentWizardController;
use App\Http\Controllers\Api\PromotionController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\Store\ProductController;
use App\Http\Controllers\Api\Store\SaleController;
use App\Http\Controllers\Api\Store\PurchaseOrderController;
use App\Http\Controllers\Api\Store\InventoryController;
use Illuminate\Support\Facades\Route;

// Public routes (no authentication required)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::middleware('cash-session.active')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/dashboard/birthdays', [DashboardController::class, 'birthdays']);
        Route::get('/dashboard/expirations', [DashboardController::class, 'expirations']);
        Route::get('/dashboard/pending-payments', [DashboardController::class, 'pendingPayments']);
        Route::get('/dashboard/employees-inside', [DashboardController::class, 'employeesInside']);
        Route::get('/dashboard/pending-discrepancies', [DashboardController::class, 'pendingDiscrepancies']);
        Route::get('/dashboard/force-closed-sessions', [DashboardController::class, 'forceClosedSessions']);
        Route::post('/dashboard/whatsapp-url', [DashboardController::class, 'whatsappUrl']);

        Route::apiResource('cash-sessions', CashController::class)->only(['index', 'store', 'show']);
        Route::post('/cash-sessions/{cashSession}/close', [CashController::class, 'close']);
        Route::post('/cash-sessions/{cashSession}/force-close', [CashController::class, 'forceClose']);
        Route::get('/cash-sessions/{cashSession}/movements', [CashController::class, 'movements']);
        Route::post('/cash-sessions/{cashSession}/movements', [CashController::class, 'addMovement']);

        Route::apiResource('employees', EmployeeController::class)->only(['index', 'store', 'show', 'update']);
        Route::put('/employees/{id}/permissions', [EmployeeController::class, 'permissions']);

        Route::post('/staff-attendance/check-in', [StaffAttendanceController::class, 'checkIn']);
        Route::post('/staff-attendance/check-out', [StaffAttendanceController::class, 'checkOut']);
        Route::post('/staff-attendance/pause', [StaffAttendanceController::class, 'pause']);
        Route::post('/staff-attendance/resume', [StaffAttendanceController::class, 'resume']);
        Route::get('/staff-attendance/active-status', [StaffAttendanceController::class, 'activeStatus']);
        Route::post('/staff-attendance/mass-checkout', [StaffAttendanceController::class, 'massCheckout']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);
        Route::get('/profile/attendance', [ProfileController::class, 'attendance']);
        Route::get('/profile/schedules', [ProfileController::class, 'schedules']);

        Route::apiResource('reminder-messages', ReminderMessageController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::apiResource('expenses', ExpenseController::class)->only(['index', 'store']);
        Route::get('/expenses/summary', [ExpenseController::class, 'summary']);

        Route::get('/settings', [SettingController::class, 'index']);
        Route::put('/settings', [SettingController::class, 'update']);

        Route::apiResource('students', StudentController::class)->only(['index', 'store', 'show', 'update']);
        Route::post('/students/{id}/suspend', [StudentController::class, 'suspend']);
        Route::post('/students/{id}/reactivate', [StudentController::class, 'reactivate']);

        Route::get('/cards/{personId}', [CardController::class, 'show']);
        Route::post('/cards/{personId}/reprint', [CardController::class, 'reprint']);

        Route::apiResource('plans', PlanController::class)->only(['index', 'store', 'show', 'update']);

        Route::apiResource('groups', GroupController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::prefix('enrollment-wizard')->group(function () {
            Route::get('/steps', [EnrollmentWizardController::class, 'getSteps']);
            Route::get('/plans', [EnrollmentWizardController::class, 'getPlans']);
            Route::get('/plans/{planId}/groups', [EnrollmentWizardController::class, 'getAvailableGroups']);
            Route::post('/validate', [EnrollmentWizardController::class, 'validateEnrollment']);
            Route::post('/complete', [EnrollmentWizardController::class, 'complete']);
        });

        Route::apiResource('enrollments', EnrollmentController::class)->only(['index', 'store']);
        Route::post('/enrollments/{id}/freeze', [EnrollmentController::class, 'freeze']);
        Route::post('/enrollments/{id}/transfer', [EnrollmentController::class, 'transfer']);

        Route::apiResource('schedules', ScheduleController::class)->only(['index', 'store', 'show', 'update']);
        Route::get('/schedules/{id}/students', [ScheduleController::class, 'students']);
        Route::put('/schedules/{id}/status', [ScheduleController::class, 'updateStatus']);

        Route::post('/teacher-blocks', [ScheduleController::class, 'storeTeacherBlock']);
        Route::put('/teacher-blocks/{id}', [ScheduleController::class, 'updateTeacherBlock']);
        Route::delete('/teacher-blocks/{id}', [ScheduleController::class, 'deleteTeacherBlock']);
        Route::get('/employees/{employeeId}/teacher-blocks', [ScheduleController::class, 'teacherBlocks']);
        Route::get('/employees/{employeeId}/continuous-shifts', [ScheduleController::class, 'continuousShifts']);

        Route::post('/attendance/scan', [AttendanceController::class, 'scan']);
        Route::post('/attendance/bulk-close/{groupId}', [AttendanceController::class, 'bulkClose']);
        Route::get('/attendance/student/{studentId}', [AttendanceController::class, 'studentHistory']);
        Route::get('/attendance/group/{groupId}/report', [AttendanceController::class, 'groupReport']);
        Route::get('/attendance/pending', [AttendanceController::class, 'pending']);

        Route::post('/attendance-scan', [\App\Http\Controllers\Api\AttendanceScanController::class, 'scan']);

        Route::apiResource('payments', PaymentController::class)->only(['index', 'store', 'show']);
        Route::post('/payments/{id}/promotion', [PaymentController::class, 'applyPromotion']);
        Route::get('/payments/overdue', [PaymentController::class, 'overdue']);
        Route::get('/payments/{id}/receipt', [PaymentController::class, 'receipt']);

        Route::apiResource('credit-adjustments', \App\Http\Controllers\Api\Academy\CreditAdjustmentController::class)->only(['index', 'store']);
        Route::get('/students/{studentId}/credit-balance', [\App\Http\Controllers\Api\Academy\CreditAdjustmentController::class, 'balance']);

        Route::apiResource('payroll', PayrollController::class)->only(['index', 'store']);
        Route::post('/payroll/{id}/approve', [PayrollController::class, 'approve']);

        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::get('/products/{id}', [ProductController::class, 'show']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);
        Route::get('/products/categories', [ProductController::class, 'categories']);
        Route::post('/products/categories', [ProductController::class, 'storeCategory']);
        Route::put('/products/categories/{id}', [ProductController::class, 'updateCategory']);
        Route::delete('/products/categories/{id}', [ProductController::class, 'destroyCategory']);
        Route::get('/products/suppliers', [ProductController::class, 'suppliers']);
        Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
        Route::post('/products/adjust-stock', [ProductController::class, 'adjustStock']);

        Route::apiResource('sales', SaleController::class)->only(['index', 'store', 'show']);
        Route::post('/sales/{id}/void', [SaleController::class, 'void']);
        Route::get('/sales/{id}/ticket', [SaleController::class, 'ticket']);

        Route::apiResource('purchase-orders', PurchaseOrderController::class)->only(['index', 'store', 'show']);
        Route::post('/purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receive']);
        Route::put('/purchase-orders/{id}/cancel', [PurchaseOrderController::class, 'cancel']);

        Route::get('/inventory', [InventoryController::class, 'index']);
        Route::post('/inventory/adjust', [InventoryController::class, 'adjust']);
        Route::get('/inventory/stock-value', [InventoryController::class, 'stockValue']);
        Route::get('/inventory/stock-by-category', [InventoryController::class, 'stockByCategory']);

        // Duplicate report routes removed - use /api/reports/* endpoints instead

        Route::apiResource('backups', BackupController::class)->only(['index', 'store']);
        Route::post('/backups/import', [BackupController::class, 'import']);
        Route::post('/backups/{id}/restore', [BackupController::class, 'restore']);

        Route::apiResource('promotions', PromotionController::class);
        Route::post('/promotions/validate', [PromotionController::class, 'validate']);
        Route::post('/promotions/apply', [PromotionController::class, 'apply']);

        Route::prefix('reports')->group(function () {
            Route::get('/attendance', [ReportController::class, 'attendance']);
            Route::get('/attendance-by-group', [ReportController::class, 'attendanceByGroup']);
            Route::get('/sales', [ReportController::class, 'sales']);
            Route::get('/top-products', [ReportController::class, 'topProducts']);
            Route::get('/inventory', [ReportController::class, 'inventory']);
            Route::get('/inventory-turnover', [ReportController::class, 'inventoryTurnover']);
            Route::get('/payroll', [ReportController::class, 'payroll']);
            Route::get('/group-occupancy', [ReportController::class, 'groupOccupancy']);
            Route::get('/overdue-payments', [ReportController::class, 'overduePayments']);
            Route::get('/net-profit', [ReportController::class, 'netProfit']);
            Route::get('/export/{type}/csv', [ReportController::class, 'exportCsv']);
            Route::get('/export/{type}/pdf', [ReportController::class, 'exportPdf']);
        });
    });
});
