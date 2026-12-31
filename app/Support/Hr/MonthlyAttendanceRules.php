<?php

namespace App\Support\Hr;

use App\Models\AppSetting;

/**
 * Monthly attendance entry rules (client request, December 2026): the defaults the
 * month-at-a-time attendance screen starts from. Stored in app_settings under KEY and
 * edited from HR → Attendance → Monthly Entry Rules by anyone with Attendance edit.
 * Shipped defaults follow the client's paper timesheet: hours per day are typed
 * (10 a day), the day starts at 07:00, and Friday is the weekly off day.
 */
final class MonthlyAttendanceRules
{
    public const KEY = 'hr.monthly_attendance_rules';

    public const DEFAULTS = [
        // hours: type Regular Hours / Over Time per day (the paper timesheet). times: type Check In / Check Out per day.
        'entry_mode' => 'hours',
        // Check-in written when hours are typed; the check-out is this plus the hours.
        'day_start' => '07:00',
        // Hours the "Fill working days" button puts on every empty working day.
        'hours_per_day' => 10.0,
        // friday | saturday | friday_saturday | sunday | none: the days shown as off and skipped by "Fill working days".
        'weekly_off' => 'friday',
        // Employees may switch between hours and times on the screen; off = everyone uses entry_mode.
        'allow_mode_switch' => true,
    ];

    public const OPTIONS = [
        'entry_mode' => ['hours', 'times'],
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

    /** Check-out time for a day that starts at day_start and lasts the given hours (wraps past midnight). */
    public function checkOutAfter(float $hours, ?string $start = null): string
    {
        $start ??= $this->values['day_start'];
        [$h, $m] = array_map('intval', explode(':', $start));
        $minutes = $h * 60 + $m + (int) round($hours * 60);

        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }

    /** @return array<string, array<int, string>> */
    public static function validationRules(): array
    {
        return [
            'entry_mode' => ['required', 'in:hours,times'],
            'day_start' => ['required', 'date_format:H:i'],
            'hours_per_day' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'weekly_off' => ['required', 'in:friday,saturday,friday_saturday,sunday,none'],
            'allow_mode_switch' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: array<string, string|int|float>}> [template, params] pairs for __()
     */
    public function summaryParts(): array
    {
        $v = $this->values;
        $hours = rtrim(rtrim(number_format((float) $v['hours_per_day'], 1, '.', ''), '0'), '.');

        return [
            [$v['entry_mode'] === 'times' ? 'Days are entered as check-in and check-out' : 'Days are entered as hours (Regular Hours / Over Time)', []],
            ['Day starts at :time', ['time' => $v['day_start']]],
            ['Fill working days with :hours hours', ['hours' => $hours]],
            [match ($v['weekly_off']) {
                'friday' => 'Friday off',
                'saturday' => 'Saturday off',
                'friday_saturday' => 'Friday and Saturday off',
                'sunday' => 'Sunday off',
                default => 'No weekly off day',
            }, []],
            [$v['allow_mode_switch'] ? 'Users may switch between hours and times' : 'Users cannot switch the entry mode', []],
        ];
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
                'day_start' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $value) ? (string) $value : $default,
                'hours_per_day' => round(min(24.0, max(0.5, (float) $value)), 1),
                'allow_mode_switch' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                default => in_array($value, self::OPTIONS[$key] ?? [$default], true) ? $value : $default,
            };
        }

        return $out;
    }
}
