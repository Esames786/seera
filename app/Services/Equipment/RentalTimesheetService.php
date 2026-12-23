<?php

namespace App\Services\Equipment;

use App\Models\AttendanceRecord;
use App\Models\CustomerInvoice;
use App\Models\EquipmentRentalContract;
use App\Models\EquipmentRentalTimesheet;
use App\Models\EquipmentRentalTimesheetDay;
use App\Models\User;
use App\Support\Equipment\RentalTimesheetRules;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Rental timesheet lifecycle: open a month, save the hours, approve, raise the
 * customer invoice, and keep the operator's attendance in step with the hours.
 */
class RentalTimesheetService
{
    public const ATTENDANCE_TAG = 'Rental timesheet';

    /** Contract rates from the PO value and the standard hours. */
    public static function rates(float $poValue, int $workingDays, float $hoursPerDay, float $overtimeMultiplier): array
    {
        $monthlyHours = round($workingDays * $hoursPerDay, 2);
        // Six decimals so 18,000 ÷ 260 × 256.5 gives 17,757.69 exactly as on the client's sheet.
        $hourly = $monthlyHours > 0 ? round($poValue / $monthlyHours, 6) : 0.0;

        return [
            'monthly_hours' => $monthlyHours,
            'hourly_rate' => $hourly,
            'overtime_rate' => round($hourly * $overtimeMultiplier, 6),
        ];
    }

