<?php

use App\Http\Controllers\Admin\Accounting\AccountingDashboardController;
use App\Http\Controllers\Admin\Accounting\AccountsPayableController;
use App\Http\Controllers\Admin\Accounting\AccountsReceivableController;
use App\Http\Controllers\Admin\Accounting\AutoPostingRuleController;
use App\Http\Controllers\Admin\Accounting\ChartOfAccountController;
use App\Http\Controllers\Admin\Accounting\CostCenterController;
use App\Http\Controllers\Admin\Accounting\CustomerAdjustmentNoteController;
use App\Http\Controllers\Admin\Accounting\CustomerCreditController;
use App\Http\Controllers\Admin\Accounting\FinancialReportController;
use App\Http\Controllers\Admin\Accounting\GeneralLedgerController;
use App\Http\Controllers\Admin\Accounting\JournalEntryController;
use App\Http\Controllers\Admin\Accounting\SupplierAdvanceController;
use App\Http\Controllers\Admin\Accounting\SupplierBillApprovalController;
use App\Http\Controllers\Admin\Accounting\VatController;
use App\Http\Controllers\Admin\Accounting\ZatcaInvoiceController;
use App\Http\Controllers\Admin\Accounting\ZatcaSettingsController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ApprovalWorkflowController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Equipment\EquipmentAssetController;
use App\Http\Controllers\Admin\Equipment\RentalContractController;
use App\Http\Controllers\Admin\Equipment\RentalTimesheetController;
use App\Http\Controllers\Admin\Equipment\RentalTimesheetRulesController;
use App\Http\Controllers\Admin\Equipment\EquipmentOperationsController;
use App\Http\Controllers\Admin\Hr\AttendanceController;
use App\Http\Controllers\Admin\Hr\MonthlyAttendanceController;
use App\Http\Controllers\Admin\Hr\EmployeeController;
use App\Http\Controllers\Admin\Hr\EmployeeDocumentController;
use App\Http\Controllers\Admin\Hr\EmployeeWorkspaceController;
use App\Http\Controllers\Admin\Hr\EndOfServiceController;
use App\Http\Controllers\Admin\Hr\HrDashboardController;
use App\Http\Controllers\Admin\Hr\LeaveRequestController;
use App\Http\Controllers\Admin\Hr\LeaveTypeController;
use App\Http\Controllers\Admin\Hr\MobileAttendanceController;
use App\Http\Controllers\Admin\Hr\OvertimeController;
use App\Http\Controllers\Admin\Hr\PayrollRulesController;
use App\Http\Controllers\Admin\Hr\PayrollRunController;
use App\Http\Controllers\Admin\Hr\SalaryStructureController;
use App\Http\Controllers\Admin\Hr\ShiftController;
use App\Http\Controllers\Admin\Inventory\GoodsReceiptController;
use App\Http\Controllers\Admin\Inventory\InventoryDashboardController;
use App\Http\Controllers\Admin\Inventory\InventoryReportController;
use App\Http\Controllers\Admin\Inventory\InventoryWorkspaceController;
use App\Http\Controllers\Admin\Inventory\ItemCategoryController;
use App\Http\Controllers\Admin\Inventory\ItemController;
use App\Http\Controllers\Admin\Inventory\PurchaseOrderController;
use App\Http\Controllers\Admin\Inventory\PurchaseOrderWorkspaceController;
use App\Http\Controllers\Admin\Inventory\PurchaseRequestController;
use App\Http\Controllers\Admin\Inventory\StockAdjustmentController;
use App\Http\Controllers\Admin\Inventory\StockController;
use App\Http\Controllers\Admin\Inventory\StockIssueController;
use App\Http\Controllers\Admin\Inventory\StockLedgerController;
use App\Http\Controllers\Admin\Inventory\StockTransferController;
use App\Http\Controllers\Admin\Inventory\UnitController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\Marketing\MarketingLeadController;
use App\Http\Controllers\Admin\Marketing\MarketingReportController;
use App\Http\Controllers\Admin\Master\BranchController;
use App\Http\Controllers\Admin\Master\CompanyProfileController;
use App\Http\Controllers\Admin\Master\CustomerController;
use App\Http\Controllers\Admin\Master\CustomerWorkspaceController;
use App\Http\Controllers\Admin\Master\DepartmentController;
use App\Http\Controllers\Admin\Master\DesignationController;
use App\Http\Controllers\Admin\Master\ExpenseCategoryController;
use App\Http\Controllers\Admin\Master\LookupValueController;
use App\Http\Controllers\Admin\Master\OrganizationStructureController;
use App\Http\Controllers\Admin\Master\PaymentTermController;
use App\Http\Controllers\Admin\Master\ProjectBudgetController;
use App\Http\Controllers\Admin\Master\ProjectClassificationController;
use App\Http\Controllers\Admin\Master\ProjectController;
use App\Http\Controllers\Admin\Master\ProjectSiteController;
use App\Http\Controllers\Admin\Master\ProjectWorkspaceController;
use App\Http\Controllers\Admin\Master\SiteController;
use App\Http\Controllers\Admin\Master\SiteWorkspaceController;
use App\Http\Controllers\Admin\Master\SupplierController;
use App\Http\Controllers\Admin\Master\SupplierWorkspaceController;
use App\Http\Controllers\Admin\Master\WarehouseController;
use App\Http\Controllers\Admin\MyApprovalController;
use App\Http\Controllers\Admin\MyLeaveController;
use App\Http\Controllers\Admin\NotificationCenterController;
use App\Http\Controllers\Admin\OfflineSyncController;
use App\Http\Controllers\Admin\PasswordChangeController;
use App\Http\Controllers\Admin\PermissionMatrixController;
use App\Http\Controllers\Admin\RecordFileController;
use App\Http\Controllers\Admin\Reports\HrReportController;
use App\Http\Controllers\Admin\Reports\ProjectReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoleHierarchyController;
use App\Http\Controllers\Admin\SiteExpenseController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserPermissionOverrideController;
use App\Http\Controllers\Admin\UserWorkspaceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\UserGuideController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'admin.dashboard' : 'login'));

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Admin (Phase 1 + Phase 2)
|--------------------------------------------------------------------------
*/
/*
 * Setting your own password is not a permissioned action, so it sits outside the
 * permission and scope checks. Without this an account issued with the shared
 * default password would be redirected here and then refused entry.
 */
Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');
    Route::get('set-password', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::post('set-password', [PasswordChangeController::class, 'update'])->name('password.change.update');
});

