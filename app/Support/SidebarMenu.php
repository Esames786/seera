<?php

namespace App\Support;

use App\Http\Middleware\EnsureUserHasPermission;
use App\Models\JournalEntry;
use App\Models\LeaveRequest;
use App\Models\MarketingLead;
use App\Models\PurchaseRequest;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\Schema;

/**
 * Builds the grouped admin sidebar.
 *
 * Each group is collapsible; a group containing the active route is forced
 * open on render so deep links always reveal where you are.
 */
class SidebarMenu
{
    /**
     * @return array<int, array{key: string, label: string, items: array<int, array<string, mixed>>}>
     */
    public static function groups(): array
    {
        $badges = static::badges();

        $groups = [
            [
                'key' => 'main',
                'label' => 'Main',
                'items' => [
                    static::link('admin.dashboard', 'admin.dashboard', '📊', 'Dashboard'),
                    static::anyLink('admin.my-approvals.index', ['admin.my-approvals.*'], '✅', 'My Approvals', ['Purchase Requests', 'Site Expenses', 'Accounts Payable']),
                    static::mobileSync(),
                ],
            ],
            [
                'key' => 'administration',
                'label' => 'Administration',
                'items' => [
                    static::link('admin.users.index', 'admin.users.*', '👥', 'Users'),
                    static::link('admin.roles.index', ['admin.roles.index', 'admin.roles.create', 'admin.roles.show', 'admin.roles.edit'], '🛡️', 'Roles'),
                    static::link('admin.roles.permission-matrix', 'admin.roles.permission-matrix', '✅', 'Permission Matrix'),
                    static::link('admin.roles.hierarchy', 'admin.roles.hierarchy', '🌳', 'Role Hierarchy'),
                    static::link('admin.roles.assign-users', 'admin.roles.assign-users*', '🔗', 'Assign Users'),
                    static::link('admin.roles.approval-workflows.index', 'admin.roles.approval-workflows.*', '🔁', 'Approval Workflows'),
                    static::link('admin.activity-logs.index', 'admin.activity-logs.*', '🧾', 'Activity Logs'),
                ],
            ],
            [
                'key' => 'master-setup',
                'label' => 'Master Setup',
                'items' => [
                    static::link('admin.master.company-profile', 'admin.master.company-profile', '🏢', 'Company Profile'),
                    // Branches, departments and designations are created inline from the
                    // user/employee forms; one hub entry replaces three menu items (CR-10).
                    static::anyLink(
                        'admin.master.organization',
                        ['admin.master.organization', 'admin.master.branches.*', 'admin.master.departments.*', 'admin.master.designations.*'],
                        '🏬',
                        'Organization Structure',
                        EnsureUserHasPermission::ANY_OF['master.organization']
                    ),
                    static::link('admin.master.projects.index', 'admin.master.projects.*', '🏗️', 'Projects'),
                    static::link('admin.master.sites.index', 'admin.master.sites.*', '📍', 'Locations'),
                    static::link('admin.master.warehouses.index', 'admin.master.warehouses.*', '🏭', 'Warehouses'),
                    static::link('admin.master.expense-categories.index', 'admin.master.expense-categories.*', '🏷️', 'Expense Categories'),
                    static::link('admin.master.suppliers.index', 'admin.master.suppliers.*', '🚚', 'Suppliers'),
                    static::link('admin.master.customers.index', 'admin.master.customers.*', '🤝', 'Customers'),
                ],
            ],
            [
                'key' => 'operations',
                'label' => 'Operations',
                'items' => [
                    static::link('admin.hr.dashboard', 'admin.hr.dashboard', '📋', 'HR Dashboard'),
                    static::link('admin.hr.employees.index', 'admin.hr.employees.*', '👷', 'Employees'),
                    static::link('admin.site-expenses.index', 'admin.site-expenses.*', '📊', 'Site Expenses'),
                    static::link('admin.equipment.index', 'admin.equipment.*', '🚜', 'Equipment & Vehicles'),
                    static::link('admin.equipment.timesheets.index', 'admin.equipment.timesheets.*', '🗓️', 'Rental Timesheets'),
                ],
            ],
            [
                'key' => 'hr-registers',
                'label' => 'HR Registers & Approvals',
                'items' => [
                    static::link('admin.hr.documents.index', 'admin.hr.documents.*', '🪪', 'Documents / IQAMA'),
                    static::link('admin.hr.shifts.index', 'admin.hr.shifts.*', '🔄', 'Shifts'),
                    static::link('admin.hr.attendance.index', 'admin.hr.attendance.*', '🕒', 'Attendance'),
                    static::link('admin.hr.leaves.index', 'admin.hr.leaves.*', '🌴', 'Leaves', badge: $badges['leaves']),
                    static::link('admin.hr.overtime.index', 'admin.hr.overtime.*', '⏱️', 'Overtime'),
                    static::link('admin.hr.salary-structures.index', 'admin.hr.salary-structures.*', '🧮', 'Salary Structures'),
                    static::link('admin.hr.payroll.index', 'admin.hr.payroll.*', '💵', 'Payroll'),
                    static::link('admin.hr.payroll-rules', 'admin.hr.payroll-rules*', '⚖️', 'Pay Rules'),
                    static::link('admin.hr.eosb.index', 'admin.hr.eosb.*', '📄', 'End of Service'),
                ],
            ],
            [
                'key' => 'finance',
                'label' => 'Finance',
                'items' => [
                    static::link('admin.accounting.dashboard', 'admin.accounting.dashboard', '📊', 'Accounting Dashboard'),
                    static::link('admin.accounting.chart-of-accounts.index', 'admin.accounting.chart-of-accounts.*', '📒', 'Chart of Accounts'),
                    static::link('admin.accounting.journal-entries.index', 'admin.accounting.journal-entries.*', '📓', 'Journal Entries', badge: $badges['journals']),
                    static::link('admin.accounting.general-ledger', 'admin.accounting.general-ledger', '📚', 'General Ledger'),
                    static::link('admin.accounting.accounts-payable.index', 'admin.accounting.accounts-payable.*', '📤', 'Accounts Payable'),
                    static::link('admin.accounting.accounts-receivable.index', 'admin.accounting.accounts-receivable.*', '📥', 'Accounts Receivable'),
                    static::link('admin.accounting.accounts-receivable.notes.index', 'admin.accounting.accounts-receivable.notes.*', '↩️', 'Credit / Debit Notes'),
                    static::link('admin.accounting.accounts-receivable.credits.index', 'admin.accounting.accounts-receivable.credits.*', '💳', 'Customer Credits'),
                    static::link('admin.accounting.vat.index', 'admin.accounting.vat.*', '🧮', 'VAT Management'),
                    static::link('admin.accounting.zatca.index', 'admin.accounting.zatca.*', '🧾', 'ZATCA E-Invoicing'),
                    static::link('admin.accounting.cost-centers.index', 'admin.accounting.cost-centers.*', '🎯', 'Cost Centers'),
                    static::link('admin.accounting.posting-rules.index', 'admin.accounting.posting-rules.*', '⚙️', 'Automatic Posting Rules'),
                ],
            ],
            static::inventoryGroup($badges),
            [
                // Leads → visits → follow-up → manager report (client change request NR-16).
                'key' => 'marketing',
                'label' => 'Marketing',
                'items' => [
                    static::link('admin.marketing.leads.index', 'admin.marketing.leads.*', '📣', 'Leads & Visits', badge: $badges['followUps']),
                    static::link('admin.marketing.report', 'admin.marketing.report', '🗒️', 'Visit Report'),
                ],
            ],
            [
                'key' => 'reports',
                'label' => 'Reports',
                'items' => array_values(array_filter([
                    static::link('admin.accounting.reports.index', 'admin.accounting.reports.*', '📈', 'Accounting Reports'),
                    static::routeExists('admin.inventory.reports.index')
                        ? static::link('admin.inventory.reports.index', 'admin.inventory.reports.*', '📦', 'Inventory Reports')
                        : static::soon('inventory-reports', '📦', 'Inventory Reports'),
                    static::link('admin.reports.hr.index', 'admin.reports.hr.*', '🧾', 'HR Reports'),
                    static::link('admin.reports.projects.index', 'admin.reports.projects.*', '🏗️', 'Project Reports'),
                ])),
            ],
            [
                'key' => 'settings',
                'label' => 'Settings',
                'items' => [
                    static::soon('settings', '⚙️', 'System Settings'),
                ],
            ],
        ];

        foreach ($groups as &$group) {
            $group['items'] = array_values(array_filter($group['items']));
        }

        return array_values(array_filter($groups, fn ($group) => $group && $group['items'] !== []));
    }