    /** Open (or return) the draft timesheet of a contract for the month containing $month. */
    public function open(EquipmentRentalContract $contract, Carbon $month, User $user, RentalTimesheetRules $rules): EquipmentRentalTimesheet
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        return DB::transaction(function () use ($contract, $start, $end, $user, $rules) {
            $existing = EquipmentRentalTimesheet::where('contract_id', $contract->id)->whereDate('period_start', $start->toDateString())->first();
            if ($existing) {
                return $existing;
            }
            $timesheet = EquipmentRentalTimesheet::create([
                'timesheet_number' => EquipmentRentalTimesheet::nextNumber((int) $start->year),
                'contract_id' => $contract->id,
                'equipment_asset_id' => $contract->equipment_asset_id,
                'customer_id' => $contract->customer_id,
                'project_id' => $contract->project_id,
                'operator_employee_id' => $contract->operator_employee_id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'hourly_rate' => $contract->hourly_rate,
                'overtime_rate' => $contract->overtime_rate,
                'vat_rate' => $contract->vat_rate,
                'status' => 'draft',
                'prepared_by' => $user->id,
            ]);
            $off = $rules->offWeekdays();
            foreach (CarbonPeriod::create($start, $end) as $day) {
                $timesheet->days()->create([
                    'work_date' => $day->toDateString(),
                    'regular_hours' => 0,
                    'overtime_hours' => 0,
                    'is_off' => in_array($day->isoWeekday(), $off, true),
                ]);
            }

            return $timesheet;
        });
    }

    /**
     * Save the hours of a draft timesheet and recompute its totals.
     *
     * @param  array<string, array{regular?: mixed, overtime?: mixed}>  $hours  keyed by Y-m-d
     */
    public function saveHours(EquipmentRentalTimesheet $timesheet, array $hours, ?string $notes, User $user, RentalTimesheetRules $rules): EquipmentRentalTimesheet
    {
        if (! $timesheet->isDraft()) {
            throw new RuntimeException('Only a draft timesheet can be changed.');
        }

        return DB::transaction(function () use ($timesheet, $hours, $notes, $user, $rules) {
            $regular = 0.0;
            $overtime = 0.0;
            foreach ($timesheet->days as $day) {
                $input = $hours[$day->work_date->toDateString()] ?? [];
                $day->regular_hours = round(max(0.0, (float) ($input['regular'] ?? 0)), 2);
                $day->overtime_hours = round(max(0.0, (float) ($input['overtime'] ?? 0)), 2);
                $day->save();
                $regular += (float) $day->regular_hours;
                $overtime += (float) $day->overtime_hours;
            }
            $regularAmount = round($regular * (float) $timesheet->hourly_rate, 2);
            $overtimeAmount = round($overtime * (float) $timesheet->overtime_rate, 2);
            $taxable = round($regularAmount + $overtimeAmount, 2);
            $vat = round($taxable * (float) $timesheet->vat_rate / 100, 2);
            $timesheet->fill([
                'regular_hours' => round($regular, 2),
                'overtime_hours' => round($overtime, 2),
                'total_hours' => round($regular + $overtime, 2),
                'regular_amount' => $regularAmount,
                'overtime_amount' => $overtimeAmount,
                'taxable_amount' => $taxable,
                'vat_amount' => $vat,
                'total_amount' => round($taxable + $vat, 2),
                'notes' => $notes,
                'prepared_by' => $user->id,
            ])->save();

            if ($rules->get('sync_attendance') && $timesheet->operator_employee_id) {
                $this->syncAttendance($timesheet);
            }

            return $timesheet->fresh(['days']);
        });
    }

    /**
     * Write the operator's attendance from the timesheet: one present record per day with
     * hours (check-in 07:00, check-out after the regular hours, overtime in minutes). Only
     * records this timesheet wrote are replaced; a GPS record or a record HR typed is kept.
     */
    public function syncAttendance(EquipmentRentalTimesheet $timesheet): void
    {
        $tag = self::ATTENDANCE_TAG.' '.$timesheet->timesheet_number;
        $employeeId = $timesheet->operator_employee_id;
        foreach ($timesheet->days as $day) {
            $date = $day->work_date;
            if ($date->isFuture()) {
                continue;
            }
            $record = AttendanceRecord::withoutGlobalScopes()->where('employee_id', $employeeId)->whereDate('attendance_date', $date->toDateString())->first();
            $ownRecord = $record && str_starts_with((string) $record->remarks, $tag);
            if ($record && ! $ownRecord) {
                continue;
            }
            $minutes = (int) round((float) $day->regular_hours * 60);
            if ($minutes <= 0) {
                $record?->delete();

                continue;
            }
            $checkOut = sprintf('%02d:%02d', intdiv(7 * 60 + $minutes, 60) % 24, (7 * 60 + $minutes) % 60);
            // The record found above is updated in place (the stored date carries a time part, so a plain
            // updateOrCreate lookup would miss it and hit the unique employee + date index).
            $attributes = [
                'project_id' => $timesheet->project_id,
                'shift_id' => null,
                'check_in' => '07:00',
                'check_out' => $checkOut,
                'late_minutes' => 0,
                'overtime_minutes' => (int) round((float) $day->overtime_hours * 60),
                'status' => 'present',
                'source' => 'manual',
                'geofence_status' => 'unknown',
                'remarks' => $tag.' · '.rtrim(rtrim(number_format((float) $day->regular_hours, 2, '.', ''), '0'), '.').' h on '.($timesheet->asset?->asset_code ?? 'equipment'),
            ];
            if ($record) {
                $record->fill($attributes)->save();
            } else {
                AttendanceRecord::create(['employee_id' => $employeeId, 'attendance_date' => $date->toDateString()] + $attributes);
            }
        }
        $timesheet->forceFill(['attendance_synced_at' => now()])->save();
    }

    public function approve(EquipmentRentalTimesheet $timesheet, User $user): void
    {
        if (! $timesheet->isDraft()) {
            throw new RuntimeException('Only a draft timesheet can be approved.');
        }
        if ((float) $timesheet->total_hours <= 0) {
            throw new RuntimeException('Enter the hours before approving the timesheet.');
        }
        $timesheet->forceFill(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()])->save();
    }

    public function reopen(EquipmentRentalTimesheet $timesheet): void
    {
        if (! $timesheet->isApproved()) {
            throw new RuntimeException('Only an approved timesheet that has no invoice can be reopened.');
        }
        $timesheet->forceFill(['status' => 'draft', 'approved_by' => null, 'approved_at' => null])->save();
    }

    /** Raise the draft customer invoice of an approved timesheet: one line for regular hours, one for overtime. */
    public function createInvoice(EquipmentRentalTimesheet $timesheet, User $user): CustomerInvoice
    {
        if (! $timesheet->isApproved()) {
            throw new RuntimeException('Approve the timesheet before creating its invoice.');
        }

        return DB::transaction(function () use ($timesheet) {
            $timesheet->loadMissing(['asset', 'contract', 'operator']);
            $vatRate = (float) $timesheet->vat_rate;
            $label = trim(($timesheet->asset?->name ?? 'Equipment').' '.($timesheet->asset?->registration_number ? '('.$timesheet->asset->registration_number.')' : ''));
            $period = $timesheet->period_start->isoFormat('MMM YYYY');
            $lines = [];
            if ((float) $timesheet->regular_hours > 0) {
                $lines[] = $this->line('Rental '.$label.' - '.$period.' - regular hours', (float) $timesheet->regular_hours, (float) $timesheet->hourly_rate, $vatRate);
            }
            if ((float) $timesheet->overtime_hours > 0) {
                $lines[] = $this->line('Rental '.$label.' - '.$period.' - overtime hours', (float) $timesheet->overtime_hours, (float) $timesheet->overtime_rate, $vatRate);
            }
            if ($lines === []) {
                throw new RuntimeException('The timesheet has no hours to invoice.');
            }
            $taxable = round(array_sum(array_column($lines, 'taxable_amount')), 2);
            $vat = round(array_sum(array_column($lines, 'vat_amount')), 2);
            $today = now();
            $invoice = CustomerInvoice::create([
                'customer_id' => $timesheet->customer_id,
                'invoice_number' => CustomerInvoice::nextNumber((int) $today->year),
                'invoice_type' => CustomerInvoice::TYPE_STANDARD,
                'invoice_date' => $today->toDateString(),
                'supply_date' => $timesheet->period_end->toDateString(),
                'project_id' => $timesheet->project_id,
                'vat_rate' => $vatRate,
                'taxable_amount' => $taxable,
                'vat_amount' => $vat,
                'total_amount' => round($taxable + $vat, 2),
                'balance_amount' => round($taxable + $vat, 2),
                'payment_status' => 'draft',
                'notes' => 'Rental timesheet '.$timesheet->timesheet_number.' · '.$period.' · PO '.($timesheet->contract?->po_number ?: '-')
                    .' · '.rtrim(rtrim(number_format((float) $timesheet->total_hours, 2, '.', ''), '0'), '.').' hours'
                    .($timesheet->operator ? ' · operator '.$timesheet->operator->name : ''),
            ]);
            $invoice->lines()->createMany($lines);
            $timesheet->forceFill(['status' => 'invoiced', 'customer_invoice_id' => $invoice->id])->save();

            return $invoice;
        });
    }

    /** @return array<string, mixed> */
    private function line(string $description, float $quantity, float $unitPrice, float $vatRate): array
    {
        $taxable = round($quantity * $unitPrice, 2);
        $vat = round($taxable * $vatRate / 100, 2);

        return [
            'description' => mb_substr($description, 0, 255),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'taxable_amount' => $taxable,
            'vat_rate' => $vatRate,
            'vat_amount' => $vat,
            'total_amount' => round($taxable + $vat, 2),
        ];
    }
}