/*
 * The current-system user guide (docs/user-guide, HTML edition) is served to every
 * signed-in user at /user-guide/. It is documentation, not a permissioned screen.
 */
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('user-guide', fn () => redirect()->route('user-guide.page', 'index.html'))->name('user-guide');
    Route::get('user-guide/{page}', [UserGuideController::class, 'show'])
        ->where('page', '[A-Za-z0-9-]+(\.html)?')->name('user-guide.page');
});

Route::middleware(['auth', 'active', 'password.changed'])->prefix('admin')->name('admin.')->group(function () {
    Route::put('users/{user}/permission-overrides', [UserPermissionOverrideController::class, 'update'])->name('users.permission-overrides.update');
    Route::get('my-leave', [MyLeaveController::class, 'index'])->name('my-leave.index');
    Route::post('my-leave', [MyLeaveController::class, 'store'])->middleware('throttle:20,1')->name('my-leave.store');
    Route::get('my-leave/{leave}/attachment', [MyLeaveController::class, 'attachment'])->whereNumber('leave')->name('my-leave.attachment');
    Route::get('profile-photos/{kind}/{id}', [RecordFileController::class, 'photo'])->whereIn('kind', ['employee', 'user'])->whereNumber('id')->name('profile-photos.show');
    Route::get('notifications', [NotificationCenterController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationCenterController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationCenterController::class, 'read'])->whereUuid('notification')->name('notifications.read');
});

