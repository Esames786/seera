<?php

namespace App\Http\Controllers\Admin\Equipment;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Support\Equipment\RentalTimesheetRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Equipment → Timesheet Rules: the company defaults every rental contract and timesheet starts from. */
class RentalTimesheetRulesController extends Controller
{
    public function edit(Request $request): View
    {
        $rules = RentalTimesheetRules::current();

        return view('admin.equipment.timesheet-rules', [
            'rules' => $rules,
            'defaults' => RentalTimesheetRules::DEFAULTS,
            'setting' => AppSetting::with('updater')->find(RentalTimesheetRules::KEY),
            'canEdit' => $request->user()->hasPermission('Equipment', 'edit'),
            'example' => $this->example($rules),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(RentalTimesheetRules::validationRules());
        $rules = RentalTimesheetRules::fromArray($data);
        $rules->save($request->user()->id);
        ActivityLog::record($request, 'Equipment', 'Updated rental timesheet rules', $rules->summaryText());

        return redirect()->route('admin.equipment.timesheet-rules')->with('status', __('Timesheet rules saved. New contracts start from these values; existing contracts keep their own rates.'));
    }

    public function reset(Request $request): RedirectResponse
    {
        RentalTimesheetRules::restoreDefaults();
        ActivityLog::record($request, 'Equipment', 'Restored default rental timesheet rules', RentalTimesheetRules::defaults()->summaryText());

        return redirect()->route('admin.equipment.timesheet-rules')->with('status', __('Default timesheet rules restored.'));
    }

    /** Worked example with the rules in force: PO 18,000 for a month of 256.5 regular hours. */
    private function example(RentalTimesheetRules $rules): array
    {
        $poValue = 18000.0;
        $monthly = $rules->monthlyHours();
        $hourly = $monthly > 0 ? round($poValue / $monthly, 6) : 0.0;
        $regular = 256.5;
        $overtime = 4.0;
        $overtimeRate = round($hourly * (float) $rules->get('overtime_multiplier'), 6);
        $amount = round($regular * $hourly + $overtime * $overtimeRate, 2);
        $vat = round($amount * (float) $rules->get('vat_rate') / 100, 2);

        return [
            'po_value' => $poValue, 'monthly_hours' => $monthly, 'hourly_rate' => $hourly, 'regular_hours' => $regular,
            'overtime_hours' => $overtime, 'overtime_rate' => $overtimeRate, 'amount' => $amount, 'vat' => $vat, 'total' => round($amount + $vat, 2),
        ];
    }
}
