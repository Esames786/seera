<?php

namespace App\Services\Payroll;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRecord;
use App\Support\Payroll\AttendancePayRules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns one employee's attendance of a payroll period into money under the
 * attendance pay rules in force. Pure arithmetic on stored records; the result
 * is written to the payroll row by Process and never recalculated afterwards.
 */
class AttendancePayCalculator
{
    /**
     * @return array{
     *     overtime_records_amount: float, attendance_overtime_amount: float, overtime_amount: float,
     *     absence_days: float, absence_deduction: float, late_deduction: float, fixed_deductions: float,
     *     total_deductions: float, gross_amount: float, net_amount: float, daily_rate: float, hourly_rate: float,
     *     totals: array<string, int>, notes: ?string
     * }
     */
    public function forEmployee(AttendancePayRules $rules, Employee $employee, Carbon $periodStart, Carbon $periodEnd, float $basic, float $allowances, float $fixedDeductions): array
    {
        $attendance = $employee->attendanceRecords()->with('shift')
            ->whereDate('attendance_date', '>=', $periodStart)
            ->whereDate('attendance_date', '<=', $periodEnd)->get();
        $overtimeRecords = OvertimeRecord::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('overtime_date', '>=', $periodStart)
            ->whereDate('overtime_date', '<=', $periodEnd)->get();
        $unpaidLeaveDays = $rules->enabled() && $rules->get('deduct_unpaid_leave')
            ? $this->unpaidLeaveDays($employee, $periodStart, $periodEnd)
            : 0.0;

        return $this->calculate($rules, $periodStart, $periodEnd, $basic, $allowances, $fixedDeductions, $attendance, $overtimeRecords, $unpaidLeaveDays);
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $attendance
     * @param  Collection<int, OvertimeRecord>  $overtimeRecords
     * @return array<string, mixed>
     */
    public function calculate(AttendancePayRules $rules, Carbon $periodStart, Carbon $periodEnd, float $basic, float $allowances, float $fixedDeductions, Collection $attendance, Collection $overtimeRecords, float $unpaidLeaveDays = 0.0): array
    {
        $totals = AttendanceRecord::summarize($attendance);
        $recordsOvertime = round((float) $overtimeRecords->sum('amount'), 2);

        if (! $rules->enabled()) {
            $gross = $basic + $allowances + $recordsOvertime;

            return $this->result($recordsOvertime, 0.0, 0.0, 0.0, 0.0, $fixedDeductions, $gross, 0.0, 0.0, $totals, null);
        }

        $v = $rules->values;
        $daysInMonth = match ($v['month_basis']) {
            'fixed30' => 30,
            'working' => max(1, (int) $v['working_days_per_month']),
            default => max(1, $periodStart->diffInDays($periodEnd) + 1),
        };
        $absenceWage = $v['absence_base'] === 'gross' ? $basic + $allowances : $basic;
        $dailyRate = $absenceWage / $daysInMonth;
        $hourlyRate = $dailyRate / max(1, (int) $v['hours_per_day']);
        $notes = [];

        // Absence: absent days, half days, unpaid leave and (optionally) days with no record at all.
        $absenceDays = 0.0;
        if ($v['deduct_absent'] && $totals['absent'] > 0) {
            $absenceDays += $totals['absent'];
            $notes[] = $totals['absent'].' absent';
        }
        if ($v['deduct_half_day'] && $totals['half_day'] > 0) {
            $absenceDays += 0.5 * $totals['half_day'];
            $notes[] = $totals['half_day'].' half day';
        }
        if ($v['deduct_unpaid_leave'] && $unpaidLeaveDays > 0) {
            $absenceDays += $unpaidLeaveDays;
            $notes[] = rtrim(rtrim(number_format($unpaidLeaveDays, 1, '.', ''), '0'), '.').' unpaid leave';
        }
        if ($v['missing_days'] === 'absent') {
            $missing = max(0, ($periodStart->diffInDays($periodEnd) + 1) - $totals['recorded_days']);
            if ($missing > 0) {
                $absenceDays += $missing;
                $notes[] = $missing.' without record';
            }
        }
        $absenceDeduction = round($absenceDays * $dailyRate, 2);

        // Late arrivals.
        $lateDeduction = 0.0;
        if ($v['late_rule'] === 'minutes' && $totals['late_minutes'] > 0) {
            $lateDeduction = round($totals['late_minutes'] * $hourlyRate / 60, 2);
            $notes[] = $totals['late_minutes'].' late min';
        } elseif ($v['late_rule'] === 'days' && $totals['late'] > 0) {
            $lateDays = intdiv($totals['late'], max(1, (int) $v['late_days_per_absence']));
            if ($lateDays > 0) {
                $lateDeduction = round($lateDays * $dailyRate, 2);
                $notes[] = $totals['late'].' late days = '.$lateDays.' day';
            }
        }

        // Overtime: from attendance (plus approved records not already linked to attendance) or records only.
        $attendanceOvertime = 0.0;
        $overtimeFromRecords = $recordsOvertime;
        if ($v['overtime_rule'] === 'attendance') {
            $overtimeWage = $v['overtime_base'] === 'gross' ? $basic + $allowances : $basic;
            $overtimeHourly = $overtimeWage / $daysInMonth / max(1, (int) $v['hours_per_day']);
            $attendanceOvertime = round($totals['overtime_minutes'] / 60 * $overtimeHourly * (float) $v['overtime_multiplier'], 2);
            $attendanceIds = $attendance->pluck('id')->all();
            $overtimeFromRecords = round((float) $overtimeRecords->reject(fn (OvertimeRecord $r) => $r->attendance_record_id && in_array($r->attendance_record_id, $attendanceIds, true))->sum('amount'), 2);
            if ($totals['overtime_minutes'] > 0) {
                $notes[] = sprintf('%d:%02d overtime h × %s', intdiv($totals['overtime_minutes'], 60), $totals['overtime_minutes'] % 60, rtrim(rtrim(number_format((float) $v['overtime_multiplier'], 2, '.', ''), '0'), '.'));
            }
        }

        $gross = $basic + $allowances + $overtimeFromRecords + $attendanceOvertime;
        $deductions = $fixedDeductions + $absenceDeduction + $lateDeduction;
        if ($deductions > $gross) {
            // Net pay never goes below zero; the row says so and HR reviews it before approval.
            $notes[] = 'deductions limited to gross';
            $deductions = $gross;
        }
        $summary = 'Daily rate '.number_format($dailyRate, 2).' ('.($v['month_basis'] === 'fixed30' ? '÷30' : '÷'.$daysInMonth).', '.($v['absence_base'] === 'gross' ? 'basic + allowances' : 'basic').')';

        return $this->result($overtimeFromRecords, $attendanceOvertime, $absenceDays, $absenceDeduction, $lateDeduction, $fixedDeductions, $gross, $dailyRate, $hourlyRate, $totals, $notes ? $summary.'; '.implode(', ', $notes) : $summary, $deductions);
    }

    /** Approved unpaid leave days that fall inside the period. */
    public function unpaidLeaveDays(Employee $employee, Carbon $periodStart, Carbon $periodEnd): float
    {
        $days = 0.0;
        $requests = LeaveRequest::with('leaveType')->where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $periodEnd)->whereDate('end_date', '>=', $periodStart)->get();
        foreach ($requests as $request) {
            if ($request->leaveType && ! $request->leaveType->is_paid) {
                $from = Carbon::parse($request->start_date)->max($periodStart);
                $to = Carbon::parse($request->end_date)->min($periodEnd);
                $days += $from->diffInDays($to) + 1;
            }
        }

        return $days;
    }

    /** @param array<string, int> $totals */
    private function result(float $recordsOvertime, float $attendanceOvertime, float $absenceDays, float $absenceDeduction, float $lateDeduction, float $fixed, float $gross, float $dailyRate, float $hourlyRate, array $totals, ?string $notes, ?float $deductions = null): array
    {
        $deductions = round($deductions ?? ($fixed + $absenceDeduction + $lateDeduction), 2);
        $gross = round($gross, 2);

        return [
            'overtime_records_amount' => round($recordsOvertime, 2),
            'attendance_overtime_amount' => round($attendanceOvertime, 2),
            'overtime_amount' => round($recordsOvertime + $attendanceOvertime, 2),
            'absence_days' => round($absenceDays, 2),
            'absence_deduction' => round($absenceDeduction, 2),
            'late_deduction' => round($lateDeduction, 2),
            'fixed_deductions' => round($fixed, 2),
            'total_deductions' => $deductions,
            'gross_amount' => $gross,
            'net_amount' => round($gross - $deductions, 2),
            'daily_rate' => round($dailyRate, 2),
            'hourly_rate' => round($hourlyRate, 2),
            'totals' => $totals,
            'notes' => $notes,
        ];
    }
}
