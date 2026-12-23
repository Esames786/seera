<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One month of a rental contract: hours per day, totals, the amount at the contract
 * rate, VAT, and the customer invoice raised from it. Draft → Approved → Invoiced;
 * an approved or invoiced timesheet is read-only.
 */
class EquipmentRentalTimesheet extends Model
{
    public const STATUSES = ['draft' => 'Draft', 'approved' => 'Approved', 'invoiced' => 'Invoiced'];

    protected $fillable = [
        'timesheet_number', 'contract_id', 'equipment_asset_id', 'customer_id', 'project_id', 'operator_employee_id',
        'period_start', 'period_end', 'regular_hours', 'overtime_hours', 'total_hours', 'hourly_rate', 'overtime_rate',
        'regular_amount', 'overtime_amount', 'taxable_amount', 'vat_rate', 'vat_amount', 'total_amount', 'status',
        'prepared_by', 'approved_by', 'approved_at', 'customer_invoice_id', 'attendance_synced_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'approved_at' => 'datetime',
            'attendance_synced_at' => 'datetime',
            'regular_hours' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'total_hours' => 'decimal:2',
            'hourly_rate' => 'decimal:6',
            'overtime_rate' => 'decimal:6',
            'regular_amount' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public static function nextNumber(int $year): string
    {
        return app(\App\Services\DocumentNumberService::class)
            ->next('rental-timesheet-'.$year, 'TS-'.$year.'-', 'equipment_rental_timesheets', 'timesheet_number');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isInvoiced(): bool
    {
        return $this->status === 'invoiced';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function monthLabel(): string
    {
        return $this->period_start->isoFormat('MMMM YYYY');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(EquipmentRentalContract::class, 'contract_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'operator_employee_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }

    public function days(): HasMany
    {
        return $this->hasMany(EquipmentRentalTimesheetDay::class, 'timesheet_id')->orderBy('work_date');
    }
}
