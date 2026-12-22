<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRecord;
use App\Models\PayrollRun;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Support\Payroll\AttendancePayRules;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Attendance pay rules (client request, December 2026): absence, late and overtime recorded
 * in attendance change the monthly pay under one company-wide rule set with shipped
 * defaults that Payroll edit may change from the Pay Rules screen.
 */
class PayrollAttendanceRulesTest extends TestCase
{
    use RefreshDatabase;

    private Employee $worker;

    private Project $project;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        AppSetting::flushCache();

        Employee::query()->update(['status' => 'inactive']);
        $this->project = Project::create(['name' => 'Rules Tower', 'code' => 'PRJ-RULES', 'status' => 'active']);
        $this->worker = Employee::create(['employee_code' => 'EMP-RULES', 'first_name' => 'Rami', 'last_name' => 'Salem', 'status' => 'active', 'employee_classification' => 'Sponsorship',
            'joining_date' => '2024-01-01', 'project_id' => $this->project->id, 'basic_salary' => 3000]);
        SalaryStructure::create(['employee_id' => $this->worker->id, 'basic_salary' => 3000, 'housing_allowance' => 1000, 'transport_allowance' => 500, 'fixed_deduction' => 100, 'effective_from' => '2026-01-01', 'status' => 'active']);

        // October 2026: 2 absent, 1 half day, 3 late (45 minutes), overtime 120 + 60 minutes on two present days.
        $days = [
            ['2026-10-01', 'absent', 0, 0], ['2026-10-02', 'absent', 0, 0], ['2026-10-03', 'half day', 0, 0],
            ['2026-10-04', 'late', 15, 0], ['2026-10-05', 'late', 20, 0], ['2026-10-06', 'late', 10, 0],
            ['2026-10-07', 'present', 0, 120], ['2026-10-08', 'present', 0, 60], ['2026-10-09', 'present', 0, 0], ['2026-10-10', 'leave', 0, 0],
        ];
        foreach ($days as [$date, $status, $late, $overtime]) {
            AttendanceRecord::create(['employee_id' => $this->worker->id, 'attendance_date' => $date, 'status' => $status, 'late_minutes' => $late, 'overtime_minutes' => $overtime, 'source' => 'manual']);
        }
        $linkedDay = AttendanceRecord::where('employee_id', $this->worker->id)->whereDate('attendance_date', '2026-10-07')->firstOrFail();
        // Approved overtime record linked to a counted attendance day (skipped under the attendance source) and an unlinked one (always paid).
        OvertimeRecord::create(['employee_id' => $this->worker->id, 'attendance_record_id' => $linkedDay->id, 'overtime_date' => '2026-10-07', 'hours' => 2, 'rate' => 75, 'amount' => 150, 'status' => 'approved']);
        OvertimeRecord::create(['employee_id' => $this->worker->id, 'overtime_date' => '2026-10-20', 'hours' => 4, 'rate' => 50, 'amount' => 200, 'status' => 'approved']);
        OvertimeRecord::create(['employee_id' => $this->worker->id, 'overtime_date' => '2026-10-21', 'hours' => 4, 'rate' => 50, 'amount' => 999, 'status' => 'pending']);
        // Two approved unpaid leave days inside the period (and one paid leave request that never counts).
        $unpaid = LeaveType::create(['name' => 'Unpaid Leave', 'code' => 'UNPAID-T', 'max_days_per_year' => 30, 'is_paid' => false, 'status' => 'active']);
        $paid = LeaveType::create(['name' => 'Paid Test Leave', 'code' => 'PAID-T', 'max_days_per_year' => 30, 'is_paid' => true, 'status' => 'active']);
        LeaveRequest::create(['employee_id' => $this->worker->id, 'leave_type_id' => $unpaid->id, 'start_date' => '2026-10-28', 'end_date' => '2026-10-29', 'total_days' => 2, 'status' => 'approved']);
        LeaveRequest::create(['employee_id' => $this->worker->id, 'leave_type_id' => $paid->id, 'start_date' => '2026-10-10', 'end_date' => '2026-10-10', 'total_days' => 1, 'status' => 'approved']);
        LeaveRequest::create(['employee_id' => $this->worker->id, 'leave_type_id' => $unpaid->id, 'start_date' => '2026-10-15', 'end_date' => '2026-10-16', 'total_days' => 2, 'status' => 'pending']);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    /** @param array<string, array<int, string>> $grants */
    private function user(array $grants): User
    {
        $suffix = ++$this->seq;
        $role = Role::create(['name' => 'Rules role '.$suffix, 'code' => 'RULES_ROLE_'.$suffix, 'level' => 4, 'access_scope' => 'Company Level', 'status' => 'active']);
        $ids = collect();
        foreach ($grants as $module => $actions) {
            $ids = $ids->merge(Permission::where('module', $module)->whereIn('action', $actions)->pluck('id'));
        }
        $role->permissions()->sync($ids->all());
        $user = User::create(['name' => 'Rules '.$suffix, 'email' => 'rules-'.$suffix.'@example.test', 'username' => 'rules.'.$suffix, 'password' => 'a-strong-password-123', 'status' => 'active']);
        $user->roles()->attach($role, ['is_primary' => true]);

        return $user->fresh();
    }

