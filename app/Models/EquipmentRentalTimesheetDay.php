<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One calendar day of a rental timesheet: regular and overtime hours, or a weekly off day. */
class EquipmentRentalTimesheetDay extends Model
{
    protected $fillable = ['timesheet_id', 'work_date', 'regular_hours', 'overtime_hours', 'is_off'];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'regular_hours' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'is_off' => 'boolean',
        ];
    }

    public function timesheet(): BelongsTo
    {
        return $this->belongsTo(EquipmentRentalTimesheet::class, 'timesheet_id');
    }
}
