<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeVisa;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\HrDateNotification;
use App\Services\Notifications\HrDateReminders;
use App\Services\Notifications\NotificationAccess;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrDateRemindersTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now()->setDate(2026, 12, 22)->setTime(9, 0));
        config(['seera.hr_reminders.enabled' => true]);
        $hrRole = Role::create(['name' => 'Synthetic HR', 'code' => 'SYN_HR', 'status' => 'active', 'access_scope' => 'Company Level']);
        $hrRole->permissions()->attach(Permission::firstOrCreate(['module' => 'HR', 'action' => 'view']));
        $this->hr = User::create(['name' => 'Synthetic HR Reader', 'email' => 'hr-dates@example.test', 'password' => 'test-password', 'status' => 'active']);
        $this->hr->roles()->attach($hrRole, ['is_primary' => true]);
        $noHr = Role::create(['name' => 'Synthetic Sales', 'code' => 'SYN_SALES', 'status' => 'active', 'access_scope' => 'Company Level']);
        $noHr->permissions()->attach(Permission::firstOrCreate(['module' => 'Customers', 'action' => 'view']));
        $this->outsider = User::create(['name' => 'Synthetic Outsider', 'email' => 'no-hr@example.test', 'password' => 'test-password', 'status' => 'active']);
        $this->outsider->roles()->attach($noHr, ['is_primary' => true]);
        // Quiet the seeded employees so only the records of each test are inside a window.
        Employee::query()->update(['probation_end_date' => '2020-01-01', 'contract_end_date' => null, 'work_permit_expiry_date' => null]);
    }

    private function employee(array $attributes = []): Employee
    {
        return Employee::create($attributes + [
            'employee_code' => 'EMP-DATES-'.Employee::count(), 'first_name' => 'Dates', 'last_name' => 'Employee', 'contract_type' => 'Full Time',
            'employee_classification' => 'Sponsorship', 'basic_salary' => 3000, 'payment_method' => 'Bank Transfer', 'status' => 'active',
        ]);
    }

    public function test_probation_defaults_to_joining_date_plus_the_configured_days_and_notice_date_derives_from_contract_end(): void
    {
        $employee = $this->employee(['joining_date' => '2026-10-01', 'contract_end_date' => '2027-09-30']);

        $this->assertSame('2027-03-30', $employee->fresh()->probation_end_date->toDateString());
        $this->assertSame('2027-08-01', $employee->noticeDueDate()->toDateString());
        $explicit = $this->employee(['joining_date' => '2026-10-01', 'probation_end_date' => '2026-12-31']);
        $this->assertSame('2026-12-31', $explicit->fresh()->probationEndDate()->toDateString());
    }

    public function test_each_rule_opens_its_window_and_visa_lead_is_half_the_duration_capped_at_thirty_days(): void
    {
        $this->assertSame(15, EmployeeVisa::alertLeadDays(30));
        $this->assertSame(30, EmployeeVisa::alertLeadDays(60));
        $this->assertSame(30, EmployeeVisa::alertLeadDays(180));

        $probation = $this->employee(['employee_code' => 'EMP-P', 'probation_end_date' => '2027-01-04']);   // 13 days ahead, window 14
        $this->employee(['employee_code' => 'EMP-P2', 'probation_end_date' => '2027-01-20']);                // 29 days ahead, outside
        $notice = $this->employee(['employee_code' => 'EMP-N', 'contract_end_date' => '2027-02-25']);       // notice due 2026-12-27, window 7
        $permit = $this->employee(['employee_code' => 'EMP-W', 'work_permit_expiry_date' => '2027-01-15']);  // 24 days ahead, window 30
        $this->employee(['employee_code' => 'EMP-W2', 'work_permit_expiry_date' => '2026-12-21']);           // already past, not alerted
        $visaOwner = $this->employee(['employee_code' => 'EMP-V']);
        $visaOwner->visas()->create(['visa_type' => 'single', 'duration_days' => 30, 'start_date' => '2026-12-05', 'end_date' => '2027-01-04', 'status' => 'active']); // 13 days ahead, lead 15
        $visaOwner->visas()->create(['visa_type' => 'multiple', 'duration_days' => 180, 'start_date' => '2026-12-01', 'end_date' => '2027-05-30', 'status' => 'active']); // far ahead
        $visaOwner->visas()->create(['visa_type' => 'single', 'duration_days' => 30, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'status' => 'cancelled']); // ignored

        $due = app(HrDateReminders::class)->due();
        $this->assertEqualsCanonicalizing(
            ['probation_ending:EMP-P', 'notice_due:EMP-N', 'work_permit_expiring:EMP-W', 'visa_expiring:EMP-V'],
            $due->map(fn ($item) => $item['event'].':'.$item['employee']->employee_code)->all()
        );
        $this->assertSame('2026-12-27', $due->firstWhere('event', 'notice_due')['target']->toDateString());
        $this->assertSame($probation->id, $due->firstWhere('event', 'probation_ending')['employee']->id);
        $this->assertSame($permit->id, $due->firstWhere('event', 'work_permit_expiring')['employee']->id);
        $this->assertSame($notice->id, $due->firstWhere('event', 'notice_due')['employee']->id);
    }

    public function test_publish_notifies_hr_readers_and_the_employee_once_per_rule_and_date_and_the_inbox_shows_it(): void
    {
        $own = User::create(['name' => 'Own Account', 'email' => 'own-dates@example.test', 'password' => 'test-password', 'status' => 'active']);
        $employee = $this->employee(['employee_code' => 'EMP-OWN', 'user_id' => $own->id, 'work_permit_expiry_date' => '2027-01-10']);
        $publisher = app(HrDateReminders::class);
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $created = $publisher->publish();
        $this->assertGreaterThanOrEqual(3, $created, 'admin, the HR reader and the employee themselves');
        $this->assertSame(0, $publisher->publish(), 'a rerun on the same day creates nothing');
        $this->travel(1)->days();
        $this->assertSame(0, $publisher->publish(), 'the next day inside the same window creates nothing either');

        $this->assertSame(1, $this->hr->notifications()->where('type', HrDateNotification::class)->count());
        $this->assertSame(1, $own->notifications()->count());
        $this->assertSame(0, $this->outsider->notifications()->count());
        $notice = $this->hr->notifications()->sole();
        $this->assertSame('work_permit_expiring', $notice->data['event']);
        $this->assertSame('employee', $notice->data['source_type']);
        $this->assertSame($employee->id, $notice->data['source_id']);
        $this->assertSame('2027-01-10', $notice->data['target_date']);
        $this->assertStringContainsString('EMP-OWN', $notice->data['reference']);

        $access = app(NotificationAccess::class);
        $this->assertTrue($access->visible($notice, $this->hr));
        $this->assertSame(1, $access->unreadCount($own));
        $this->assertSame(0, $access->unreadCount($this->outsider));

        $this->actingAs($this->hr)->get(route('admin.notifications.index'))->assertOk()
            ->assertSee('Work permit expiring')->assertSee('EMP-OWN')->assertSee(route('admin.hr.employees.show', $employee));
        $this->actingAs($own)->get(route('admin.notifications.index'))->assertOk()
            ->assertSee('Work permit expiring')->assertDontSee(route('admin.hr.employees.show', $employee));
        $this->artisan('seera:hr-date-reminders')->assertExitCode(0);
        $this->assertSame($admin->notifications()->where('type', HrDateNotification::class)->count(), 1);
    }

    public function test_revoked_hr_permission_hides_the_notice_and_the_disabled_switch_sends_nothing(): void
    {
        $this->employee(['employee_code' => 'EMP-R', 'probation_end_date' => '2026-12-30']);
        app(HrDateReminders::class)->publish();
        $notice = $this->hr->notifications()->sole();
        $this->hr->roles()->detach();
        $this->assertFalse(app(NotificationAccess::class)->visible($notice, $this->hr->fresh()));

        config(['seera.hr_reminders.enabled' => false]);
        $this->employee(['employee_code' => 'EMP-R2', 'probation_end_date' => '2026-12-29']);
        $this->assertSame(0, app(HrDateReminders::class)->publish());
        $this->artisan('seera:hr-date-reminders --send')->assertExitCode(1);
    }

    public function test_hr_dashboard_lists_upcoming_dates_and_counts_permits_and_visas(): void
    {
        $employee = $this->employee(['employee_code' => 'EMP-D', 'first_name' => 'Dashboard', 'probation_end_date' => '2027-01-05', 'contract_end_date' => '2027-02-10', 'work_permit_expiry_date' => '2027-02-01']);
        $employee->visas()->create(['visa_type' => 'multiple', 'duration_days' => 60, 'start_date' => '2026-12-01', 'end_date' => '2027-01-30', 'status' => 'active']);

        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail())->get(route('admin.hr.dashboard'))->assertOk()
            ->assertSee('Upcoming HR Dates (60 days)')->assertSee('Probation ends')->assertSee('Non-renewal notice due')
            ->assertSee('Work permit expires')->assertSee('Visa expires')->assertSee('2026-12-12')->assertSee('Expiring Work Permits (60 days)');

        $this->actingAs($employee->fresh()->user ?? User::where('email', 'admin@example.com')->firstOrFail())->get(route('admin.hr.employees.show', $employee))->assertOk()
            ->assertSee('Probation End')->assertSee('2027-01-05')->assertSee('Non-renewal Notice Due')->assertSee('2026-12-12')
            ->assertSee('Work Permit')->assertSee('2027-02-01')->assertSee('Exit / Re-entry Visas')->assertSee('2027-01-30')->assertSee('2026-12-31');
    }
}