    private function processOctober(): PayrollRun
    {
        $this->actingAs($this->admin())->post(route('admin.hr.payroll.store'), ['payroll_month' => 10, 'payroll_year' => 2026, 'project_id' => $this->project->id])->assertSessionHasNoErrors();
        $run = PayrollRun::where('payroll_month', 10)->where('payroll_year', 2026)->latest('id')->firstOrFail();
        $this->actingAs($this->admin())->post(route('admin.hr.payroll.process', $run))->assertSessionHasNoErrors();

        return $run->fresh();
    }

    /** @param array<string, mixed> $overrides */
    private function saveRules(array $overrides): void
    {
        $values = array_merge(AttendancePayRules::DEFAULTS, $overrides);
        foreach ($values as $key => $value) {
            if (is_bool($value)) {
                $values[$key] = $value ? '1' : '0';
            }
        }
        $this->actingAs($this->admin())->put(route('admin.hr.payroll-rules.update'), $values)->assertSessionHasNoErrors()->assertRedirect(route('admin.hr.payroll-rules'));
        AppSetting::flushCache();
    }

    public function test_default_rules_turn_attendance_into_pay_at_process(): void
    {
        $this->assertTrue(AttendancePayRules::current()->isDefault());
        $run = $this->processOctober();
        $item = $run->items()->where('employee_id', $this->worker->id)->firstOrFail();

        // Daily rate 4,500 / 30 = 150; hourly 18.75. Absence 2 + 0.5 + 2 unpaid leave = 4.5 days = 675.
        $this->assertEqualsWithDelta(4.5, (float) $item->absence_days, 0.001);
        $this->assertEqualsWithDelta(675.00, (float) $item->absence_deduction, 0.001);
        // 45 late minutes × 18.75 / 60 = 14.0625 → 14.06.
        $this->assertEqualsWithDelta(14.06, (float) $item->late_deduction, 0.001);
        // Overtime: 3 h × (3000 / 30 / 8 = 12.5) × 1.5 = 56.25 from attendance; the linked 150 record is skipped, the unlinked 200 is paid.
        $this->assertEqualsWithDelta(56.25, (float) $item->attendance_overtime_amount, 0.001);
        $this->assertEqualsWithDelta(256.25, (float) $item->overtime_amount, 0.001);
        $this->assertEqualsWithDelta(4756.25, (float) $item->gross_amount, 0.001);
        $this->assertEqualsWithDelta(789.06, (float) $item->total_deductions, 0.001);
        $this->assertEqualsWithDelta(3967.19, (float) $item->net_amount, 0.001);
        $this->assertEqualsWithDelta((float) $item->gross_amount, (float) $item->net_amount + (float) $item->total_deductions, 0.001, 'gross = net + deductions holds for GL posting');
        $this->assertSame(6, $item->present_days);
        $this->assertSame(2, $item->absent_days);
        $this->assertSame(45, $item->late_minutes);
        $this->assertSame(180, $item->attendance_overtime_minutes);
        $this->assertStringContainsString('2 absent', (string) $item->pay_rule_notes);
        $this->assertStringContainsString('2 unpaid leave', (string) $item->pay_rule_notes);
        $this->assertEqualsWithDelta(3967.19, (float) $run->net_amount, 0.001);
        $this->assertEqualsWithDelta(789.06, (float) $run->total_deductions, 0.001);

        $this->actingAs($this->admin())->get(route('admin.hr.payroll.show', $run))->assertOk()
            ->assertSee('Pay Rules')->assertSee('675.00')->assertSee('from attendance');
        $this->actingAs($this->admin())->get(route('admin.hr.payroll.payslip', [$run, $item->id]))->assertOk()
            ->assertSee('Absence Deduction (4.5 days)')->assertSee('Late Deduction (45 min)')->assertSee('Attendance Overtime (3:00 h)')->assertSee('Daily rate 150.00');
    }

