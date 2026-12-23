<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AttendanceRecord;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\Employee;
use App\Models\EquipmentAsset;
use App\Models\EquipmentRentalContract;
use App\Models\EquipmentRentalTimesheet;
use App\Models\PayrollRun;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Support\Equipment\RentalTimesheetRules;
use App\Support\Payroll\AttendancePayRules;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Equipment rental timesheets (client request, December 2026): the client's paper
 * timesheet kept in the system. Contract from the PO value and standard hours, one
 * monthly sheet with hours per day, operator attendance written from it, approval,
 * print, and the customer invoice raised from the approved sheet.
 */
class RentalTimesheetTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;

    protected Project $project;

    protected Employee $operator;

    protected EquipmentAsset $asset;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        AppSetting::flushCache();

        Employee::query()->update(['status' => 'inactive']);
        $this->customer = Customer::create(['name' => 'CHCI', 'code' => 'CUS-CHCI', 'type' => 'Company', 'status' => 'active']);
        $this->project = Project::create(['name' => 'Afif 02', 'code' => 'PRJ-AFIF-02', 'status' => 'active', 'customer_id' => $this->customer->id]);
        $this->operator = Employee::create(['employee_code' => 'EMP-OP-1', 'first_name' => 'Nadir', 'last_name' => 'Zaman', 'status' => 'active', 'employee_classification' => 'Sponsorship',
            'joining_date' => '2024-01-01', 'project_id' => $this->project->id, 'basic_salary' => 2600]);
        SalaryStructure::create(['employee_id' => $this->operator->id, 'basic_salary' => 2600, 'housing_allowance' => 0, 'transport_allowance' => 0, 'fixed_deduction' => 0, 'effective_from' => '2026-01-01', 'status' => 'active']);
        $this->asset = EquipmentAsset::create(['asset_code' => 'EQ-WE-01', 'name' => 'Wheel Excavator', 'asset_type' => 'vehicle', 'registration_number' => '3517-KAA',
            'ownership_type' => 'rented', 'owner_name' => 'Hashim', 'status' => 'available', 'meter_type' => 'hours', 'current_meter' => 0]);
    }

    // ------------------------------------------------------------ helpers

    protected function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    /** @param array<string, array<int, string>> $grants */
    protected function user(array $grants): User
    {
        $suffix = 'ts'.++$this->seq;
        $role = Role::create(['name' => 'Timesheet role '.$suffix, 'code' => 'TS_ROLE_'.strtoupper($suffix), 'level' => 4, 'access_scope' => 'Company Level', 'status' => 'active']);
        $ids = collect();
        foreach ($grants as $module => $actions) {
            $ids = $ids->merge(Permission::where('module', $module)->whereIn('action', $actions)->pluck('id'));
        }
        $role->permissions()->sync($ids->all());
        $user = User::create(['name' => 'Timesheet '.$suffix, 'email' => $suffix.'@example.test', 'username' => 'ts.'.$suffix, 'password' => 'a-strong-password-123', 'status' => 'active']);
        $user->roles()->attach($role, ['is_primary' => true]);

        return $user->fresh();
    }

    protected function contract(array $overrides = []): EquipmentRentalContract
    {
        $this->actingAs($this->admin())->post(route('admin.equipment.rentals.store'), $overrides + [
            'equipment_asset_id' => $this->asset->id, 'customer_id' => $this->customer->id, 'project_id' => $this->project->id,
            'operator_employee_id' => $this->operator->id, 'po_number' => 'PO-4471', 'subject' => 'Supply Of Rental Machines',
            'po_value' => 18000, 'working_days' => 26, 'hours_per_day' => 10, 'vat_rate' => 15, 'start_date' => '2026-11-01', 'status' => 'active', 'owner_name' => 'Hashim',
        ])->assertSessionHasNoErrors();

        return EquipmentRentalContract::latest('id')->firstOrFail();
    }

    protected function openNovember(EquipmentRentalContract $contract): EquipmentRentalTimesheet
    {
        $this->actingAs($this->admin())->post(route('admin.equipment.timesheets.store'), ['contract_id' => $contract->id, 'month' => '2026-11'])->assertSessionHasNoErrors();

        return EquipmentRentalTimesheet::where('contract_id', $contract->id)->firstOrFail();
    }

    /** The client's November sheet: 10 h on every day except Fridays, 6.5 h on the 3rd. */
    protected function novemberHours(): array
    {
        $hours = [];
        foreach (range(1, 30) as $d) {
            $date = sprintf('2026-11-%02d', $d);
            $hours[$date] = ['regular' => in_array($d, [6, 13, 20, 27], true) ? '' : ($d === 3 ? '6.5' : '10'), 'overtime' => ''];
        }

        return $hours;
    }

    // ------------------------------------------------------------ rules

    public function test_timesheet_rules_screen_shows_defaults_and_equipment_edit_may_change_them(): void
    {
        $rules = RentalTimesheetRules::current();
        $this->assertSame(260.0, $rules->monthlyHours());
        $this->assertSame([5], $rules->offWeekdays());

        $this->actingAs($this->admin())->get(route('admin.equipment.timesheet-rules'))->assertOk()
            ->assertSee('Rental Timesheet Rules')->assertSee('Standard month = 26 working days × 10 hours = 260 hours')->assertSee('Friday off')->assertSee('69.23');

        $viewer = $this->user(['Equipment' => ['view']]);
        $this->actingAs($viewer)->get(route('admin.equipment.timesheet-rules'))->assertOk()->assertSee('needs the Equipment edit permission');
        $this->actingAs($viewer)->put(route('admin.equipment.timesheet-rules.update'), ['working_days' => 25] + RentalTimesheetRules::DEFAULTS)->assertForbidden();
        $this->actingAs($this->user(['HR' => ['view']]))->get(route('admin.equipment.timesheet-rules'))->assertForbidden();

        $this->actingAs($this->admin())->put(route('admin.equipment.timesheet-rules.update'), [
            'working_days' => 26, 'hours_per_day' => 8, 'weekly_off' => 'friday_saturday', 'vat_rate' => 15, 'overtime_multiplier' => 1.5, 'sync_attendance' => 0, 'subject' => 'Hire of machines',
        ])->assertSessionHasNoErrors();
        AppSetting::flushCache();
        $rules = RentalTimesheetRules::current();
        $this->assertSame(208.0, $rules->monthlyHours());
        $this->assertSame([5, 6], $rules->offWeekdays());
        $this->assertFalse($rules->get('sync_attendance'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'Updated rental timesheet rules']);

        $this->actingAs($this->admin())->put(route('admin.equipment.timesheet-rules.update'), ['hours_per_day' => 0] + RentalTimesheetRules::DEFAULTS)->assertSessionHasErrors('hours_per_day');

        $this->actingAs($this->admin())->post(route('admin.equipment.timesheet-rules.reset'))->assertSessionHasNoErrors();
        AppSetting::flushCache();
        $this->assertTrue(RentalTimesheetRules::current()->isDefault());
    }

    // ------------------------------------------------------------ contract

    public function test_contract_rate_comes_from_the_po_value_and_standard_hours(): void
    {
        $contract = $this->contract();
        $this->assertSame('RC-2026-0001', $contract->contract_number);
        $this->assertSame('260.00', (string) $contract->monthly_hours);
        $this->assertSame('69.230769', (string) $contract->hourly_rate);
        $this->assertSame('69.230769', (string) $contract->overtime_rate);
        $this->assertSame('Hashim', $this->asset->fresh()->owner_name);

        $this->actingAs($this->admin())->get(route('admin.equipment.rentals.index'))->assertOk()->assertSee('RC-2026-0001')->assertSee('Wheel Excavator')->assertSee('CHCI')->assertSee('69.23');
        $this->actingAs($this->admin())->get(route('admin.equipment.rentals.edit', $contract))->assertOk()->assertSee('260 h · SAR 69.23');

        // A typed hourly rate wins over the PO-derived one; 8-hour days give 208 standard hours.
        $this->actingAs($this->admin())->put(route('admin.equipment.rentals.update', $contract), [
            'equipment_asset_id' => $this->asset->id, 'customer_id' => $this->customer->id, 'po_value' => 18000, 'working_days' => 26, 'hours_per_day' => 8,
            'hourly_rate' => 75, 'vat_rate' => 15, 'start_date' => '2026-11-01', 'status' => 'active',
        ])->assertSessionHasNoErrors();
        $contract->refresh();
        $this->assertSame('208.00', (string) $contract->monthly_hours);
        $this->assertSame('75.000000', (string) $contract->hourly_rate);

        $this->actingAs($this->user(['Equipment' => ['view']]))->post(route('admin.equipment.rentals.store'), ['equipment_asset_id' => $this->asset->id])->assertForbidden();
    }

    // ------------------------------------------------------------ timesheet

    public function test_monthly_timesheet_totals_match_the_clients_sheet_and_write_operator_attendance(): void
    {
        $contract = $this->contract();
        $timesheet = $this->openNovember($contract);
        $this->assertSame('TS-2026-0001', $timesheet->timesheet_number);
        $this->assertCount(30, $timesheet->days);
        $this->assertSame([6, 13, 20, 27], $timesheet->days->where('is_off', true)->map(fn ($d) => $d->work_date->day)->values()->all());

        $this->actingAs($this->admin())->get(route('admin.equipment.timesheets.edit', $timesheet))->assertOk()
            ->assertSee('Regular Hours')->assertSee('Over Time')->assertSee('Nadir Zaman')->assertSee('Hashim')->assertSee('3517-KAA')->assertSee('hours[2026-11-01][regular]', false);

        $this->actingAs($this->admin())->put(route('admin.equipment.timesheets.update', $timesheet), ['hours' => $this->novemberHours(), 'notes' => 'November sheet'])->assertSessionHasNoErrors();
        $timesheet->refresh();
        $this->assertSame('256.50', (string) $timesheet->regular_hours);
        $this->assertSame('0.00', (string) $timesheet->overtime_hours);
        $this->assertSame('17757.69', (string) $timesheet->taxable_amount);     // 256.5 × 69.230769, as on the client's sheet
        $this->assertSame('2663.65', (string) $timesheet->vat_amount);
        $this->assertSame('20421.34', (string) $timesheet->total_amount);

        // Operator attendance: one present record per worked day, hours after no break, none on Fridays.
        $records = AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->operator->id)->whereDate('attendance_date', '>=', '2026-11-01')->whereDate('attendance_date', '<=', '2026-11-30')->get();
        $this->assertSame(array_values(array_diff(range(1, 30), [6, 13, 20, 27])), $records->map(fn ($r) => $r->attendance_date->day)->sort()->values()->all());
        $third = $records->first(fn ($r) => $r->attendance_date->day === 3);
        $this->assertSame('present', $third->status);
        $this->assertSame(390, $third->workedMinutes());
        $this->assertSame('13:30', substr((string) $third->check_out, 0, 5));
        $this->assertStringStartsWith('Rental timesheet TS-2026-0001', $third->remarks);
        $this->assertNull($records->first(fn ($r) => $r->attendance_date->day === 6));
        $this->assertNotNull($timesheet->attendance_synced_at);

        // A record HR typed is never replaced; removing a day's hours removes only the timesheet's own record.
        AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->operator->id)->whereDate('attendance_date', '2026-11-10')->update(['remarks' => 'Typed by HR', 'late_minutes' => 30]);
        $hours = $this->novemberHours();
        $hours['2026-11-10']['regular'] = '';
        $hours['2026-11-11']['regular'] = '';
        $hours['2026-11-12']['overtime'] = '2';
        $this->actingAs($this->admin())->put(route('admin.equipment.timesheets.update', $timesheet), ['hours' => $hours])->assertSessionHasNoErrors();
        $this->assertSame(30, AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->operator->id)->whereDate('attendance_date', '2026-11-10')->value('late_minutes'));
        $this->assertNull(AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->operator->id)->whereDate('attendance_date', '2026-11-11')->first());
        $this->assertSame(120, AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->operator->id)->whereDate('attendance_date', '2026-11-12')->value('overtime_minutes'));
        $timesheet->refresh();
        $this->assertSame('236.50', (string) $timesheet->regular_hours);
        $this->assertSame('2.00', (string) $timesheet->overtime_hours);
        $this->assertSame('16511.54', (string) $timesheet->taxable_amount);    // (236.5 + 2) × 69.230769

        // Opening the same month again returns the existing sheet; a future month is refused.
        $this->actingAs($this->admin())->post(route('admin.equipment.timesheets.store'), ['contract_id' => $contract->id, 'month' => '2026-11'])->assertRedirect(route('admin.equipment.timesheets.edit', $timesheet));
        $this->assertSame(1, EquipmentRentalTimesheet::count());
        $this->actingAs($this->admin())->post(route('admin.equipment.timesheets.store'), ['contract_id' => $contract->id, 'month' => now()->addMonth()->format('Y-m')])->assertSessionHasErrors('month');
    }

    public function test_operator_pay_can_follow_the_working_days_basis(): void
    {
        $contract = $this->contract();
        $timesheet = $this->openNovember($contract);
        $hours = $this->novemberHours();
        $hours['2026-11-02']['regular'] = '';   // one absent working day
        $hours['2026-11-04']['overtime'] = '3';
        $this->actingAs($this->admin())->put(route('admin.equipment.timesheets.update', $timesheet), ['hours' => $hours])->assertSessionHasNoErrors();

        // Pay Rules: wage ÷ 26 working days, 10-hour day, days without a record count as absent.
        AttendancePayRules::fromArray(['month_basis' => 'working', 'working_days_per_month' => 26, 'hours_per_day' => 10, 'missing_days' => 'ignore'] + AttendancePayRules::DEFAULTS)->save($this->admin()->id);
        AppSetting::flushCache();
        $this->assertStringContainsString('÷ 26 working days', AttendancePayRules::current()->summaryText());
        $this->actingAs($this->admin())->get(route('admin.hr.payroll-rules'))->assertOk()->assertSee('÷ 26 working days');

        $this->actingAs($this->admin())->post(route('admin.hr.payroll.store'), ['payroll_month' => 11, 'payroll_year' => 2026, 'project_id' => $this->project->id])->assertSessionHasNoErrors();
        $run = PayrollRun::where('payroll_month', 11)->where('payroll_year', 2026)->latest('id')->firstOrFail();
        $this->actingAs($this->admin())->post(route('admin.hr.payroll.process', $run))->assertSessionHasNoErrors();
        $item = $run->items()->where('employee_id', $this->operator->id)->firstOrFail();
        // Daily rate 2600 ÷ 26 = 100; hourly 10. No absent record (only missing day), overtime 3 h × 10 × 1.5 = 45.
        $this->assertSame('0.00', (string) $item->absence_deduction);
        $this->assertSame('45.00', (string) $item->attendance_overtime_amount);
        $this->assertSame('2645.00', (string) $item->net_amount);
        $this->assertSame(25, (int) $item->present_days);
    }

    // ------------------------------------------------------------ approve, print, invoice

    public function test_approval_print_and_customer_invoice_flow_with_permissions(): void
    {
        $contract = $this->contract();
        $timesheet = $this->openNovember($contract);

        // Empty sheet cannot be approved.
        $this->actingAs($this->admin())->post(route('admin.equipment.timesheets.approve', $timesheet))->assertSessionHasErrors('status');
        $this->actingAs($this->admin())->put(route('admin.equipment.timesheets.update', $timesheet), ['hours' => $this->novemberHours()])->assertSessionHasNoErrors();

        $editor = $this->user(['Equipment' => ['view', 'edit']]);
        $this->actingAs($editor)->post(route('admin.equipment.timesheets.approve', $timesheet))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.equipment.timesheets.show', $timesheet))->assertOk()->assertSee('Enter Hours')->assertDontSee('Approve Timesheet');

        $approver = $this->user(['Equipment' => ['view', 'approve', 'post']]);
        $this->actingAs($approver)->post(route('admin.equipment.timesheets.approve', $timesheet))->assertSessionHasNoErrors();
        $timesheet->refresh();
        $this->assertTrue($timesheet->isApproved());
        $this->assertSame($approver->id, $timesheet->approved_by);
        $this->actingAs($this->admin())->put(route('admin.equipment.timesheets.update', $timesheet), ['hours' => $this->novemberHours()])->assertSessionHasErrors('status');
        $this->actingAs($this->admin())->get(route('admin.equipment.timesheets.edit', $timesheet))->assertRedirect(route('admin.equipment.timesheets.show', $timesheet));

        $this->actingAs($editor)->get(route('admin.equipment.timesheets.print', $timesheet))->assertOk()
            ->assertSee('TIME SHEET')->assertSee('Nadir Zaman')->assertSee('3517-KAA')->assertSee('Hashim')->assertSee('Supply Of Rental Machines')->assertSee('CHCI')
            ->assertSee('MONTH: 01 Nov - 30 Nov - 2026')->assertSee('256.50')->assertSee('69.23')->assertSee('17,757.69')->assertSee('20,421.34');

        // Invoice needs Equipment post and Accounts Receivable create.
        $this->actingAs($approver)->post(route('admin.equipment.timesheets.invoice', $timesheet))->assertForbidden();
        $biller = $this->user(['Equipment' => ['view', 'post'], 'Accounts Receivable' => ['create', 'view']]);
        $invoicesBefore = CustomerInvoice::count();
        $response = $this->actingAs($biller)->post(route('admin.equipment.timesheets.invoice', $timesheet));
        $response->assertSessionHasNoErrors();
        $timesheet->refresh();
        $this->assertTrue($timesheet->isInvoiced());
        $invoice = CustomerInvoice::findOrFail($timesheet->customer_invoice_id);
        $response->assertRedirect(route('admin.accounting.accounts-receivable.show', [$invoice, 'return_to' => route('admin.equipment.timesheets.show', $timesheet, false)]));
        $this->assertSame($this->customer->id, $invoice->customer_id);
        $this->assertSame($this->project->id, $invoice->project_id);
        $this->assertSame('draft', $invoice->payment_status);
        $this->assertSame('17757.69', (string) $invoice->taxable_amount);
        $this->assertSame('2663.65', (string) $invoice->vat_amount);
        $this->assertSame('20421.34', (string) $invoice->total_amount);
        $this->assertSame('2026-11-30', $invoice->supply_date->toDateString());
        $this->assertCount(1, $invoice->lines);
        $this->assertSame('256.50', (string) $invoice->lines->first()->quantity);
        $this->assertStringContainsString('Wheel Excavator (3517-KAA) - Nov 2026 - regular hours', $invoice->lines->first()->description);
        $this->assertStringContainsString('TS-2026-0001', (string) $invoice->notes);

        // Invoiced sheets cannot be reopened or invoiced twice.
        $this->actingAs($approver)->post(route('admin.equipment.timesheets.reopen', $timesheet))->assertSessionHasErrors('status');
        $this->actingAs($biller)->post(route('admin.equipment.timesheets.invoice', $timesheet))->assertSessionHasErrors('status');
        $this->assertSame($invoicesBefore + 1, CustomerInvoice::count());
        $this->actingAs($this->admin())->get(route('admin.equipment.timesheets.show', $timesheet))->assertOk()->assertSee($invoice->invoice_number)->assertSee('Invoiced: the hours and amounts are frozen');
        $this->actingAs($this->admin())->get(route('admin.equipment.timesheets.index'))->assertOk()->assertSee('TS-2026-0001')->assertSee($invoice->invoice_number);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Approved rental timesheet']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Created customer invoice']);
    }

    public function test_approved_timesheet_can_be_reopened_until_it_is_invoiced(): void
    {
        $contract = $this->contract();
        $timesheet = $this->openNovember($contract);
        $this->actingAs($this->admin())->put(route('admin.equipment.timesheets.update', $timesheet), ['hours' => $this->novemberHours()])->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->post(route('admin.equipment.timesheets.approve', $timesheet))->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->post(route('admin.equipment.timesheets.reopen', $timesheet))->assertRedirect(route('admin.equipment.timesheets.edit', $timesheet));
        $this->assertTrue($timesheet->fresh()->isDraft());
        $this->assertNull($timesheet->fresh()->approved_at);
    }

    public function test_screens_render_in_arabic(): void
    {
        $contract = $this->contract();
        $timesheet = $this->openNovember($contract);
        $admin = $this->admin();
        $admin->update(['language' => 'Arabic']);
        $this->actingAs($admin)->get(route('admin.equipment.timesheet-rules'))->assertOk()->assertSee('قواعد كشف ساعات التأجير')->assertSee('الشهر القياسي = 26 يوم عمل × 10 ساعة = 260 ساعة');
        $this->actingAs($admin)->get(route('admin.equipment.rentals.index'))->assertOk()->assertSee('عقود التأجير')->assertSee('CHCI');
        $this->actingAs($admin)->get(route('admin.equipment.timesheets.edit', $timesheet))->assertOk()->assertSee('الساعات العادية')->assertSee('العمل الإضافي')->assertSee('اسم المشغّل');
        $this->actingAs($admin)->get(route('admin.equipment.timesheets.show', $timesheet))->assertOk()->assertSee('اعتماد كشف الساعات')->assertSee('كشوف ساعات التأجير');
        $this->actingAs($admin)->get(route('admin.equipment.index'))->assertOk()->assertSee('كشوف ساعات التأجير');
    }
}