    /**
     * Inventory becomes live links once the Phase 6 routes are registered.
     */
    private static function inventoryGroup(array $badges): array
    {
        if (! static::routeExists('admin.inventory.dashboard')) {
            return [
                'key' => 'inventory',
                'label' => 'Inventory',
                'items' => [
                    static::soon('materials', '📦', 'Materials'),
                    static::soon('stock-in', '📩', 'Stock In'),
                    static::soon('stock-out', '📨', 'Stock Out'),
                    static::soon('stock-transfers', '🔀', 'Stock Transfers'),
                    static::soon('low-stock-alerts', '🚨', 'Low Stock Alerts'),
                ],
            ];
        }

        return [
            'key' => 'inventory',
            'label' => 'Inventory',
            'items' => [
                static::link('admin.inventory.dashboard', 'admin.inventory.dashboard', '📊', 'Inventory Dashboard'),
                static::link('admin.inventory.items.index', 'admin.inventory.items.*', '📦', 'Materials / Items'),
                static::link('admin.inventory.categories.index', 'admin.inventory.categories.*', '🗂️', 'Item Categories'),
                static::link('admin.inventory.units.index', 'admin.inventory.units.*', '📏', 'Units'),
                static::link('admin.inventory.stock.index', 'admin.inventory.stock.*', '🏬', 'Stock On Hand', badge: $badges['lowStock']),
                static::link('admin.inventory.purchase-requests.index', 'admin.inventory.purchase-requests.*', '📝', 'Purchase Requests', badge: $badges['purchaseRequests']),
                static::link('admin.inventory.purchase-orders.index', 'admin.inventory.purchase-orders.*', '🧾', 'Purchase Orders'),
                static::link('admin.inventory.goods-receipts.index', 'admin.inventory.goods-receipts.*', '📩', 'Goods Receipt Notes'),
                static::link('admin.inventory.stock-issues.index', 'admin.inventory.stock-issues.*', '📨', 'Stock Issues'),
                static::link('admin.inventory.stock-transfers.index', 'admin.inventory.stock-transfers.*', '🔀', 'Stock Transfers'),
                static::link('admin.inventory.stock-adjustments.index', 'admin.inventory.stock-adjustments.*', '⚖️', 'Stock Adjustments'),
                static::link('admin.inventory.stock-ledger', 'admin.inventory.stock-ledger', '📚', 'Stock Ledger'),
                static::link('admin.inventory.reports.index', 'admin.inventory.reports.*', '📈', 'Inventory Reports'),
            ],
        ];
    }

