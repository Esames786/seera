<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Hr\MonthlyAttendanceRules;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Monthly attendance entry (client request, December 2026): one employee, one month,
 * every day on one screen, typed as hours (the paper timesheet) or as check-in / check-out,
 * saved at once into ordinary attendance records; the printable month sheet; the rules.
 */
class MonthlyAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected Employee $employee;

    protected Project $project;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-31 10:00:00');
        $this->seed(DatabaseSeeder::class);
        AppSetting::flushCache();

        $this->project = Project::create(['name' => 'Afif 02', 'code' => 'PRJ-AFIF-02', 'status' => 'active']);
        $this->employee = Employee::create(['employee_code' => 'EMP-OP-1', 'first_name' => 'Nadir', 'last_name' => 'Zaman', 'status' => 'active', 'employee_classification' => 'Field',
            'joining_date' => '2024-01-01', 'project_id' => $this->project->id, 'basic_salary' => 2600]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ------------------------------------------------------------ helpers

    protected function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    /** @param array<string, array<int, string>> $grants */
    protected function user(array $grants): User
    {
        $suffix = 'ma'.++$this->seq;
        $role = Role::create(['name' => 'Monthly role '.$suffix, 'code' => 'MA_ROLE_'.strtoupper($suffix), 'level' => 4, 'access_scope' => 'Company Level', 'status' => 'active']);
        $ids = collect();
        foreach ($grants as $module => $actions) {
            $ids = $ids->merge(Permission::where('module', $module)->whereIn('action', $actions)->pluck('id'));
        }
        $role->permissions()->sync($ids->all());
        $user = User::create(['name' => 'Monthly '.$suffix, 'email' => $suffix.'@example.test', 'username' => 'ma.'.$suffix, 'password' => 'a-strong-password-123', 'status' => 'active']);
        $user->roles()->attach($role, ['is_primary' => true]);

        return $user->fresh();
    }

    /** The client's November sheet as hours: 10 h on every day except Fridays, 6.5 h on the 3rd. */
    protected function novemberHours(): array
    {
        $days = [];
        foreach (range(1, 30) as $d) {
            $date = sprintf('2026-11-%02d', $d);
            $off = in_array($d, [6, 13, 20, 27], true);
            $days[$date] = ['status' => $off ? '' : 'present', 'regular' => $off ? '' : ($d === 3 ? '6.5' : '10'), 'overtime' => $d === 10 ? '2' : ''];
        }

        return $days;
    }

    protected function saveMonth(array $days, string $mode = 'hours', ?User $as = null, string $month = '2026-11')
    {
        return $this->actingAs($as ?? $this->admin())->put(route('admin.hr.attendance.monthly.update'), [
            'employee_id' => $this->employee->id, 'month' => $month, 'mode' => $mode, 'days' => $days,
        ]);
    }

    protected function records(): \Illuminate\Support\Collection
    {
        return AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->employee->id)
            ->whereDate('attendance_date', '>=', '2026-11-01')->whereDate('attendance_date', '<=', '2026-11-30')
            ->orderBy('attendance_date')->get()->keyBy(fn (AttendanceRecord $r) => $r->attendance_date->toDateString());
    }

    // ------------------------------------------------------------ rules

    public function test_rules_screen_shows_defaults_and_attendance_edit_may_change_or_restore_them(): void
    {
        $rules = MonthlyAttendanceRules::current();
        $this->assertTrue($rules->isDefault());
        $this->assertSame('hours', $rules->get('entry_mode'));
        $this->assertSame([5], $rules->offWeekdays());
        $this->assertSame('17:00', $rules->checkOutAfter(10.0));
        $this->assertSame('13:30', $rules->checkOutAfter(6.5));

        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly.rules'))
            ->assertOk()->assertSee('Monthly Entry Rules')->assertSee('Fill working days with 10 hours')->assertSee('Friday off')
            ->assertSee('Shipped defaults are in use');

        $viewer = $this->user(['Attendance' => ['view']]);
        $this->actingAs($viewer)->get(route('admin.hr.attendance.monthly.rules'))->assertOk()->assertSee('needs the Attendance edit permission');
        $this->actingAs($viewer)->put(route('admin.hr.attendance.monthly.rules.update'), ['entry_mode' => 'times', 'day_start' => '08:00', 'hours_per_day' => 8, 'weekly_off' => 'friday_saturday', 'allow_mode_switch' => 0])->assertForbidden();

        $this->actingAs($this->admin())->put(route('admin.hr.attendance.monthly.rules.update'), ['entry_mode' => 'times', 'day_start' => '08:00', 'hours_per_day' => 8, 'weekly_off' => 'friday_saturday', 'allow_mode_switch' => 0])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.hr.attendance.monthly.rules'));
        AppSetting::flushCache();
        $rules = MonthlyAttendanceRules::current();
        $this->assertSame('times', $rules->get('entry_mode'));
        $this->assertSame('08:00', $rules->get('day_start'));
        $this->assertSame(8.0, $rules->get('hours_per_day'));
        $this->assertSame([5, 6], $rules->offWeekdays());
        $this->assertFalse($rules->get('allow_mode_switch'));
        $this->assertDatabaseHas('activity_logs', ['module' => 'Attendance', 'action' => 'Updated monthly attendance rules']);

        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly.rules'))->assertOk()->assertSee('Restore Default Rules')->assertSee('Day starts at 08:00');
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('name="days[2026-11-03][check_in]"', false)->assertDontSee('name="mode" class="select"', false);

        $this->actingAs($this->admin())->post(route('admin.hr.attendance.monthly.rules.reset'))->assertRedirect(route('admin.hr.attendance.monthly.rules'));
        AppSetting::flushCache();
        $this->assertTrue(MonthlyAttendanceRules::current()->isDefault());
    }

    public function test_rules_validation_rejects_bad_values(): void
    {
        $this->actingAs($this->admin())->from(route('admin.hr.attendance.monthly.rules'))
            ->put(route('admin.hr.attendance.monthly.rules.update'), ['entry_mode' => 'grid', 'day_start' => '25:00', 'hours_per_day' => 0, 'weekly_off' => 'monday', 'allow_mode_switch' => 'x'])
            ->assertSessionHasErrors(['entry_mode', 'day_start', 'hours_per_day', 'weekly_off', 'allow_mode_switch']);
        AppSetting::flushCache();
        $this->assertTrue(MonthlyAttendanceRules::current()->isDefault());
    }

    // ------------------------------------------------------------ the month screen

    public function test_month_screen_lists_every_day_with_fridays_off_and_future_days_locked(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']));
        $response->assertOk()->assertSee('Nadir Zaman — November 2026')->assertSee('Regular Hours')->assertSee('Fill working days with 10 h')->assertSee('Print Month Sheet');
        foreach (range(1, 30) as $d) {
            $response->assertSee(sprintf('name="days[2026-11-%02d][regular]"', $d), false);
        }
        $response->assertDontSee('name="days[2026-10-31]', false)->assertDontSee('name="days[2026-12-01]', false);
        $response->assertSee('data-day="2026-11-06" data-off="1"', false)->assertSee('data-day="2026-11-05" data-off="0"', false);

        // The current month: today's row is open, tomorrow's row is locked; a future month is pulled back to now.
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2027-02']))
            ->assertOk()->assertSee('December 2026');
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-12']))
            ->assertOk()->assertSee('data-day="2026-12-15" data-off="0" data-locked="0"', false)->assertSee('data-day="2026-12-16" data-off="0" data-locked="1"', false)->assertSee('Future day');
    }

    public function test_saving_hours_writes_one_present_record_per_day_like_the_paper_timesheet(): void
    {
        $this->saveMonth($this->novemberHours())->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11', 'mode' => 'hours']));
        $this->followingRedirects()->saveMonth($this->novemberHours())->assertSee('26 days saved and 0 cleared for Nadir Zaman, November 2026.');
        $records = $this->records();
        $this->assertCount(26, $records);
        $this->assertNull($records->get('2026-11-06'));
        $first = $records->get('2026-11-01');
        $this->assertSame('present', $first->status);
        $this->assertSame('07:00', substr($first->check_in, 0, 5));
        $this->assertSame('17:00', substr($first->check_out, 0, 5));
        $this->assertSame(600, $first->workedMinutes());
        $this->assertSame('manual', $first->source);
        $this->assertSame($this->project->id, $first->project_id);
        $this->assertSame('Monthly attendance entry', $first->remarks);
        $this->assertSame('13:30', substr($records->get('2026-11-03')->check_out, 0, 5));
        $this->assertSame(120, $records->get('2026-11-10')->overtime_minutes);
        $this->assertSame(256.5 * 60, (float) $records->sum(fn ($r) => $r->workedMinutes()));
        $this->assertDatabaseHas('activity_logs', ['module' => 'Attendance', 'action' => 'Saved monthly attendance']);

        // The ordinary attendance sheet and the month screen read the same records back.
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.sheet', [$this->employee, 'month' => '2026-11']))->assertOk()->assertSee('256:30');
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('name="days[2026-11-03][regular]" type="number" min="0" max="24" step="0.5" inputmode="decimal" class="input" style="width:4.5em;padding:3px 4px;text-align:center" value="6.5"', false);
        // Total Hours = regular + overtime, per row and in the totals row (the client: 10 + 2 must read 12; 256.5 h + 2 h = 258:30).
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('<td data-worked>12:00</td>', false)->assertSee('<th data-total="hours">258:30</th>', false)->assertSee('Total Hours')->assertDontSee('<th>258:30</th>', false);
    }

    public function test_second_save_updates_in_place_clears_blank_days_and_keeps_absent_days_without_times(): void
    {
        $this->saveMonth($this->novemberHours())->assertSessionHasNoErrors();
        $idBefore = $this->records()->get('2026-11-01')->id;

        $days = $this->novemberHours();
        $days['2026-11-01'] = ['status' => '', 'regular' => '', 'overtime' => ''];       // cleared
        $days['2026-11-02'] = ['status' => 'absent', 'regular' => '', 'overtime' => ''];  // absent, no times
        $days['2026-11-04'] = ['status' => 'leave', 'regular' => '10', 'overtime' => '']; // leave wins over typed hours
        $days['2026-11-05'] = ['status' => '', 'regular' => '8', 'overtime' => '1'];      // hours without a status = present
        $days['2026-11-06'] = ['status' => 'present', 'regular' => '5', 'overtime' => ''];  // work on the off day
        $this->saveMonth($days)->assertSessionHasNoErrors();

        $records = $this->records();
        $this->assertCount(26, $records); // 26 − 1 cleared + 1 Friday
        $this->assertNull($records->get('2026-11-01'));
        $this->assertSame('absent', $records->get('2026-11-02')->status);
        $this->assertNull($records->get('2026-11-02')->check_in);
        $this->assertSame('leave', $records->get('2026-11-04')->status);
        $this->assertNull($records->get('2026-11-04')->check_out);
        $this->assertSame('present', $records->get('2026-11-05')->status);
        $this->assertSame('15:00', substr($records->get('2026-11-05')->check_out, 0, 5));
        $this->assertSame(60, $records->get('2026-11-05')->overtime_minutes);
        $this->assertSame(300, $records->get('2026-11-06')->workedMinutes());
        $days['2026-11-13'] = ['status' => 'present', 'regular' => '', 'overtime' => '5'];   // Friday: overtime only
        $this->saveMonth($days)->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('data-day="2026-11-13" data-off="1"', false)->assertSee('<td data-worked>5:00</td>', false);
        $this->assertSame(1, AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->employee->id)->whereDate('attendance_date', '2026-11-03')->count());
        $this->assertNotSame($idBefore, $records->get('2026-11-03')->id, 'sanity: a different day');
        $this->followingRedirects()->saveMonth(['2026-11-30' => ['status' => '', 'regular' => '', 'overtime' => '']])->assertSee('0 days saved and 1 cleared');
    }

    public function test_times_mode_writes_the_typed_check_in_and_check_out_and_keeps_the_hours_mode_hint(): void
    {
        $this->saveMonth([
            '2026-11-01' => ['status' => '', 'check_in' => '06:30', 'check_out' => '18:00', 'overtime' => '1.5'],
            '2026-11-02' => ['status' => 'late', 'check_in' => '08:15', 'check_out' => '17:00', 'overtime' => ''],
            '2026-11-03' => ['status' => 'absent', 'check_in' => '', 'check_out' => '', 'overtime' => ''],
        ], 'times')->assertSessionHasNoErrors();
        $records = $this->records();
        $this->assertCount(3, $records);
        $this->assertSame('present', $records->get('2026-11-01')->status);
        $this->assertSame('06:30', substr($records->get('2026-11-01')->check_in, 0, 5));
        $this->assertSame(690, $records->get('2026-11-01')->workedMinutes());
        $this->assertSame(90, $records->get('2026-11-01')->overtime_minutes);
        $this->assertSame('late', $records->get('2026-11-02')->status);
        $this->assertSame('absent', $records->get('2026-11-03')->status);

        // Opening the same month in hours mode shows the worked hours of those times.
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11', 'mode' => 'hours']))
            ->assertOk()->assertSee('value="11.5"', false)->assertSee('value="8.75"', false);
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11', 'mode' => 'times']))
            ->assertOk()->assertSee('name="days[2026-11-01][check_in]" type="time" class="input" style="width:7em;padding:3px 4px" value="06:30"', false)->assertSee('Check-in and check-out');
    }

    public function test_gps_records_are_shown_but_never_rewritten_and_future_days_are_skipped(): void
    {
        $gps = AttendanceRecord::create(['employee_id' => $this->employee->id, 'attendance_date' => '2026-11-02', 'check_in' => '07:12', 'check_out' => '16:40',
            'late_minutes' => 12, 'overtime_minutes' => 0, 'status' => 'late', 'source' => 'gps', 'geofence_status' => 'inside', 'remarks' => 'Mobile']);
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('GPS record, kept as captured')->assertSee('data-day="2026-11-02" data-off="0" data-locked="1"', false);

        $days = $this->novemberHours();
        $days['2026-11-02'] = ['status' => 'present', 'regular' => '10', 'overtime' => ''];
        $this->followingRedirects()->saveMonth($days)->assertSee('25 days saved and 0 cleared')->assertSee('1 GPS days were left as captured');
        $gps->refresh();
        $this->assertSame('late', $gps->status);
        $this->assertSame('07:12', substr($gps->check_in, 0, 5));
        $this->assertSame('gps', $gps->source);

        // A future month is refused; a future day inside the current month is ignored.
        $this->saveMonth(['2027-01-05' => ['status' => 'present', 'regular' => '10', 'overtime' => '']], 'hours', null, '2027-01')->assertSessionHasErrors('month');
        $this->saveMonth(['2026-12-31' => ['status' => 'present', 'regular' => '10', 'overtime' => ''], '2026-12-30' => ['status' => 'present', 'regular' => '10', 'overtime' => '']], 'hours', null, '2026-12')->assertSessionHasNoErrors();
        $this->assertSame(2, AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->employee->id)->whereDate('attendance_date', '>=', '2026-12-01')->count());
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->saveMonth(['2026-12-20' => ['status' => 'present', 'regular' => '10', 'overtime' => '']], 'hours', null, '2026-12')->assertSessionHasNoErrors();
        $this->assertSame(0, AttendanceRecord::withoutGlobalScopes()->where('employee_id', $this->employee->id)->whereDate('attendance_date', '2026-12-20')->count());
    }

    public function test_validation_rejects_bad_hours_times_and_statuses(): void
    {
        $this->saveMonth(['2026-11-01' => ['status' => 'holiday', 'regular' => '25', 'overtime' => '-1', 'check_in' => '7am', 'check_out' => '26:00']])
            ->assertSessionHasErrors(['days.2026-11-01.status', 'days.2026-11-01.regular', 'days.2026-11-01.overtime', 'days.2026-11-01.check_in', 'days.2026-11-01.check_out']);
        $this->assertCount(0, $this->records());
    }

    // ------------------------------------------------------------ print, permissions, Arabic

    public function test_print_sheet_follows_the_paper_layout(): void
    {
        $this->saveMonth($this->novemberHours())->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->get(route('admin.hr.attendance.monthly.print', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('ATTENDANCE TIME SHEET')->assertSee('Nadir Zaman')->assertSee('EMP-OP-1')->assertSee('Afif 02')
            ->assertSee('MONTH: 01 Nov - 30 Nov - 2026')->assertSee('Regular Hours')->assertSee('Over Time')
            ->assertSee('<th>No of Hour</th><td>256.5</td>', false)->assertSee('<th>Over Time</th><td>2</td>', false)
            ->assertSee('258.50')->assertSee('<th>Days Present</th><td>26</td>', false)->assertSee('Prepared By')->assertSee($this->admin()->name);
    }

    public function test_permissions_view_opens_edit_saves_and_scope_hides_other_projects(): void
    {
        $viewer = $this->user(['Attendance' => ['view']]);
        $this->actingAs($viewer)->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('needs the Attendance edit permission')->assertDontSee('Save Month');
        $this->actingAs($viewer)->get(route('admin.hr.attendance.monthly.print', ['employee' => $this->employee->id, 'month' => '2026-11']))->assertOk();
        $this->saveMonth($this->novemberHours(), 'hours', $viewer)->assertForbidden();
        $this->assertCount(0, $this->records());

        $editor = $this->user(['Attendance' => ['view', 'edit']]);
        $this->saveMonth($this->novemberHours(), 'hours', $editor)->assertSessionHasNoErrors();
        $this->assertCount(26, $this->records());

        $nobody = $this->user(['Employees' => ['view']]);
        $this->actingAs($nobody)->get(route('admin.hr.attendance.monthly'))->assertForbidden();
        $this->actingAs($nobody)->get(route('admin.hr.attendance.monthly.rules'))->assertForbidden();
    }

    public function test_arabic_renders_the_month_screen_rules_and_register_button(): void
    {
        $this->saveMonth($this->novemberHours())->assertSessionHasNoErrors();
        $this->admin()->update(['language' => 'Arabic']);
        $this->actingAs($this->admin())->withSession(['locale' => 'ar'])->get(route('admin.hr.attendance.monthly', ['employee' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()->assertSee('الحضور الشهري')->assertSee('ساعات العمل العادية')->assertSee('حفظ الشهر')->assertSee('Nadir Zaman');
        $this->actingAs($this->admin())->withSession(['locale' => 'ar'])->get(route('admin.hr.attendance.monthly.rules'))->assertOk()->assertSee('قواعد الإدخال الشهري');
        $this->actingAs($this->admin())->withSession(['locale' => 'ar'])->get(route('admin.hr.attendance.index'))->assertOk()->assertSee('الإدخال الشهري');
    }
}