    public function test_switching_the_rules_off_restores_fixed_monthly_pay(): void
    {
        $this->saveRules(['enabled' => false]);
        $this->assertFalse(AttendancePayRules::current()->enabled());

        $run = $this->processOctober();
        $item = $run->items()->where('employee_id', $this->worker->id)->firstOrFail();
        $this->assertEqualsWithDelta(0, (float) $item->absence_deduction, 0.001);
        $this->assertEqualsWithDelta(0, (float) $item->late_deduction, 0.001);
        $this->assertEqualsWithDelta(0, (float) $item->attendance_overtime_amount, 0.001);
        $this->assertEqualsWithDelta(350.00, (float) $item->overtime_amount, 0.001, 'both approved records, pending ignored');
        $this->assertEqualsWithDelta(100.00, (float) $item->total_deductions, 0.001);
        $this->assertEqualsWithDelta(4750.00, (float) $item->net_amount, 0.001);
        $this->assertNull($item->pay_rule_notes);
        $this->actingAs($this->admin())->get(route('admin.hr.payroll.payslip', [$run, $item->id]))->assertOk()->assertSee('switched off for this run');
    }

    public function test_changed_rules_apply_to_later_runs_only(): void
    {
        $first = $this->processOctober();
        $this->saveRules(['overtime_rule' => 'records', 'late_rule' => 'days', 'late_days_per_absence' => 3, 'absence_base' => 'basic', 'deduct_unpaid_leave' => false]);

        // The run processed before the change keeps its stored amounts until it is reprocessed.
        $stored = $first->items()->where('employee_id', $this->worker->id)->firstOrFail();
        $this->assertEqualsWithDelta(675.00, (float) $stored->absence_deduction, 0.001);

        $this->actingAs($this->admin())->post(route('admin.hr.payroll.process', $first))->assertSessionHasNoErrors();
        $item = $first->fresh()->items()->where('employee_id', $this->worker->id)->firstOrFail();
        // Daily rate on basic: 3000 / 30 = 100. Absence 2 + 0.5 = 2.5 days = 250. Late: 3 late days / 3 = 1 day = 100.
        $this->assertEqualsWithDelta(250.00, (float) $item->absence_deduction, 0.001);
        $this->assertEqualsWithDelta(100.00, (float) $item->late_deduction, 0.001);
        $this->assertEqualsWithDelta(0, (float) $item->attendance_overtime_amount, 0.001);
        $this->assertEqualsWithDelta(350.00, (float) $item->overtime_amount, 0.001, 'records only: both approved records');
        $this->assertEqualsWithDelta(4850.00, (float) $item->gross_amount, 0.001);
        $this->assertEqualsWithDelta(450.00, (float) $item->total_deductions, 0.001);
        $this->assertEqualsWithDelta(4400.00, (float) $item->net_amount, 0.001);
    }

