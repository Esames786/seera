<?php

namespace App\Support\Equipment;

use App\Models\AppSetting;

/**
 * Rental timesheet rules (client request, December 2026): the company defaults a new
 * rental contract starts from and the rules every monthly timesheet follows. Stored in
 * app_settings under KEY and edited from Equipment → Timesheet Rules by anyone with
 * Equipment edit. The shipped defaults mirror the client's own timesheet: 26 working
 * days, 10 hours a day (260 hours a month), Friday off, VAT 15 %, overtime at the
 * same hourly rate, and the operator's attendance filled in from the hours.
 */
final class RentalTimesheetRules
{
    public const KEY = 'equipment.rental_timesheet_rules';

    public const DEFAULTS = [
        'working_days' => 26,
        'hours_per_day' => 10.0,
        // friday | saturday | friday_saturday | sunday | none: the days shown as off on every timesheet.
        'weekly_off' => 'friday',
        'vat_rate' => 15.0,
        // Overtime hours are billed at hourly rate × this factor (1 = the same rate).
        'overtime_multiplier' => 1.0,
        // Saving a timesheet writes the operator's attendance (hours worked and overtime) for the same days.
        'sync_attendance' => true,
        'subject' => 'Supply of Rental Machines',
    ];

    public const OPTIONS = [
        'weekly_off' => ['friday', 'saturday', 'friday_saturday', 'sunday', 'none'],
    ];

    /** @param array<string, mixed> $values */
    private function __construct(public readonly array $values) {}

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

    /** Standard hours of a month: working days × hours per day (26 × 10 = 260). */
    public function monthlyHours(): float
    {
        return round((int) $this->values['working_days'] * (float) $this->values['hours_per_day'], 2);
    }

    /** @return array<int, int> ISO weekday numbers (1 = Monday … 7 = Sunday) that are off. */
    public function offWeekdays(): array
    {
        return match ($this->values['weekly_off']) {
            'friday' => [5],
            'saturday' => [6],
            'friday_saturday' => [5, 6],
            'sunday' => [7],
            default => [],
        };
    }

    /** @return array<string, array<int, string>> */
    public static function validationRules(): array
    {
        return [
            'working_days' => ['required', 'integer', 'min:1', 'max:31'],
            'hours_per_day' => ['required', 'numeric', 'min:1', 'max:24'],
            'weekly_off' => ['required', 'in:friday,saturday,friday_saturday,sunday,none'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'overtime_multiplier' => ['required', 'numeric', 'min:1', 'max:3'],
            'sync_attendance' => ['required', 'boolean'],
            'subject' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: array<string, string|int|float>}> [template, params] pairs for __()
     */
    public function summaryParts(): array
    {
        $v = $this->values;
        $hours = rtrim(rtrim(number_format((float) $v['hours_per_day'], 1, '.', ''), '0'), '.');
        $parts = [
            ['Standard month = :days working days × :hours hours = :total hours', ['days' => $v['working_days'], 'hours' => $hours, 'total' => rtrim(rtrim(number_format($this->monthlyHours(), 2, '.', ''), '0'), '.')]],
            ['Hourly rate = PO value ÷ standard hours', []],
            [match ($v['weekly_off']) {
                'friday' => 'Friday off',
                'saturday' => 'Saturday off',
                'friday_saturday' => 'Friday and Saturday off',
                'sunday' => 'Sunday off',
                default => 'No weekly off day',
            }, []],
            ['VAT :rate %', ['rate' => rtrim(rtrim(number_format((float) $v['vat_rate'], 2, '.', ''), '0'), '.')]],
            (float) $v['overtime_multiplier'] == 1.0
                ? ['Overtime at the same hourly rate', []]
                : ['Overtime at hourly rate × :m', ['m' => rtrim(rtrim(number_format((float) $v['overtime_multiplier'], 2, '.', ''), '0'), '.')]],
            [$v['sync_attendance'] ? 'Operator attendance is filled in from the timesheet' : 'Operator attendance is not touched', []],
        ];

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
            $out[$key] = match ($key) {
                'working_days' => min(31, max(1, (int) $value)),
                'hours_per_day' => round(min(24.0, max(1.0, (float) $value)), 1),
                'vat_rate' => round(min(100.0, max(0.0, (float) $value)), 2),
                'overtime_multiplier' => round(min(3.0, max(1.0, (float) $value)), 2),
                'sync_attendance' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                'subject' => trim((string) $value) !== '' ? mb_substr(trim((string) $value), 0, 150) : $default,
                default => in_array($value, self::OPTIONS[$key] ?? [$default], true) ? $value : $default,
            };
        }

        return $out;
    }
}
