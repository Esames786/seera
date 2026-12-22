<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Exit / re-entry visa of an employee (client request, 18 December 2026). The alert lead
 * time follows the visa length: half the duration, capped at 30 days, so a 30-day visa
 * alerts 15 days before expiry and a 60-day or longer visa alerts 30 days before.
 */
class EmployeeVisa extends Model
{
    public const TYPES = ['single', 'multiple'];

    public const DURATIONS = [30, 60, 90, 120, 150, 180];

    public const STATUSES = ['active', 'used', 'expired', 'cancelled'];

    protected $fillable = [
        'employee_id', 'visa_type', 'duration_days', 'start_date', 'end_date',
        'visa_number', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_days' => 'integer',
        ];
    }

    public static function alertLeadDays(int $durationDays): int
    {
        $cap = max(1, (int) config('seera.hr_reminders.visa_alert_cap_days', 30));

        return max(1, min($cap, intdiv(max(0, $durationDays), 2)));
    }

    public function alertDate(): ?Carbon
    {
        return $this->end_date?->copy()->subDays(self::alertLeadDays((int) $this->duration_days));
    }

    /** Shown as a read-only column in the employee workspace panel. */
    public function getAlertDateAttribute(): ?Carbon
    {
        return $this->alertDate();
    }

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            'single' => 'Single entry',
            'multiple' => 'Multiple entry',
            default => (string) $type,
        };
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
