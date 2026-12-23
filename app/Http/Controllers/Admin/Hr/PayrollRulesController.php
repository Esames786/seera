<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Support\Payroll\AttendancePayRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Attendance pay rules (client request, December 2026). One company-wide rule set with
 * shipped defaults; Payroll edit may change it or restore the defaults. Changes apply to
 * payroll runs processed afterwards only: stored rows keep the amounts they were given.
 */
class PayrollRulesController extends Controller
{
    public function edit(Request $request): View
    {
        $setting = AppSetting::with('updater')->find(AttendancePayRules::KEY);

        return view('admin.hr.payroll.rules', [
            'rules' => AttendancePayRules::current(),
            'defaults' => AttendancePayRules::DEFAULTS,
            'setting' => $setting,
            'canEdit' => $request->user()->hasPermission('Payroll', 'edit'),
            'example' => $this->example(AttendancePayRules::current()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(AttendancePayRules::validationRules());
        $rules = AttendancePayRules::fromArray($data);
        $rules->save($request->user()->id);

        ActivityLog::record($request, 'Payroll', 'Updated attendance pay rules', $rules->summaryText());

        return redirect()->route('admin.hr.payroll-rules')->with('status', __('Attendance pay rules saved. They apply to payroll runs processed from now on.'));
    }

    public function reset(Request $request): RedirectResponse
    {
        AttendancePayRules::restoreDefaults();

        ActivityLog::record($request, 'Payroll', 'Restored default attendance pay rules');

        return redirect()->route('admin.hr.payroll-rules')->with('status', __('Default attendance pay rules restored.'));
    }

    /**
     * Worked example for the screen: SAR 3,000 basic + 1,500 allowances, 2 absent days, 45 late minutes, 3 overtime hours.
     *
     * @return array<string, float|int|string>
     */
    private function example(AttendancePayRules $rules): array
    {
        $v = $rules->values;
        $basic = 3000.0;
        $allowances = 1500.0;
        $days = match ($v['month_basis']) {
            'fixed30' => 30,
            'working' => max(1, (int) $v['working_days_per_month']),
            default => 31,
        };
        $absenceWage = $v['absence_base'] === 'gross' ? $basic + $allowances : $basic;
        $daily = $absenceWage / $days;
        $hourly = $daily / $v['hours_per_day'];
        $overtimeWage = $v['overtime_base'] === 'gross' ? $basic + $allowances : $basic;
        $overtimeHourly = $overtimeWage / $days / $v['hours_per_day'];

        return [
            'basic' => $basic,
            'allowances' => $allowances,
            'days' => $days,
            'daily' => round($daily, 2),
            'hourly' => round($hourly, 2),
            'absence' => $v['deduct_absent'] ? round(2 * $daily, 2) : 0.0,
            'late' => match ($v['late_rule']) {
                'minutes' => round(45 * $hourly / 60, 2),
                default => 0.0,
            },
            'overtime' => $v['overtime_rule'] === 'attendance' ? round(3 * $overtimeHourly * (float) $v['overtime_multiplier'], 2) : 0.0,
            'overtime_hourly' => round($overtimeHourly * (float) $v['overtime_multiplier'], 2),
        ];
    }
}