    public function test_net_pay_never_goes_below_zero(): void
    {
        $poor = Employee::create(['employee_code' => 'EMP-RULES-2', 'first_name' => 'Low', 'last_name' => 'Wage', 'status' => 'active', 'employee_classification' => 'Sponsorship',
            'joining_date' => '2024-01-01', 'project_id' => $this->project->id, 'basic_salary' => 300]);
        for ($day = 1; $day <= 31; $day++) {
            AttendanceRecord::create(['employee_id' => $poor->id, 'attendance_date' => sprintf('2026-10-%02d', $day), 'status' => 'absent', 'source' => 'manual']);
        }
        $run = $this->processOctober();
        $item = $run->items()->where('employee_id', $poor->id)->firstOrFail();
        $this->assertEqualsWithDelta(300.00, (float) $item->gross_amount, 0.001);
        $this->assertEqualsWithDelta(300.00, (float) $item->total_deductions, 0.001);
        $this->assertEqualsWithDelta(0, (float) $item->net_amount, 0.001);
        $this->assertStringContainsString('limited to gross', (string) $item->pay_rule_notes);
    }

    public function test_pay_rules_screen_is_gated_saved_logged_and_restorable(): void
    {
        $viewer = $this->user(['Payroll' => ['view']]);
        $this->actingAs($viewer)->get(route('admin.hr.payroll-rules'))->assertOk()
            ->assertSee('Attendance Pay Rules')->assertSee('Shipped defaults are in use')->assertDontSee('Save Pay Rules');
        $this->actingAs($viewer)->put(route('admin.hr.payroll-rules.update'), AttendancePayRules::DEFAULTS)->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.hr.payroll-rules.reset'))->assertForbidden();
        $this->actingAs($this->user(['HR' => ['view']]))->get(route('admin.hr.payroll-rules'))->assertForbidden();

        $this->actingAs($this->admin())->put(route('admin.hr.payroll-rules.update'), array_merge(AttendancePayRules::DEFAULTS, ['hours_per_day' => 0, 'overtime_multiplier' => 9]))
            ->assertSessionHasErrors(['hours_per_day', 'overtime_multiplier']);
        $this->assertNull(AppSetting::find(AttendancePayRules::KEY));

        $this->saveRules(['hours_per_day' => 9, 'overtime_multiplier' => 2, 'month_basis' => 'calendar']);
        $setting = AppSetting::find(AttendancePayRules::KEY);
        $this->assertNotNull($setting);
        $this->assertSame($this->admin()->id, $setting->updated_by);
        $this->assertSame(9, AttendancePayRules::current()->get('hours_per_day'));
        $this->assertSame(2.0, AttendancePayRules::current()->get('overtime_multiplier'));
        $this->assertTrue(ActivityLog::where('module', 'Payroll')->where('action', 'Updated attendance pay rules')->where('description', 'like', '%÷ 9%')->exists());
        $this->actingAs($this->admin())->get(route('admin.hr.payroll-rules'))->assertOk()
            ->assertSee('Restore Default Rules')->assertSee('days in the month')->assertSee($this->admin()->name);
        $this->actingAs($this->admin())->get(route('admin.hr.payroll.index'))->assertOk()->assertSee('Pay Rules');

        $this->actingAs($this->admin())->post(route('admin.hr.payroll-rules.reset'))->assertRedirect(route('admin.hr.payroll-rules'));
        AppSetting::flushCache();
        $this->assertNull(AppSetting::find(AttendancePayRules::KEY));
        $this->assertTrue(AttendancePayRules::current()->isDefault());
        $this->assertTrue(ActivityLog::where('module', 'Payroll')->where('action', 'Restored default attendance pay rules')->exists());
    }

    public function test_pay_rules_screen_renders_in_arabic(): void
    {
        $this->admin()->update(['language' => 'Arabic']);
        $this->actingAs($this->admin())->get(route('admin.hr.payroll-rules'))->assertOk()
            ->assertSee('قواعد أجر الحضور')->assertSee('الأجر اليومي = الأجر الشهري ÷ 30')->assertSee('حفظ قواعد الأجر')->assertDontSee('Save Pay Rules');
    }
}
