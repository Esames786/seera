<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceSheetTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());
        $this->employee = Employee::firstOrFail();
        $this->employee->attendanceRecords()->delete();
        $this->shift = Shift::firstOrCreate(['code' => 'SHEET-DAY'], ['name' => 'Sheet day shift', 'start_time' => '08:00', 'end_time' => '17:00', 'break_minutes' => 60, 'grace_minutes' => 10, 'overtime_after_minutes' => 30, 'status' => 'active']);
    }

    private function record(string $date, ?string $in, ?string $out, string $status = 'present', int $late = 0, int $overtime = 0): AttendanceRecord
    {
        return $this->employee->attendanceRecords()->create([
            'attendance_date' => $date, 'shift_id' => $this->shift->id, 'check_in' => $in, 'check_out' => $out,
            'late_minutes' => $late, 'overtime_minutes' => $overtime, 'status' => $status, 'source' => 'manual',
        ]);
    }

    public function test_worked_minutes_subtract_the_break_and_handle_overnight_and_missing_times(): void
    {
        $this->assertSame(13 * 60, $this->record('2026-12-01', '08:00:00', '22:00:00')->workedMinutes(), '14 hours minus the 60-minute break');
        $this->assertSame(7 * 60, $this->record('2026-12-02', '22:00:00', '06:00:00')->workedMinutes(), 'overnight: 8 hours minus the break');
        $this->assertNull($this->record('2026-12-03', '08:00:00', null)->workedMinutes());
        $this->assertSame(0, $this->record('2026-12-04', '08:00:00', '08:30:00')->workedMinutes(), 'never negative');
        $noShift = $this->employee->attendanceRecords()->create(['attendance_date' => '2026-12-05', 'check_in' => '09:00', 'check_out' => '12:30', 'late_minutes' => 0, 'overtime_minutes' => 0, 'status' => 'present', 'source' => 'manual']);
        $this->assertSame(210, $noShift->workedMinutes(), 'no shift: no break deducted');
    }

    public function test_monthly_sheet_shows_every_day_of_the_month_with_hours_and_totals(): void
    {
        $this->record('2026-12-01', '08:00:00', '22:00:00');
        $this->record('2026-12-02', '08:30:00', '17:00:00', 'late', 30);
        $this->record('2026-12-03', null, null, 'absent');
        $this->record('2026-12-04', null, null, 'leave');
        $this->record('2026-12-07', '08:00:00', '19:00:00', 'present', 0, 120);
        $this->record('2026-11-30', '08:00:00', '17:00:00'); // previous month, excluded

        $response = $this->get(route('admin.hr.attendance.sheet', [$this->employee, 'month' => '2026-12']))->assertOk();
        $response->assertSee('Attendance Sheet: '.$this->employee->name)->assertSee('December 2026')
            ->assertSee('2026-12-01')->assertSee('2026-12-31')->assertDontSee('2026-11-30')
            ->assertSee('13:00')      // 1 Dec hours
            ->assertSee('10:00')      // 7 Dec hours (11h minus break)
            ->assertSee('Recorded days: 5 / 31');
        $summary = AttendanceRecord::summarize($this->employee->attendanceRecords()->whereDate('attendance_date', '>=', '2026-12-01')->get());
        $this->assertSame(['present' => 2, 'late' => 1, 'absent' => 1, 'leave' => 1, 'half_day' => 0, 'recorded_days' => 5, 'late_minutes' => 30, 'overtime_minutes' => 120, 'worked_minutes' => 13 * 60 + 450 + 600], $summary);
        $this->get(route('admin.hr.attendance.sheet', [$this->employee, 'month' => 'bad']))->assertSessionHasErrors('month');
        $this->get(route('admin.hr.employees.show', $this->employee))->assertOk()->assertSee(route('admin.hr.attendance.sheet', [$this->employee, 'month' => now()->format('Y-m')]), false);
    }

    public function test_payroll_item_keeps_the_period_attendance_totals_without_changing_the_amounts(): void
    {
        $this->record('2026-12-01', '08:00:00', '22:00:00');
        $this->record('2026-12-02', '08:30:00', '17:00:00', 'late', 30);
        $this->record('2026-12-03', null, null, 'absent');
        $this->record('2026-12-07', '08:00:00', '19:00:00', 'present', 0, 120);
        $run = PayrollRun::create(['code' => 'PR-SHEET', 'payroll_month' => 12, 'payroll_year' => 2026, 'period_start' => '2026-12-01', 'period_end' => '2026-12-31', 'status' => 'draft', 'created_by' => auth()->id()]);
        $this->post(route('admin.hr.payroll.process', $run))->assertRedirect();
        $item = $run->items()->where('employee_id', $this->employee->id)->firstOrFail();
        $this->assertSame(3, $item->present_days, "present + late");
        $this->assertSame(1, $item->absent_days);
        $this->assertSame(30, $item->late_minutes);
        $this->assertSame(120, $item->attendance_overtime_minutes);
        $this->assertSame(13 * 60 + 450 + 600, $item->worked_minutes);
        // Phase 3 rule unchanged: gross = basic + allowances + approved overtime, net = gross - deductions; attendance totals never enter the amounts.
        $this->assertEqualsWithDelta((float) $item->basic_salary + (float) $item->total_allowances + (float) $item->overtime_amount, (float) $item->gross_amount, 0.01);
        $this->assertEqualsWithDelta((float) $item->gross_amount - (float) $item->total_deductions, (float) $item->net_amount, 0.01);
        $this->get(route('admin.hr.payroll.show', $run))->assertOk()->assertSee(route('admin.hr.attendance.sheet', [$this->employee, 'month' => '2026-12']), false);
    }

    public function test_sheet_requires_attendance_view_and_respects_record_scope(): void
    {
        $role = Role::create(['name' => 'Synthetic No Attendance', 'code' => 'SYN_NOATT', 'status' => 'active', 'access_scope' => 'Company Level']);
        $user = User::create(['name' => 'No Attendance', 'email' => 'no-att@example.test', 'password' => 'test-password', 'status' => 'active']);
        $user->roles()->attach($role, ['is_primary' => true]);
        $this->actingAs($user)->get(route('admin.hr.attendance.sheet', $this->employee))->assertForbidden();
    }
}
