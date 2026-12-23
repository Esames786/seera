<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A machine rented to a customer with its operator under one PO: the PO value, the
 * standard monthly hours (working days × hours per day) and the hourly rate derived
 * from them. Monthly timesheets bill the hours actually worked at that rate.
 */
class EquipmentRentalContract extends Model
{
    public const STATUSES = ['active' => 'Active', 'closed' => 'Closed'];

    protected $fillable = [
        'contract_number', 'equipment_asset_id', 'customer_id', 'project_id', 'operator_employee_id',
        'po_number', 'subject', 'po_value', 'working_days', 'hours_per_day', 'monthly_hours',
        'hourly_rate', 'overtime_rate', 'vat_rate', 'start_date', 'end_date', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'po_value' => 'decimal:2',
            'hours_per_day' => 'decimal:1',
            'monthly_hours' => 'decimal:2',
            'hourly_rate' => 'decimal:6',
            'overtime_rate' => 'decimal:6',
            'vat_rate' => 'decimal:2',
        ];
    }

    public static function nextNumber(int $year): string
    {
        return app(\App\Services\DocumentNumberService::class)
            ->next('rental-contract-'.$year, 'RC-'.$year.'-', 'equipment_rental_contracts', 'contract_number');
    }

    public function label(): string
    {
        return $this->contract_number.' · '.($this->asset?->label() ?? '').' · '.($this->customer?->name ?? '');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function timesheets(): HasMany
    {
        return $this->hasMany(EquipmentRentalTimesheet::class, 'contract_id');
    }
}