Route::middleware(['auth', 'active', 'password.changed', 'permission', 'scope'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('master/customers/{customer}/documents/{document}', [RecordFileController::class, 'customer'])->whereNumber('document')->name('master.customers.documents.show');
    Route::get('master/suppliers/{supplier}/documents/{document}', [RecordFileController::class, 'supplier'])->whereNumber('document')->name('master.suppliers.documents.show');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-approvals', [MyApprovalController::class, 'index'])->name('my-approvals.index');
    Route::get('reports/projects', [ProjectReportController::class, 'index'])->name('reports.projects.index');
    Route::get('reports/hr', [HrReportController::class, 'index'])->name('reports.hr.index');
    Route::get('site-expenses/mobile/create', [SiteExpenseController::class, 'mobile'])->name('site-expenses.mobile');
    Route::get('site-expenses/{site_expense}/receipts/{receipt}', [SiteExpenseController::class, 'receiptFile'])->name('site-expenses.receipt-file');
    foreach (['submit', 'approve', 'reject', 'retry', 'settle', 'reverse'] as $action) {
        Route::post('site-expenses/{site_expense}/'.$action, [SiteExpenseController::class, $action])->name('site-expenses.'.$action);
    }
    Route::resource('site-expenses', SiteExpenseController::class);

    // Offline Mobile Sync (Phase 1): queued GPS attendance and site expenses are replayed through authenticated,
    // idempotent, domain-specific endpoints. The sync page and reference data open for either mobile capability.
    Route::prefix('mobile-sync')->name('mobile-sync.')->group(function () {
        Route::get('/', [OfflineSyncController::class, 'index'])->name('index');
        Route::get('session', [OfflineSyncController::class, 'session'])->name('session');
        Route::get('reference', [OfflineSyncController::class, 'reference'])->name('reference');
        Route::post('attendance', [OfflineSyncController::class, 'attendance'])->middleware('throttle:30,1')->name('attendance');
        Route::post('site-expenses', [OfflineSyncController::class, 'siteExpenses'])->middleware('throttle:30,1')->name('site-expenses');
    });

    // Equipment & Vehicles (Phase 1): register, workspace, assignment, fuel, maintenance, private documents, Finance posting.
    Route::get('equipment/export', [EquipmentAssetController::class, 'export'])->name('equipment.export');
    // Rental timesheets (client request, December 2026): contracts, monthly hours, approval, print, customer invoice, company rules.
    Route::get('equipment/timesheet-rules', [RentalTimesheetRulesController::class, 'edit'])->name('equipment.timesheet-rules');
    Route::put('equipment/timesheet-rules', [RentalTimesheetRulesController::class, 'update'])->name('equipment.timesheet-rules.update');
    Route::post('equipment/timesheet-rules/reset', [RentalTimesheetRulesController::class, 'reset'])->name('equipment.timesheet-rules.reset');
    Route::get('equipment/rentals', [RentalContractController::class, 'index'])->name('equipment.rentals.index');
    Route::get('equipment/rentals/create', [RentalContractController::class, 'create'])->name('equipment.rentals.create');
    Route::post('equipment/rentals', [RentalContractController::class, 'store'])->name('equipment.rentals.store');
    Route::get('equipment/rentals/{rental}/edit', [RentalContractController::class, 'edit'])->whereNumber('rental')->name('equipment.rentals.edit');
    Route::put('equipment/rentals/{rental}', [RentalContractController::class, 'update'])->whereNumber('rental')->name('equipment.rentals.update');
    Route::get('equipment/timesheets', [RentalTimesheetController::class, 'index'])->name('equipment.timesheets.index');
    Route::get('equipment/timesheets/create', [RentalTimesheetController::class, 'create'])->name('equipment.timesheets.create');
    Route::post('equipment/timesheets', [RentalTimesheetController::class, 'store'])->name('equipment.timesheets.store');
    Route::get('equipment/timesheets/{timesheet}', [RentalTimesheetController::class, 'show'])->whereNumber('timesheet')->name('equipment.timesheets.show');
    Route::get('equipment/timesheets/{timesheet}/edit', [RentalTimesheetController::class, 'edit'])->whereNumber('timesheet')->name('equipment.timesheets.edit');
    Route::put('equipment/timesheets/{timesheet}', [RentalTimesheetController::class, 'update'])->whereNumber('timesheet')->name('equipment.timesheets.update');
    Route::post('equipment/timesheets/{timesheet}/approve', [RentalTimesheetController::class, 'approve'])->whereNumber('timesheet')->name('equipment.timesheets.approve');
    Route::post('equipment/timesheets/{timesheet}/reopen', [RentalTimesheetController::class, 'reopen'])->whereNumber('timesheet')->name('equipment.timesheets.reopen');
    Route::post('equipment/timesheets/{timesheet}/invoice', [RentalTimesheetController::class, 'invoice'])->whereNumber('timesheet')->name('equipment.timesheets.invoice');
    Route::get('equipment/timesheets/{timesheet}/print', [RentalTimesheetController::class, 'print'])->whereNumber('timesheet')->name('equipment.timesheets.print');
    Route::post('equipment/{equipment}/assign', [EquipmentOperationsController::class, 'assign'])->name('equipment.assign');
    Route::post('equipment/{equipment}/release', [EquipmentOperationsController::class, 'release'])->name('equipment.release');
    Route::post('equipment/{equipment}/fuel', [EquipmentOperationsController::class, 'storeFuel'])->name('equipment.fuel.store');
    Route::post('equipment/{equipment}/fuel/{fuel}/post', [EquipmentOperationsController::class, 'postFuel'])->whereNumber('fuel')->name('equipment.fuel.post');
    Route::post('equipment/{equipment}/maintenance', [EquipmentOperationsController::class, 'storeMaintenance'])->name('equipment.maintenance.store');
    Route::post('equipment/{equipment}/maintenance/{record}/complete', [EquipmentOperationsController::class, 'completeMaintenance'])->whereNumber('record')->name('equipment.maintenance.complete');
    Route::post('equipment/{equipment}/maintenance/{record}/cancel', [EquipmentOperationsController::class, 'cancelMaintenance'])->whereNumber('record')->name('equipment.maintenance.cancel');
    Route::post('equipment/{equipment}/maintenance/{record}/post', [EquipmentOperationsController::class, 'postMaintenance'])->whereNumber('record')->name('equipment.maintenance.post');
    Route::post('equipment/{equipment}/documents', [EquipmentOperationsController::class, 'storeDocument'])->name('equipment.documents.store');
    Route::get('equipment/{equipment}/documents/{document}', [EquipmentOperationsController::class, 'documentFile'])->whereNumber('document')->name('equipment.documents.file');
    Route::resource('equipment', EquipmentAssetController::class)->except(['destroy'])->parameters(['equipment' => 'equipment']);

    Route::get('site-expenses/mobile/create', [SiteExpenseController::class, 'mobile'])->name('site-expenses.mobile');
    Route::get('site-expenses/{site_expense}/receipts/{receipt}', [SiteExpenseController::class, 'receiptFile'])->name('site-expenses.receipt-file');
    foreach (['submit', 'approve', 'reject', 'retry'] as $action) {
        Route::post('site-expenses/{site_expense}/'.$action, [SiteExpenseController::class, $action])->name('site-expenses.'.$action);
    }
    Route::resource('site-expenses', SiteExpenseController::class);

    // Users
    Route::get('users/employee-search', [UserController::class, 'employeeSearch'])->name('users.employee-search');
    Route::get('users/{user}/workspace/{panel}', [UserWorkspaceController::class, 'panel'])->name('users.workspace.panel');
    Route::post('users/{user}/workspace/{panel}', [UserWorkspaceController::class, 'save'])->name('users.workspace.save');
    Route::resource('users', UserController::class);

    // Roles - static routes must be registered before roles/{role}.
    Route::get('roles/permission-matrix', [PermissionMatrixController::class, 'index'])->name('roles.permission-matrix');
    Route::put('roles/permission-matrix', [PermissionMatrixController::class, 'update'])->name('roles.permission-matrix.update');
    Route::get('roles/hierarchy', [RoleHierarchyController::class, 'index'])->name('roles.hierarchy');
    Route::get('roles/assign-users', [RoleController::class, 'assignUsers'])->name('roles.assign-users');
    Route::post('roles/assign-users', [RoleController::class, 'saveAssignedUsers'])->name('roles.assign-users.save');

    Route::get('roles/approval-workflows', [ApprovalWorkflowController::class, 'index'])->name('roles.approval-workflows.index');
    Route::get('roles/approval-workflows/create', [ApprovalWorkflowController::class, 'create'])->name('roles.approval-workflows.create');
    Route::post('roles/approval-workflows', [ApprovalWorkflowController::class, 'store'])->name('roles.approval-workflows.store');
    Route::get('roles/approval-workflows/{approval_workflow}/edit', [ApprovalWorkflowController::class, 'edit'])->name('roles.approval-workflows.edit');
    Route::put('roles/approval-workflows/{approval_workflow}', [ApprovalWorkflowController::class, 'update'])->name('roles.approval-workflows.update');
    Route::delete('roles/approval-workflows/{approval_workflow}', [ApprovalWorkflowController::class, 'destroy'])->name('roles.approval-workflows.destroy');

    Route::resource('roles', RoleController::class);

    // Activity Logs
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Master Setup
    Route::prefix('master')->name('master.')->group(function () {
        Route::get('company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile');
        Route::put('company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');
        Route::get('organization', [OrganizationStructureController::class, 'index'])->name('organization');

        Route::resource('branches', BranchController::class);
        Route::resource('departments', DepartmentController::class);
        Route::resource('designations', DesignationController::class);
        Route::resource('project-classifications', ProjectClassificationController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['project-classifications' => 'project_classification']);
        Route::get('projects/{project}/workspace/{panel}', [ProjectWorkspaceController::class, 'panel'])->name('projects.workspace.panel');
        // Project Budget / BOQ (Phase 1): planning versions and lines; Budget vs Actual reads the ledger, never writes it.
        Route::get('projects/{project}/budget', [ProjectBudgetController::class, 'show'])->name('projects.budget.show');
        Route::post('projects/{project}/budget', [ProjectBudgetController::class, 'store'])->name('projects.budget.store');
        Route::post('projects/{project}/budget/{budget}/lines', [ProjectBudgetController::class, 'storeLine'])->whereNumber('budget')->name('projects.budget.lines.store');
        Route::get('projects/{project}/budget/{budget}/lines/{line}/edit', [ProjectBudgetController::class, 'editLine'])->whereNumber(['budget', 'line'])->name('projects.budget.lines.edit');
        Route::put('projects/{project}/budget/{budget}/lines/{line}', [ProjectBudgetController::class, 'updateLine'])->whereNumber(['budget', 'line'])->name('projects.budget.lines.update');
        Route::post('projects/{project}/budget/{budget}/lines/{line}/copy', [ProjectBudgetController::class, 'copyLine'])->whereNumber(['budget', 'line'])->name('projects.budget.lines.copy');
        Route::delete('projects/{project}/budget/{budget}/lines/{line}', [ProjectBudgetController::class, 'destroyLine'])->whereNumber(['budget', 'line'])->name('projects.budget.lines.destroy');
        Route::post('projects/{project}/budget/{budget}/finalize', [ProjectBudgetController::class, 'finalize'])->whereNumber('budget')->name('projects.budget.finalize');
        Route::post('projects/{project}/budget/{budget}/revise', [ProjectBudgetController::class, 'revise'])->whereNumber('budget')->name('projects.budget.revise');
        Route::delete('projects/{project}/budget/{budget}', [ProjectBudgetController::class, 'destroy'])->whereNumber('budget')->name('projects.budget.destroy');
        Route::get('projects/{project}/budget/{budget}/export', [ProjectBudgetController::class, 'export'])->whereNumber('budget')->name('projects.budget.export');
        Route::get('projects/{project}/sites/create', [ProjectSiteController::class, 'createForProject'])->name('sites.project.create');
        Route::post('projects/{project}/sites', [ProjectSiteController::class, 'storeForProject'])->name('sites.project.store');
        Route::get('projects/{project}/sites/{site}/edit', [ProjectSiteController::class, 'editForProject'])->name('sites.project.edit');
        Route::put('projects/{project}/sites/{site}', [ProjectSiteController::class, 'updateForProject'])->name('sites.project.update');
        Route::resource('projects', ProjectController::class);
        Route::resource('sites', SiteController::class);
        Route::get('sites/{site}/workspace/{panel}', [SiteWorkspaceController::class, 'panel'])->name('sites.workspace.panel');
        Route::get('sites/{site}/expenses/create', [SiteWorkspaceController::class, 'createExpense'])->name('sites.expenses.create');
        Route::post('sites/{site}/expenses', [SiteWorkspaceController::class, 'storeExpense'])->name('sites.expenses.store');
        Route::resource('warehouses', WarehouseController::class);
        Route::get('warehouses/{warehouse}/workspace/{panel}', [InventoryWorkspaceController::class, 'warehouse'])->name('warehouses.workspace.panel');
        Route::resource('expense-categories', ExpenseCategoryController::class);
        Route::resource('payment-terms', PaymentTermController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['payment-terms' => 'payment_term']);
        Route::post('lookup-values', [LookupValueController::class, 'store'])->name('lookup-values.store');
        // Supplier connected workspace: related panels load and save inside the supplier context.
        Route::get('suppliers/{supplier}/workspace/{panel}', [SupplierWorkspaceController::class, 'panel'])->name('suppliers.workspace.panel');
        Route::post('suppliers/{supplier}/workspace/{panel}', [SupplierWorkspaceController::class, 'save'])->name('suppliers.workspace.save');
        Route::post('suppliers/{supplier}/workspace/{panel}/{record}/{action}', [SupplierWorkspaceController::class, 'action'])->whereNumber('record')->name('suppliers.workspace.action');
        Route::resource('suppliers', SupplierController::class);
        // Customer connected workspace: related panels load and save inside the customer context.
        Route::get('customers/{customer}/workspace/{panel}', [CustomerWorkspaceController::class, 'panel'])->name('customers.workspace.panel');
        Route::post('customers/{customer}/workspace/{panel}', [CustomerWorkspaceController::class, 'save'])->name('customers.workspace.save');
        Route::post('customers/{customer}/workspace/{panel}/{record}/{action}', [CustomerWorkspaceController::class, 'action'])->whereNumber('record')->name('customers.workspace.action');
        Route::post('customers/{customer}/contacts', [CustomerController::class, 'storeContact'])->name('customers.contacts.store');
        Route::delete('customers/{customer}/contacts/{contact}', [CustomerController::class, 'destroyContact'])->name('customers.contacts.destroy');
        Route::post('customers/{customer}/notes', [CustomerController::class, 'storeNote'])->name('customers.notes.store');
        Route::delete('customers/{customer}/notes/{note}', [CustomerController::class, 'destroyNote'])->name('customers.notes.destroy');
        Route::resource('customers', CustomerController::class);
    });

    // HR & Payroll (Phase 3)
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('dashboard', [HrDashboardController::class, 'index'])->name('dashboard');

        Route::get('employees/{employee}/workspace/{panel}', [EmployeeWorkspaceController::class, 'panel'])->name('employees.workspace.panel');
        Route::post('employees/{employee}/workspace/{panel}', [EmployeeWorkspaceController::class, 'save'])->name('employees.workspace.save');
        Route::post('employees/{employee}/workspace/{panel}/{record}/{action}', [EmployeeWorkspaceController::class, 'action'])->whereNumber('record')->name('employees.workspace.action');
        Route::resource('employees', EmployeeController::class);
        Route::post('leave-types', [LeaveTypeController::class, 'store'])->name('leave-types.store');
        Route::get('documents', [EmployeeDocumentController::class, 'index'])->name('documents.index');
        Route::get('documents/{document}/download', [EmployeeDocumentController::class, 'download'])->name('documents.download');
        Route::get('documents/{document}/view', [EmployeeDocumentController::class, 'view'])->name('documents.view');
        Route::resource('shifts', ShiftController::class)->except(['show']);

        // Location-validated mobile attendance (online): acts for the signed-in user's own linked employee.
        Route::get('attendance/mobile', [MobileAttendanceController::class, 'show'])->name('attendance.mobile');
        Route::post('attendance/mobile/locate', [MobileAttendanceController::class, 'locate'])->name('attendance.mobile.locate');
        Route::post('attendance/mobile/check-in', [MobileAttendanceController::class, 'checkIn'])->name('attendance.mobile.check-in');
        Route::post('attendance/mobile/check-out', [MobileAttendanceController::class, 'checkOut'])->name('attendance.mobile.check-out');
        Route::get('attendance/sheet/{employee}', [AttendanceController::class, 'sheet'])->whereNumber('employee')->name('attendance.sheet');
        // Monthly attendance entry (client request, December 2026): one employee, one month, every day on one screen; print; company rules.
        Route::get('attendance/monthly', [MonthlyAttendanceController::class, 'index'])->name('attendance.monthly');
        Route::put('attendance/monthly', [MonthlyAttendanceController::class, 'update'])->name('attendance.monthly.update');
        Route::get('attendance/monthly/print', [MonthlyAttendanceController::class, 'print'])->name('attendance.monthly.print');
        Route::get('attendance/monthly/rules', [MonthlyAttendanceController::class, 'rules'])->name('attendance.monthly.rules');
        Route::put('attendance/monthly/rules', [MonthlyAttendanceController::class, 'updateRules'])->name('attendance.monthly.rules.update');
        Route::post('attendance/monthly/rules/reset', [MonthlyAttendanceController::class, 'resetRules'])->name('attendance.monthly.rules.reset');
        Route::resource('attendance', AttendanceController::class)
            ->except(['show'])
            ->parameters(['attendance' => 'attendance_record']);

        Route::post('leaves/{leave_request}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
        Route::post('leaves/{leave_request}/reject', [LeaveRequestController::class, 'reject'])->name('leaves.reject');
        Route::get('leaves/{leave_request}/attachment', [LeaveRequestController::class, 'attachment'])->name('leaves.attachment');
        Route::resource('leaves', LeaveRequestController::class)->parameters(['leaves' => 'leave_request']);

        Route::post('overtime/{overtime_record}/approve', [OvertimeController::class, 'approve'])->name('overtime.approve');
        Route::resource('overtime', OvertimeController::class)
            ->except(['show'])
            ->parameters(['overtime' => 'overtime_record']);

        Route::resource('salary-structures', SalaryStructureController::class);

        // Attendance pay rules (December 2026): one company-wide rule set, Payroll view to read and Payroll edit to change.
        Route::get('payroll-rules', [PayrollRulesController::class, 'edit'])->name('payroll-rules');
        Route::put('payroll-rules', [PayrollRulesController::class, 'update'])->name('payroll-rules.update');
        Route::post('payroll-rules/reset', [PayrollRulesController::class, 'reset'])->name('payroll-rules.reset');
        Route::post('payroll/{payroll_run}/process', [PayrollRunController::class, 'process'])->name('payroll.process');
        Route::post('payroll/{payroll_run}/approve', [PayrollRunController::class, 'approve'])->name('payroll.approve');
        // Payroll → GL (Phase 1): Finance posts / retries and reverses; payslips render stored rows.
        Route::post('payroll/{payroll_run}/post', [PayrollRunController::class, 'post'])->name('payroll.post');
        Route::post('payroll/{payroll_run}/reverse', [PayrollRunController::class, 'reverse'])->name('payroll.reverse');
        Route::get('payroll/{payroll_run}/items/{item}/payslip', [PayrollRunController::class, 'payslip'])->whereNumber('item')->name('payroll.payslip');
        // Payroll Phase 2: salary settlement (Dr payroll payable, Cr bank / cash) and the generic bank transfer export.
        Route::post('payroll/{payroll_run}/settle', [PayrollRunController::class, 'settle'])->name('payroll.settle');
        Route::post('payroll/{payroll_run}/settlement/reverse', [PayrollRunController::class, 'reverseSettlement'])->name('payroll.settlement-reverse');
        Route::post('payroll/{payroll_run}/bank-export', [PayrollRunController::class, 'bankExport'])->name('payroll.bank-export');
        Route::get('payroll/{payroll_run}/bank-export/{export}', [PayrollRunController::class, 'bankExportDownload'])->whereNumber('export')->name('payroll.bank-export.download');
        Route::resource('payroll', PayrollRunController::class)->parameters(['payroll' => 'payroll_run']);

        Route::post('eosb/{end_of_service_record}/approve', [EndOfServiceController::class, 'approve'])->name('eosb.approve');
        Route::resource('eosb', EndOfServiceController::class)->parameters(['eosb' => 'end_of_service_record']);
    });

    // Accounting + VAT + ZATCA (Phase 4)
    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::get('dashboard', [AccountingDashboardController::class, 'index'])->name('dashboard');

        Route::resource('chart-of-accounts', ChartOfAccountController::class);

        Route::post('journal-entries/{journal_entry}/post', [JournalEntryController::class, 'post'])->name('journal-entries.post');
        Route::post('journal-entries/{journal_entry}/cancel', [JournalEntryController::class, 'cancel'])->name('journal-entries.cancel');
        Route::resource('journal-entries', JournalEntryController::class);

        Route::get('general-ledger', [GeneralLedgerController::class, 'index'])->name('general-ledger');

        Route::post('accounts-payable/{accounts_payable}/submit-approval', [SupplierBillApprovalController::class, 'submit'])->name('accounts-payable.submit-approval');
        Route::post('accounts-payable/{accounts_payable}/approval/approve', [SupplierBillApprovalController::class, 'approve'])->name('accounts-payable.runtime.approve');
        Route::post('accounts-payable/{accounts_payable}/approval/reject', [SupplierBillApprovalController::class, 'reject'])->name('accounts-payable.runtime.reject');
        Route::post('accounts-payable/{accounts_payable}/retry', [SupplierBillApprovalController::class, 'retry'])->name('accounts-payable.retry');
        Route::post('accounts-payable/{accounts_payable}/submit-approval', [SupplierBillApprovalController::class, 'submit'])->name('accounts-payable.submit-approval');
        Route::post('accounts-payable/{accounts_payable}/approval/approve', [SupplierBillApprovalController::class, 'approve'])->name('accounts-payable.runtime.approve');
        Route::post('accounts-payable/{accounts_payable}/approval/reject', [SupplierBillApprovalController::class, 'reject'])->name('accounts-payable.runtime.reject');
        Route::post('accounts-payable/{accounts_payable}/retry', [SupplierBillApprovalController::class, 'retry'])->name('accounts-payable.retry');
        Route::post('accounts-payable/{accounts_payable}/approve', [AccountsPayableController::class, 'approve'])->name('accounts-payable.approve');
        Route::post('accounts-payable/{accounts_payable}/reopen', [AccountsPayableController::class, 'reopen'])->name('accounts-payable.reopen');
        Route::get('accounts-payable/{accounts_payable}/payment', [AccountsPayableController::class, 'paymentForm'])->name('accounts-payable.payment');
        Route::post('accounts-payable/{accounts_payable}/payment', [AccountsPayableController::class, 'storePayment'])->name('accounts-payable.payment.store');
        Route::post('accounts-payable/suppliers/{supplier}/advances', [SupplierAdvanceController::class, 'store'])->name('accounts-payable.advances.store');
        Route::post('accounts-payable/suppliers/{supplier}/advances/{advance}/{kind}', [SupplierAdvanceController::class, 'settle'])->whereIn('kind', ['apply', 'refund'])->name('accounts-payable.advances.settle');
        Route::post('accounts-payable/suppliers/{supplier}/advances/{advance}/reverse', [SupplierAdvanceController::class, 'reverse'])->name('accounts-payable.advances.reverse');
        Route::post('accounts-payable/suppliers/{supplier}/advances/{advance}/movements/{movement}/reverse', [SupplierAdvanceController::class, 'reverseMovement'])->name('accounts-payable.advances.movements.reverse');
        Route::resource('accounts-payable', AccountsPayableController::class);

        // Customer credit / debit notes (AR correction documents; Accounts Receivable permissions by route suffix).
        Route::get('accounts-receivable/notes', [CustomerAdjustmentNoteController::class, 'index'])->name('accounts-receivable.notes.index');
        Route::get('accounts-receivable/notes/create', [CustomerAdjustmentNoteController::class, 'create'])->name('accounts-receivable.notes.create');
        Route::post('accounts-receivable/notes', [CustomerAdjustmentNoteController::class, 'store'])->name('accounts-receivable.notes.store');
        Route::get('accounts-receivable/notes/{note}', [CustomerAdjustmentNoteController::class, 'show'])->name('accounts-receivable.notes.show');
        Route::get('accounts-receivable/notes/{note}/edit', [CustomerAdjustmentNoteController::class, 'edit'])->name('accounts-receivable.notes.edit');
        Route::put('accounts-receivable/notes/{note}', [CustomerAdjustmentNoteController::class, 'update'])->name('accounts-receivable.notes.update');
        Route::post('accounts-receivable/notes/{note}/approve', [CustomerAdjustmentNoteController::class, 'approve'])->name('accounts-receivable.notes.approve');
        Route::get('accounts-receivable/notes/{note}/print', [CustomerAdjustmentNoteController::class, 'print'])->name('accounts-receivable.notes.print');
        // Customer credit resolution: register (view), apply credit (process), refund and reversals (approve).
        Route::get('accounts-receivable/credits', [CustomerCreditController::class, 'index'])->name('accounts-receivable.credits.index');
        Route::post('accounts-receivable/notes/{note}/credit/allocate', [CustomerCreditController::class, 'allocate'])->name('accounts-receivable.credits.allocate');
        Route::post('accounts-receivable/notes/{note}/credit/allocations/{allocation}/reverse', [CustomerCreditController::class, 'reverseAllocation'])->name('accounts-receivable.credits.allocations.reverse');
        Route::post('accounts-receivable/notes/{note}/credit/refund', [CustomerCreditController::class, 'refund'])->name('accounts-receivable.credits.refund');
        Route::post('accounts-receivable/notes/{note}/credit/refunds/{refund}/reverse', [CustomerCreditController::class, 'reverseRefund'])->name('accounts-receivable.credits.refunds.reverse');

        Route::post('accounts-receivable/{accounts_receivable}/approve', [AccountsReceivableController::class, 'approve'])->name('accounts-receivable.approve');
        Route::post('accounts-receivable/{accounts_receivable}/reopen', [AccountsReceivableController::class, 'reopen'])->name('accounts-receivable.reopen');
        Route::get('accounts-receivable/{accounts_receivable}/print', [AccountsReceivableController::class, 'print'])->name('accounts-receivable.print');
        Route::get('accounts-receivable/{accounts_receivable}/receipt', [AccountsReceivableController::class, 'receiptForm'])->name('accounts-receivable.receipt');
        Route::post('accounts-receivable/{accounts_receivable}/receipt', [AccountsReceivableController::class, 'storeReceipt'])->name('accounts-receivable.receipt.store');
        Route::resource('accounts-receivable', AccountsReceivableController::class);

        Route::get('vat', [VatController::class, 'index'])->name('vat.index');
        Route::get('vat/{vat}', [VatController::class, 'show'])->name('vat.show');
        Route::post('vat/{vat}/recalculate', [VatController::class, 'recalculate'])->name('vat.recalculate');
        Route::post('vat/{vat}/finalize', [VatController::class, 'finalize'])->name('vat.finalize');

        // ZATCA e-invoicing Phase 2: register, settings / onboarding (edit), record actions (post / retry / export).
        Route::get('zatca', [ZatcaInvoiceController::class, 'index'])->name('zatca.index');
        Route::get('zatca/settings', [ZatcaSettingsController::class, 'index'])->name('zatca.settings.index');
        Route::post('zatca/settings', [ZatcaSettingsController::class, 'store'])->name('zatca.settings.store');
        Route::post('zatca/settings/{unit}/csr', [ZatcaSettingsController::class, 'csr'])->name('zatca.settings.csr');
        Route::post('zatca/settings/{unit}/compliance', [ZatcaSettingsController::class, 'compliance'])->name('zatca.settings.compliance');
        Route::post('zatca/settings/{unit}/checks', [ZatcaSettingsController::class, 'checks'])->name('zatca.settings.checks');
        Route::post('zatca/settings/{unit}/production', [ZatcaSettingsController::class, 'production'])->name('zatca.settings.production');
        Route::post('zatca/settings/{unit}/revoke', [ZatcaSettingsController::class, 'revoke'])->name('zatca.settings.revoke');
        Route::get('zatca/{zatca}', [ZatcaInvoiceController::class, 'show'])->name('zatca.show');
        Route::get('zatca/{zatca}/xml/{kind}', [ZatcaInvoiceController::class, 'xml'])->name('zatca.xml');
        Route::post('zatca/{zatca}/generate', [ZatcaInvoiceController::class, 'generate'])->name('zatca.generate');
        Route::post('zatca/{zatca}/submit', [ZatcaInvoiceController::class, 'submit'])->name('zatca.submit');
        Route::post('zatca/{zatca}/retry', [ZatcaInvoiceController::class, 'retry'])->name('zatca.retry');
        Route::post('zatca/{zatca}/regenerate', [ZatcaInvoiceController::class, 'regenerate'])->name('zatca.regenerate');

        // Report routes are static, so they must be registered before any wildcard.
        Route::get('reports', [FinancialReportController::class, 'index'])->name('reports.index');
        Route::get('reports/balance-sheet', [FinancialReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
        Route::get('reports/profit-loss', [FinancialReportController::class, 'profitLoss'])->name('reports.profit-loss');
        Route::get('reports/trial-balance', [FinancialReportController::class, 'trialBalance'])->name('reports.trial-balance');
        Route::get('reports/cash-flow', [FinancialReportController::class, 'cashFlow'])->name('reports.cash-flow');
        Route::get('reports/vat-report', [FinancialReportController::class, 'vatReport'])->name('reports.vat-report');
        Route::get('reports/project-cost-report', [FinancialReportController::class, 'projectCostReport'])->name('reports.project-cost-report');

        Route::resource('cost-centers', CostCenterController::class);
        Route::resource('posting-rules', AutoPostingRuleController::class)->parameters(['posting-rules' => 'posting_rule']);
    });

    // Inventory & Warehouse (Phase 6)
    // Marketing: leads → visits → follow-up → manager report (NR-16).
    Route::prefix('marketing')->name('marketing.')->group(function () {
        Route::get('report', [MarketingReportController::class, 'index'])->name('report');
        Route::resource('leads', MarketingLeadController::class);
        Route::post('leads/{lead}/visits', [MarketingLeadController::class, 'storeVisit'])->name('leads.visits.store');
        Route::post('leads/{lead}/convert', [MarketingLeadController::class, 'convert'])->name('leads.convert');
    });

    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('dashboard', [InventoryDashboardController::class, 'index'])->name('dashboard');

        Route::resource('items', ItemController::class);
        Route::get('items/{item}/workspace/{panel}', [InventoryWorkspaceController::class, 'item'])->name('items.workspace.panel');
        Route::resource('categories', ItemCategoryController::class)->except(['show'])->parameters(['categories' => 'category']);
        Route::resource('units', UnitController::class)->except(['show']);

        Route::get('stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('stock-ledger', [StockLedgerController::class, 'index'])->name('stock-ledger');

        // Report routes are static, so they are registered before any wildcard.
        Route::get('reports', [InventoryReportController::class, 'index'])->name('reports.index');
        Route::get('reports/stock-valuation', [InventoryReportController::class, 'stockValuation'])->name('reports.stock-valuation');
        Route::get('reports/low-stock', [InventoryReportController::class, 'lowStock'])->name('reports.low-stock');
        Route::get('reports/project-consumption', [InventoryReportController::class, 'projectConsumption'])->name('reports.project-consumption');
        Route::get('reports/movement', [InventoryReportController::class, 'movement'])->name('reports.movement');

        Route::post('purchase-requests/{purchase_request}/approve', [PurchaseRequestController::class, 'approve'])->name('purchase-requests.approve');
        Route::post('purchase-requests/{purchase_request}/submit-approval', [PurchaseRequestController::class, 'submitApproval'])->name('purchase-requests.submit-approval');
        Route::post('purchase-requests/{purchase_request}/reject', [PurchaseRequestController::class, 'reject'])->name('purchase-requests.reject');
        Route::resource('purchase-requests', PurchaseRequestController::class);

        Route::post('purchase-orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
        Route::post('purchase-orders/{purchase_order}/attachments', [PurchaseOrderController::class, 'storeAttachment'])->name('purchase-orders.attachments.store');
        Route::get('purchase-orders/{purchase_order}/attachments/{attachment}', [PurchaseOrderController::class, 'downloadAttachment'])->name('purchase-orders.attachments.download');
        Route::delete('purchase-orders/{purchase_order}/attachments/{attachment}', [PurchaseOrderController::class, 'destroyAttachment'])->name('purchase-orders.attachments.destroy');
        // Purchase Order document workspace: paged read-only sections (receipts, billing, accounting, activity).
        Route::get('purchase-orders/{purchase_order}/workspace/{panel}', [PurchaseOrderWorkspaceController::class, 'panel'])->name('purchase-orders.workspace.panel');
        Route::resource('purchase-orders', PurchaseOrderController::class);

        Route::post('goods-receipts/{goods_receipt}/post-stock', [GoodsReceiptController::class, 'postStock'])->name('goods-receipts.post-stock');
        Route::resource('goods-receipts', GoodsReceiptController::class);

        Route::post('stock-issues/{stock_issue}/post', [StockIssueController::class, 'post'])->name('stock-issues.post');
        Route::resource('stock-issues', StockIssueController::class);

        Route::post('stock-transfers/{stock_transfer}/dispatch', [StockTransferController::class, 'dispatch'])->name('stock-transfers.dispatch');
        Route::post('stock-transfers/{stock_transfer}/receive', [StockTransferController::class, 'receive'])->name('stock-transfers.receive');
        Route::resource('stock-transfers', StockTransferController::class);

        Route::post('stock-adjustments/{stock_adjustment}/approve', [StockAdjustmentController::class, 'approve'])->name('stock-adjustments.approve');
        Route::post('stock-adjustments/{stock_adjustment}/post', [StockAdjustmentController::class, 'post'])->name('stock-adjustments.post');
        Route::resource('stock-adjustments', StockAdjustmentController::class);
    });

    // Future modules (Phase 5, 7+) render a Coming Soon page.
    Route::get('coming-soon/{module}', function (string $module) {
        // Use the sidebar's own label so the page title translates through the same dictionary key
        // (a title-cased slug such as "Hr Reports" has no translation and would stay English in Arabic).
        $labels = [
            'inventory-reports' => 'Inventory Reports', 'hr-reports' => 'HR Reports', 'project-reports' => 'Project Reports',
            'settings' => 'System Settings', 'materials' => 'Materials', 'stock-in' => 'Stock In', 'stock-out' => 'Stock Out',
            'stock-transfers' => 'Stock Transfers', 'low-stock-alerts' => 'Low Stock Alerts',
        ];

        return view('admin.coming-soon', [
            'module' => $labels[$module] ?? (string) Str::of($module)->replace('-', ' ')->title()->replace('Zatca', 'ZATCA'),
        ]);
    })->where('module', '[a-z0-9\-]+')->name('coming-soon');
});