    /**
     * @param  string|array<int, string>  $pattern
     * @return array<string, mixed>
     */
    private static function link(string $route, string|array $pattern, string $icon, string $label, ?int $badge = null): ?array
    {
        [$module] = EnsureUserHasPermission::permissionForRoute($route);
        if (auth()->check() && (! $module || ! auth()->user()->hasPermission($module, 'view'))) {
            return null;
        }

        $patterns = (array) $pattern;

        return [
            'url' => route($route),
            'active' => request()->routeIs(...$patterns),
            'icon' => $icon,
            'label' => $label,
            'soon' => false,
            'badge' => $badge > 0 ? $badge : null,
        ];
    }

    /**
     * A link that opens for anyone who may view at least one of the given
     * modules; the page itself shows only what the user may see.
     *
     * @param  array<int, string>  $pattern
     * @param  array<int, string>  $modules
     * @return array<string, mixed>
     */
    private static function anyLink(string $route, array $pattern, string $icon, string $label, array $modules): ?array
    {
        if (auth()->check() && ! EnsureUserHasPermission::canViewAnyOf(auth()->user(), $modules)) {
            return null;
        }

        return [
            'url' => route($route),
            'active' => request()->routeIs(...$pattern),
            'icon' => $icon,
            'label' => $label,
            'soon' => false,
            'badge' => null,
        ];
    }

    /** Mobile Sync (offline queue) for accounts holding either mobile capability. */
    private static function mobileSync(): ?array
    {
        $user = auth()->user();
        if (! $user || ! ($user->hasPermission('Attendance', 'mobile') || $user->hasPermission('Site Expenses', 'create'))) {
            return null;
        }

        return ['url' => route('admin.mobile-sync.index'), 'active' => request()->routeIs('admin.mobile-sync.*'), 'icon' => '📴', 'label' => __('offline_sync.title'), 'soon' => false, 'badge' => null];
    }

    /**
     * @return array<string, mixed>
     */
    private static function soon(string $module, string $icon, string $label): ?array
    {
        [$permissionModule] = EnsureUserHasPermission::permissionForRoute('admin.coming-soon', $module);
        if (auth()->check() && ! auth()->user()->hasPermission($permissionModule, 'view')) {
            return null;
        }

        return [
            'url' => route('admin.coming-soon', $module),
            'active' => request()->routeIs('admin.coming-soon') && request()->route('module') === $module,
            'icon' => $icon,
            'label' => $label,
            'soon' => true,
            'badge' => null,
        ];
    }

    private static function routeExists(string $name): bool
    {
        return app('router')->has($name);
    }

    /**
     * Pending-work counts shown as sidebar badges. Guarded on table existence
     * so the panel still renders before a phase's migrations have run.
     *
     * @return array<string, int>
     */
    private static function badges(): array
    {
        return [
            'leaves' => Schema::hasTable('leave_requests')
                ? LeaveRequest::where('status', 'pending')->count()
                : 0,
            'journals' => Schema::hasTable('journal_entries')
                ? JournalEntry::whereIn('status', ['draft', 'approved'])->count()
                : 0,
            'purchaseRequests' => Schema::hasTable('purchase_requests')
                ? PurchaseRequest::where('status', 'pending')->count()
                : 0,
            'lowStock' => Schema::hasTable('warehouse_stocks')
                ? WarehouseStock::lowStockCount()
                : 0,
            'followUps' => Schema::hasTable('marketing_leads') && auth()->check()
                ? MarketingLead::visibleTo(auth()->user())
                    ->whereIn('status', MarketingLead::OPEN_STATUSES)
                    ->whereDate('next_follow_up_date', '<=', today())
                    ->count()
                : 0,
        ];
    }
}
