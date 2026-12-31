<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /** @var array<string, string> */
    private const MODULES = [
        'dashboard' => 'Dashboard',
        'users' => 'Users',
        'roles' => 'Roles',
        'activity-logs' => 'Activity Logs',
        'my-approvals' => 'Purchase Requests',
        'site-expenses' => 'Site Expenses',
        'equipment' => 'Equipment',
        'master.company-profile' => 'Company Profile',
        'master.organization' => 'Departments',
        'master.branches' => 'Branches',
        'master.departments' => 'Departments',
        'master.designations' => 'Designations',
        'reports.projects' => 'Projects',
        'master.projects' => 'Projects',
        'master.project-classifications' => 'Projects',
        'master.sites' => 'Sites',
        'master.warehouses' => 'Warehouses',
        'master.expense-categories' => 'Expense Categories',
        'master.suppliers' => 'Suppliers',
        'master.payment-terms' => 'Suppliers',
        // Any signed-in user may reach the shared dropdown endpoint; the controller checks the list's own module.
        'master.lookup-values' => 'Dashboard',
        'master.customers' => 'Customers',
        'reports.hr' => 'HR',
        'hr.dashboard' => 'HR',
        'hr.employees' => 'HR',
        'hr.documents' => 'HR',
        'hr.shifts' => 'HR',
        'hr.leave-types' => 'HR',
        'hr.attendance' => 'Attendance',
        'hr.leaves' => 'HR',
        'hr.overtime' => 'Payroll',
        'hr.salary-structures' => 'Payroll',
        'hr.payroll' => 'Payroll',
        'hr.payroll-rules' => 'Payroll',
        'hr.eosb' => 'Payroll',
        'accounting.dashboard' => 'Accounting Dashboard',
        'accounting.chart-of-accounts' => 'Chart of Accounts',
        'accounting.journal-entries' => 'Journal Entries',
        'accounting.general-ledger' => 'General Ledger',
        'accounting.accounts-payable' => 'Accounts Payable',
        'accounting.accounts-receivable' => 'Accounts Receivable',
        'accounting.vat' => 'VAT Management',
        'accounting.zatca' => 'ZATCA Invoicing',
        'accounting.reports' => 'Financial Reports',
        'accounting.cost-centers' => 'Cost Centers',
        'accounting.posting-rules' => 'Auto Posting Rules',
        'inventory.dashboard' => 'Inventory Dashboard',
        'inventory.items' => 'Items',
        'inventory.categories' => 'Item Categories',
        'inventory.units' => 'Units',
        'inventory.stock' => 'Warehouse Stock',
        'inventory.stock-ledger' => 'Stock Ledger',
        'inventory.reports' => 'Inventory Reports',
        'inventory.purchase-requests' => 'Purchase Requests',
        'inventory.purchase-orders' => 'Purchase Orders',
        'inventory.goods-receipts' => 'Goods Receipts',
        'inventory.stock-issues' => 'Stock Issues',
        'inventory.stock-transfers' => 'Stock Transfers',
        'inventory.stock-adjustments' => 'Stock Adjustments',
        'marketing' => 'Marketing',
    ];

    /**
     * Pages that combine several masters open for anyone who may view at
     * least one of them (the page itself only shows what the user may see).
     *
     * @var array<string, array<int, string>>
     */
    public const ANY_OF = [
        'my-approvals.index' => ['Purchase Requests', 'Site Expenses', 'Accounts Payable'],
        'master.organization' => ['Branches', 'Departments', 'Designations'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $routeName = (string) $request->route()?->getName();
        $name = str($routeName)->after('admin.')->toString();

        if ($routeName === 'admin.users.employee-search') {
            abort_unless($request->user()?->hasPermission('Users', 'create') || $request->user()?->hasPermission('Users', 'edit'), 403);

            return $next($request);
        }

        if (str_starts_with($routeName, 'admin.accounting.accounts-payable.')) {
            abort_unless($request->user()?->hasPermission('Accounts Payable', 'view'), 403);
            if ($routeName === 'admin.accounting.accounts-payable.submit-approval') {
                abort_unless($request->user()->hasPermission('Accounts Payable', 'edit') || $request->user()->hasPermission('Accounts Payable', 'create'), 403);

                return $next($request);
            }
        }

        if (str_starts_with($routeName, 'admin.mobile-sync.')) {
            // Each sync endpoint carries the permission of the action it replays; the page, session and
            // reference endpoints open for anyone holding either mobile capability.
            $user = $request->user();
            $allowed = match ($routeName) {
                'admin.mobile-sync.attendance' => $user?->hasPermission('Attendance', 'mobile'),
                'admin.mobile-sync.site-expenses' => $user?->hasPermission('Site Expenses', 'create'),
                default => $user?->hasPermission('Attendance', 'mobile') || $user?->hasPermission('Site Expenses', 'create'),
            };
            abort_unless($allowed, 403, 'You do not have permission to perform this action.');

            return $next($request);
        }
        if (in_array($routeName, ['admin.site-expenses.submit', 'admin.site-expenses.edit', 'admin.site-expenses.update'], true)) {
            $user = $request->user();
            abort_unless($user && $user->hasPermission('Site Expenses', 'view')
                && ($user->hasPermission('Site Expenses', 'create') || $user->hasPermission('Site Expenses', 'edit')), 403);

            return $next($request);
        }
        if (str_starts_with($routeName, 'admin.site-expenses.')) {
            abort_unless($request->user()?->hasPermission('Site Expenses', 'view'), 403);
        }

        if ($routeName === 'admin.inventory.purchase-requests.submit-approval') {
            $user = $request->user();
            abort_unless($user && $user->hasPermission('Purchase Requests', 'view')
                && ($user->hasPermission('Purchase Requests', 'create') || $user->hasPermission('Purchase Requests', 'edit')), 403);

            // Runtime checks original requester/edit authority, source scope and state.
            return $next($request);
        }

        // Shared catalogue writes are authorized against the requested list's
        // module by LookupValueController, not the unrelated Dashboard module.
        if ($routeName === 'admin.master.lookup-values.store') {
            return $next($request);
        }

        if (isset(self::ANY_OF[$name])) {
            abort_unless(
                $request->user() && self::canViewAnyOf($request->user(), self::ANY_OF[$name]),
                403,
                'You do not have permission to perform this action.'
            );

            return $next($request);
        }

        [$module, $action] = self::permissionForRoute($routeName, $request->route('module'));

        abort_unless($module && $request->user()?->hasPermission($module, $action), 403, 'You do not have permission to perform this action.');

        return $next($request);
    }

    /**
     * @param  array<int, string>  $modules
     */
    public static function canViewAnyOf(User $user, array $modules): bool
    {
        foreach ($modules as $module) {
            if ($user->hasPermission($module, 'view')) {
                return true;
            }
        }

        return false;
    }

    /** @return array{0: ?string, 1: string} */
    public static function permissionForRoute(string $routeName, ?string $comingSoonModule = null): array
    {
        if (str_starts_with($routeName, 'admin.accounting.accounts-payable.advances.')) {
            return ['Accounts Payable', 'approve']; // Service also requires process and view.
        }
        if (in_array($routeName, ['admin.hr.payroll.reverse', 'admin.hr.payroll.settle', 'admin.hr.payroll.settlement-reverse'], true)) {
            // Finance corrections and salary settlement: the controller also requires Payroll approve
            // (reversals) and the Accounts Payable "record payment" right (settlement).
            return ['Payroll', 'post'];
        }
        if (str_starts_with($routeName, 'admin.hr.payroll-rules')) {
            // Attendance pay rules: anyone with Payroll view may read them; changing or restoring them needs Payroll edit.
            return ['Payroll', $routeName === 'admin.hr.payroll-rules' ? 'view' : 'edit'];
        }
        if (str_starts_with($routeName, 'admin.hr.payroll.bank-export')) {
            return ['Payroll', 'export'];
        }
        if (str_starts_with($routeName, 'admin.hr.attendance.monthly')) {
            // Monthly attendance entry and its rules: anyone with Attendance view may open the month and print it;
            // saving a month or changing / restoring the rules needs Attendance edit.
            return ['Attendance', in_array($routeName, ['admin.hr.attendance.monthly', 'admin.hr.attendance.monthly.print', 'admin.hr.attendance.monthly.rules'], true) ? 'view' : 'edit'];
        }
        if (str_starts_with($routeName, 'admin.hr.attendance.mobile')) {
            return ['Attendance', 'mobile'];
        }
        if ($routeName === 'admin.mobile-sync.attendance') {
            return ['Attendance', 'mobile'];
        }
        if ($routeName === 'admin.mobile-sync.site-expenses') {
            return ['Site Expenses', 'create'];
        }
        if (str_starts_with($routeName, 'admin.accounting.accounts-receivable.credits.')) {
            // Customer credit resolution: view (register), process (apply credit to an invoice), approve (refund, reversals).
            return ['Accounts Receivable', match (str($routeName)->afterLast('.')->toString()) {
                'allocate' => 'process',
                'refund', 'reverse' => 'approve',
                default => 'view',
            }];
        }
        if (str_starts_with($routeName, 'admin.accounting.zatca.')) {
            // ZATCA: view (register, record, response), edit (settings and onboarding incl. credentials), post (generate,
            // stamp + submit, regenerate), retry (resubmit the same document), export (private XML downloads).
            $action = str($routeName)->afterLast('.')->toString();

            return ['ZATCA Invoicing', match (true) {
                str_starts_with($routeName, 'admin.accounting.zatca.settings') => 'edit',
                in_array($action, ['generate', 'submit', 'regenerate'], true) => 'post',
                $action === 'retry' => 'retry',
                $action === 'xml' => 'export',
                default => 'view',
            }];
        }
        if (str_starts_with($routeName, 'admin.equipment.timesheet-rules')) {
            // Rental timesheet rules: anyone with Equipment view may read them; changing or restoring them needs Equipment edit.
            return ['Equipment', $routeName === 'admin.equipment.timesheet-rules' ? 'view' : 'edit'];
        }
        if (str_starts_with($routeName, 'admin.equipment.')) {
            // Equipment: view (register, workspace, private files, timesheet print), create (asset, fuel, maintenance, documents,
            // rental contract, timesheet), edit (asset, complete / cancel maintenance, timesheet hours), process (assign / release),
            // approve (timesheet approve / reopen), post (accounting, customer invoice from a timesheet), export (CSV).
            return ['Equipment', match (str($routeName)->afterLast('.')->toString()) {
                'index', 'show', 'file', 'print' => 'view',
                'create', 'store' => 'create',
                'edit', 'update', 'complete', 'cancel' => 'edit',
                'approve', 'reopen' => 'approve',
                'invoice' => 'post',
                'assign', 'release' => 'process',
                'post' => 'post',
                'export' => 'export',
                default => 'view',
            }];
        }
        if (str_starts_with($routeName, 'admin.master.projects.budget.')) {
            // Budget / BOQ: view to read, edit for draft lines, approve to Set as Current / revise,
            // delete for a draft version, export for the CSV (the controller also needs Financial Reports view).
            return ['Projects', match (str($routeName)->afterLast('.')->toString()) {
                'show' => 'view',
                'finalize', 'revise' => 'approve',
                'export' => 'export',
                'destroy' => str_contains($routeName, '.lines.') ? 'edit' : 'delete',
                default => 'edit',
            }];
        }
        if (str_starts_with($routeName, 'admin.users.workspace.')) {
            return ['Users', str_ends_with($routeName, '.save') ? 'edit' : 'view'];
        }
        if (str_starts_with($routeName, 'admin.master.sites.expenses.')) {
            return ['Sites', 'view'];
        }
        if (str_starts_with($routeName, 'admin.hr.employees.workspace.')) {
            // The workspace controller ALSO enforces each child module/action.
            return ['HR', 'edit'];
        }
        if (preg_match('/^admin\.master\.(suppliers|customers)\.workspace\.(panel|save|action)$/', $routeName, $matches)) {
            // Reading a panel needs the parent's view right; writing through one needs its edit right.
            // The workspace controller ALSO enforces each panel's own module/action.
            return [$matches[1] === 'suppliers' ? 'Suppliers' : 'Customers', $matches[2] === 'panel' ? 'view' : 'edit'];
        }
        if ($routeName === 'admin.inventory.purchase-orders.workspace.panel') {
            // Reading a section of the PO document workspace needs the order's view right;
            // the workspace controller ALSO enforces each section's own module.
            return ['Purchase Orders', 'view'];
        }
        if ($routeName === 'admin.users.employee-search') {
            return ['Users', 'create'];
        }
        $name = str($routeName)->after('admin.')->toString();

        if ($name === 'coming-soon') {
            return [match ($comingSoonModule) {
                'project-dashboard', 'project-reports' => 'Projects',
                'equipment' => 'Equipment',
                'inventory-reports' => 'Inventory Reports',
                'hr-reports' => 'HR',
                'settings' => 'Settings',
                default => 'Dashboard',
            }, 'view'];
        }

        $module = collect(self::MODULES)
            ->sortKeysDesc()
            ->first(fn (string $value, string $prefix) => $name === $prefix || str_starts_with($name, $prefix.'.'));

        $suffix = str($name)->afterLast('.')->toString();
        $action = match ($suffix) {
            'create', 'store' => 'create',
            'edit', 'update', 'cancel', 'convert' => 'edit',
            'destroy' => 'delete',
            'approve', 'finalize', 'reopen' => 'approve',
            'reject' => 'reject',
            'post', 'post-stock' => 'post',
            'process', 'payment', 'receipt', 'save', 'recalculate' => 'process',
            'receive' => 'receive',
            'dispatch' => 'transfer',
            'retry' => 'retry',
            default => 'view',
        };

        if (str_ends_with($name, '.payment.store') || str_ends_with($name, '.receipt.store')) {
            $action = 'process';
        }

        return [$module, $action];
    }
}
