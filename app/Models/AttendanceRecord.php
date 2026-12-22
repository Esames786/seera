<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    public const STATUSES = ['present', 'late', 'absent', 'leave', 'half day'];

    /** Sources HR may type on a manual record. `gps` is written by the mobile runtime only. */
    public const SOURCES = ['manual', 'mobile', 'offline'];

    public const SOURCE_GPS = 'gps';

    /** Written by the offline sync runtime: captured on the device, validated and recorded by the server later. */
    public const SOURCE_GPS_OFFLINE = 'gps_offline';

    public const RUNTIME_SOURCES = [self::SOURCE_GPS, self::SOURCE_GPS_OFFLINE];

    /** Labels HR may type on a manual record. The runtime adds its own computed values below. */
    public const GEOFENCE_STATUSES = ['inside', 'outside', 'unknown'];

    public const GEOFENCE_INSIDE = 'inside';

    public const GEOFENCE_OUTSIDE = 'outside';

    public const GEOFENCE_NOT_ENFORCED = 'not_enforced';

    public const GEOFENCE_LOCATION_UNAVAILABLE = 'location_unavailable';

    protected $fillable = [
        'employee_id', 'project_id', 'site_id', 'shift_id', 'attendance_date',
        'check_in', 'check_out', 'late_minutes', 'overtime_minutes',
        'status', 'source', 'geofence_status', 'remarks',
        'check_in_latitude', 'check_in_longitude', 'check_in_accuracy_meters', 'check_in_distance_meters', 'check_in_geofence_status', 'check_in_recorded_at',
        'check_out_latitude', 'check_out_longitude', 'check_out_accuracy_meters', 'check_out_distance_meters', 'check_out_geofence_status', 'check_out_recorded_at',
        'check_in_captured_at', 'check_in_client_uuid', 'check_out_captured_at', 'check_out_client_uuid',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_recorded_at' => 'datetime',
            'check_out_recorded_at' => 'datetime',
            'check_in_captured_at' => 'datetime',
            'check_out_captured_at' => 'datetime',
        ];
    }

    /** True for records written by the location-validated mobile runtime (online or synced from offline). */
    public function isGpsRecord(): bool
    {
        return in_array($this->source, self::RUNTIME_SOURCES, true);
    }

    public function isOfflineSynced(): bool
    {
        return $this->source === self::SOURCE_GPS_OFFLINE;
    }

    /**
     * Minutes worked: check-out minus check-in minus the shift break; a check-out earlier than
     * the check-in is read as the next calendar day. Null when either time is missing.
     */
    public function workedMinutes(): ?int
    {
        if (! $this->check_in || ! $this->check_out) {
            return null;
        }
        $toMinutes = function (string $time): int {
            [$h, $m] = array_map('intval', array_pad(explode(':', $time), 2, 0));

            return $h * 60 + $m;
        };
        $minutes = $toMinutes((string) $this->check_out) - $toMinutes((string) $this->check_in);
        if ($minutes < 0) {
            $minutes += 24 * 60;
        }
        $break = (int) ($this->shift?->break_minutes ?? 0);

        return max(0, $minutes - min($break, $minutes));
    }

    /**
     * Day and minute totals of a set of records (one employee, one period).
     *
     * @param  \Illuminate\Support\Collection<int, self>  $records
     * @return array{present: int, late: int, absent: int, leave: int, half_day: int, recorded_days: int, late_minutes: int, overtime_minutes: int, worked_minutes: int}
     */
    public static function summarize(\Illuminate\Support\Collection $records): array
    {
        $count = fn (string $status) => $records->where('status', $status)->count();

        return [
            'present' => $count('present'), 'late' => $count('late'), 'absent' => $count('absent'), 'leave' => $count('leave'), 'half_day' => $count('half day'),
            'recorded_days' => $records->pluck('attendance_date')->map(fn ($d) => $d?->toDateString())->filter()->unique()->count(),
            'late_minutes' => (int) $records->sum('late_minutes'),
            'overtime_minutes' => (int) $records->sum('overtime_minutes'),
            'worked_minutes' => (int) $records->sum(fn (self $record) => $record->workedMinutes() ?? 0),
        ];
    }

    public function isOpenForCheckOut(): bool
    {
        return $this->isGpsRecord() && $this->check_in !== null && $this->check_out === null;
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            self::SOURCE_GPS => 'GPS / Mobile',
            self::SOURCE_GPS_OFFLINE => 'Offline GPS / Synchronized',
            'manual' => 'Manual',
            'mobile' => 'Mobile (typed)',
            'offline' => 'Offline (typed)',
            default => ucfirst((string) $this->source),
        };
    }

    public static function geofenceLabel(?string $status): string
    {
        return match ($status) {
            self::GEOFENCE_INSIDE => 'Inside',
            self::GEOFENCE_OUTSIDE => 'Outside',
            self::GEOFENCE_NOT_ENFORCED => 'Not enforced',
            self::GEOFENCE_LOCATION_UNAVAILABLE => 'Site location unavailable',
            'unknown' => 'Unknown',
            null, '' => '-',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function overtimeRecords()
    {
        return $this->hasMany(OvertimeRecord::class);
    }
}
