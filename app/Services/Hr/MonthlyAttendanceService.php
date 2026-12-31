<?php

namespace App\Services\Hr;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Support\Hr\MonthlyAttendanceRules;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Month-at-a-time attendance entry (client request, December 2026): one screen with every
 * day of the month for one employee. Days are typed either as hours (Regular Hours / Over
 * Time, like the paper timesheet) or as check-in / check-out; both write ordinary attendance
 * records, so the attendance sheet, payroll and the HR dashboard read them unchanged.
 * Records captured by the GPS runtime are shown but never rewritten here.
 */
class MonthlyAttendanceService
{
    public const REMARK = 'Monthly attendance entry';

    public const STATUSES = ['present', 'late', 'absent', 'leave', 'half day'];

    /**
     * One row per calendar day with the record of that day (if any) and what the inputs should show.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(Employee $employee, Carbon $from, MonthlyAttendanceRules $rules): Collection
    {
        $to = $from->copy()->endOfMonth();
        $records = AttendanceRecord::withoutGlobalScopes()->with('shift')
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', '>=', $from->toDateString())->whereDate('attendance_date', '<=', $to->toDateString())
            ->orderBy('attendance_date')->orderBy('id')->get()
            ->keyBy(fn (AttendanceRecord $record) => $record->attendance_date->toDateString());
        $off = $rules->offWeekdays();
        $today = now()->toDateString();

        return collect(CarbonPeriod::create($from, $to)->toArray())->map(function ($day) use ($records, $off, $today) {
            $date = Carbon::instance($day);
            $key = $date->toDateString();
            /** @var AttendanceRecord|null $record */
            $record = $records->get($key);
            $minutes = $record?->workedMinutes();

            return [
                'date' => $date,
                'key' => $key,
                'is_off' => in_array($date->dayOfWeekIso, $off, true),
                'is_future' => $key > $today,
                'record' => $record,
                'locked' => (bool) $record?->isGpsRecord(),
                'status' => $record?->status,
                'check_in' => $record?->check_in ? substr((string) $record->check_in, 0, 5) : '',
                'check_out' => $record?->check_out ? substr((string) $record->check_out, 0, 5) : '',
                'regular' => $minutes === null ? '' : self::hours($minutes),
                'overtime' => $record && (int) $record->overtime_minutes > 0 ? self::hours((int) $record->overtime_minutes) : '',
                'worked_minutes' => (int) ($minutes ?? 0),
            ];
        })->values();
    }

    /**
     * Save the typed month. $days is keyed by date: ['status' => ?, 'regular' => ?, 'overtime' => ?, 'check_in' => ?, 'check_out' => ?].
     * A day with no status and no hours / times clears the manual record of that day. GPS records and future days are skipped.
     *
     * @param  array<string, array<string, mixed>>  $days
     * @return array{saved: int, cleared: int, skipped: int}
     */
    public function save(Employee $employee, Carbon $from, string $mode, array $days, MonthlyAttendanceRules $rules): array
    {
        $result = ['saved' => 0, 'cleared' => 0, 'skipped' => 0];
        foreach ($this->rows($employee, $from, $rules) as $row) {
            $input = $days[$row['key']] ?? null;
            if ($input === null || $row['is_future']) {
                continue;
            }
            if ($row['locked']) {
                $result['skipped']++;

                continue;
            }
            $attributes = $this->attributesFor($mode, $input, $rules);
            /** @var AttendanceRecord|null $record */
            $record = $row['record'];
            if ($attributes === null) {
                if ($record) {
                    $record->delete();
                    $result['cleared']++;
                }

                continue;
            }
            if ($record) {
                $record->fill($attributes)->save();
            } else {
                AttendanceRecord::create([
                    'employee_id' => $employee->id,
                    'attendance_date' => $row['key'],
                    'project_id' => $employee->project_id,
                    'site_id' => null,
                    'shift_id' => null,
                    'late_minutes' => 0,
                    'source' => 'manual',
                    'geofence_status' => 'unknown',
                    'remarks' => self::REMARK,
                ] + $attributes);
            }
            $result['saved']++;
        }

        return $result;
    }

    /**
     * The record columns a typed day becomes, or null when the day is blank (nothing to keep).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>|null
     */
    private function attributesFor(string $mode, array $input, MonthlyAttendanceRules $rules): ?array
    {
        $status = trim((string) ($input['status'] ?? ''));
        $overtime = self::number($input['overtime'] ?? null);
        if ($mode === 'times') {
            $checkIn = self::time($input['check_in'] ?? null);
            $checkOut = self::time($input['check_out'] ?? null);
            if ($status === '' && $checkIn === null && $checkOut === null && $overtime <= 0) {
                return null;
            }
            if ($status === '') {
                $status = 'present';
            }
        } else {
            $regular = self::number($input['regular'] ?? null);
            if ($status === '' && $regular <= 0 && $overtime <= 0) {
                return null;
            }
            if ($status === '') {
                $status = 'present';
            }
            $worksToday = $regular > 0 && ! in_array($status, ['absent', 'leave'], true);
            $checkIn = $worksToday ? $rules->get('day_start') : null;
            $checkOut = $worksToday ? $rules->checkOutAfter($regular) : null;
        }
        if (in_array($status, ['absent', 'leave'], true)) {
            $checkIn = $checkOut = null;
            $overtime = 0.0;
        }

        $attributes = [
            'status' => $status,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'overtime_minutes' => (int) round($overtime * 60),
        ];
        if ($mode !== 'times') {
            // Hours typed here are the whole day: a shift break would otherwise be subtracted from them.
            $attributes['shift_id'] = null;
        }

        return $attributes;
    }

    /** Minutes as decimal hours for an input: 390 → 6.5, 600 → 10. */
    public static function hours(int $minutes): string
    {
        return rtrim(rtrim(number_format($minutes / 60, 2, '.', ''), '0'), '.');
    }

    private static function number(mixed $value): float
    {
        return is_numeric($value) ? max(0.0, (float) $value) : 0.0;
    }

    private static function time(mixed $value): ?string
    {
        $value = trim((string) $value);

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : null;
    }
}
