<?php

namespace App\Support\Payroll;

use App\Models\AppSetting;

/**
 * Attendance pay rules (client request, December 2026). One company-wide rule set,
 * stored in app_settings under KEY and edited from HR → Payroll → Pay Rules by anyone
 * with Payroll edit. The shipped defaults (Saudi practice: 30-day month, 8-hour day,
 * absence on the full wage, overtime on the basic wage at 1.5) apply until changed.
 * Payroll Process reads the rules at that moment and stores the resulting amounts on
 * the row, so an approved run never changes when a rule changes later.
 */
final class AttendancePayRules
{
    public const KEY = 'payroll.attendance_rules';

    public const DEFAULTS = [
        'enabled' => true,
        // fixed30: every month has 30 days (daily rate = monthly wage / 30). calendar: the real number of days.
        // working: the company's working days a month (26 = 30 days minus Fridays), so hourly = wage / (26 × hours).
        'month_basis' => 'fixed30',
        'working_days_per_month' => 26,
        'hours_per_day' => 8,
        // Wage the daily / hourly rate for absence and late deductions is taken from: gross = basic + allowances.
        'absence_base' => 'gross',
        'deduct_absent' => true,
        'deduct_half_day' => true,
        'deduct_unpaid_leave' => true,
        // ignore: a day without an attendance record is not deducted. absent: it counts as an absent day.
        'missing_days' => 'ignore',
        // minutes: late minutes × the minute rate. days: every N late days = one absent day. none: no late deduction.
        'late_rule' => 'minutes',
        'late_days_per_absence' => 3,
        // attendance: overtime minutes recorded on attendance × the hourly rate × multiplier, plus approved overtime
        // records that are not linked to an attendance record. records: approved overtime records only.
        'overtime_rule' => 'attendance',
        'overtime_base' => 'basic',
        'overtime_multiplier' => 1.5,
    ];

    public const OPTIONS = [
        'month_basis' => ['fixed30', 'calendar', 'working'],
        'absence_base' => ['gross', 'basic'],
        'missing_days' => ['ignore', 'absent'],
        'late_rule' => ['minutes', 'days', 'none'],
        'overtime_rule' => ['attendance', 'records'],
        'overtime_base' => ['basic', 'gross'],
    ];

    /** @param array<string, mixed> $values */
    private function __construct(public readonly array $values) {}

    /** The rules in force now: stored values over the defaults. */
    public static function current(): self
    {
        $stored = AppSetting::get(self::KEY, []);

        return new self(self::normalize(is_array($stored) ? $stored : []));
    }

    public static function defaults(): self
    {
        return new self(self::DEFAULTS);
    }

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        return new self(self::normalize($values));
    }

    public function save(?int $userId): void
    {
        AppSetting::put(self::KEY, $this->values, $userId);
    }

    public static function restoreDefaults(): void
    {
        AppSetting::forget(self::KEY);
    }

    public function isDefault(): bool
    {
        return $this->values == self::DEFAULTS;
    }

    public function get(string $key): mixed
    {
        return $this->values[$key];
    }

    public function enabled(): bool
    {
        return (bool) $this->values['enabled'];
    }

    /** @return array<string, array<int, string>> validation rules for the settings form */
    public static function validationRules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'month_basis' => ['required', 'in:fixed30,calendar,working'],
            'working_days_per_month' => ['required', 'integer', 'min:1', 'max:31'],
            'hours_per_day' => ['required', 'integer', 'min:1', 'max:24'],
            'absence_base' => ['required', 'in:gross,basic'],
            'deduct_absent' => ['required', 'boolean'],
            'deduct_half_day' => ['required', 'boolean'],
            'deduct_unpaid_leave' => ['required', 'boolean'],
            'missing_days' => ['required', 'in:ignore,absent'],
            'late_rule' => ['required', 'in:minutes,days,none'],
            'late_days_per_absence' => ['required', 'integer', 'min:1', 'max:31'],
            'overtime_rule' => ['required', 'in:attendance,records'],
            'overtime_base' => ['required', 'in:basic,gross'],
            'overtime_multiplier' => ['required', 'numeric', 'min:1', 'max:3'],
        ];
    }

    /**
     * One-line summary of the rules as translatable parts: [template, parameters] pairs
     * for __() in the views; summaryText() renders them in English for the activity log.
     *
     * @return array<int, array{0: string, 1: array<string, string|int>}>
     */
    public function summaryParts(): array
    {
        if (! $this->enabled()) {
            return [['Attendance pay rules are switched off: pay = basic + allowances + approved overtime − fixed deductions.', []]];
        }
        $v = $this->values;
        $multiplier = rtrim(rtrim(number_format((float) $v['overtime_multiplier'], 2, '.', ''), '0'), '.');
        $parts = [
            match ($v['month_basis']) {
                'fixed30' => ['Daily rate = monthly wage ÷ 30', []],
                'working' => ['Daily rate = monthly wage ÷ :days working days', ['days' => $v['working_days_per_month']]],
                default => ['Daily rate = monthly wage ÷ days in the month', []],
            },
            ['Hourly rate = daily rate ÷ :hours', ['hours' => $v['hours_per_day']]],
            [$v['absence_base'] === 'gross' ? 'Absence on basic + allowances' : 'Absence on basic salary only', []],
        ];
        $parts[] = match ($v['late_rule']) {
            'minutes' => ['Late: minutes × minute rate', []],
            'days' => ['Late: every :n late days = 1 absent day', ['n' => $v['late_days_per_absence']]],
            default => ['Late: no deduction', []],
        };
        $parts[] = $v['overtime_rule'] === 'attendance'
            ? [$v['overtime_base'] === 'basic' ? 'Overtime: attendance minutes × hourly rate on basic × :m' : 'Overtime: attendance minutes × hourly rate on basic + allowances × :m', ['m' => $multiplier]]
            : ['Overtime: approved overtime records only', []];

        return $parts;
    }

    public function summaryText(): string
    {
        return implode('; ', array_map(
            fn (array $part) => strtr($part[0], array_combine(array_map(fn ($k) => ':'.$k, array_keys($part[1])), array_values($part[1]))),
            $this->summaryParts()
        ));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function normalize(array $values): array
    {
        $out = self::DEFAULTS;
        foreach (self::DEFAULTS as $key => $default) {
            if (! array_key_exists($key, $values)) {
                continue;
            }
            $value = $values[$key];
            $out[$key] = match (true) {
                is_bool($default) => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                is_int($default) => max(1, (int) $value),
                is_float($default) => round(max(1.0, (float) $value), 2),
                default => in_array($value, self::OPTIONS[$key] ?? [$default], true) ? $value : $default,
            };
        }

        return $out;
    }
}
