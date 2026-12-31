<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\AttendanceRecord;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Services\Hr\MonthlyAttendanceService;
use App\Support\CompanyLogo;
use App\Support\Hr\MonthlyAttendanceRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * HR → Attendance → Monthly Entry: pick an employee and a month, see every day of that month,
 * type hours or check-in / check-out per day and save once. Also the printable monthly sheet
 * and the company rules the screen starts from.
 */
class MonthlyAttendanceController extends Controller
{
    public function __construct(private readonly MonthlyAttendanceService $service) {}

    public function index(Request $request): View
    {
        $request->validate([
            'employee' => ['nullable', 'integer'],
            'month' => ['nullable', 'date_format:Y-m'],
            'mode' => ['nullable', 'in:hours,times'],
        ]);
        $rules = MonthlyAttendanceRules::current();
        $from = $this->month($request);
        $employee = $request->filled('employee') ? Employee::with(['department', 'designation', 'project'])->findOrFail($request->integer('employee')) : null;
        $mode = $this->mode($request, $rules);
        $rows = $employee ? $this->service->rows($employee, $from, $rules) : collect();

        return view('admin.hr.attendance.monthly', [
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'employee_code']),
            'employee' => $employee,
            'from' => $from,
            'mode' => $mode,
            'rules' => $rules,
            'rows' => $rows,
            'summary' => $employee ? AttendanceRecord::summarize($rows->pluck('record')->filter()->values()) : null,
            'statuses' => MonthlyAttendanceService::STATUSES,
            'canEdit' => $request->user()->hasPermission('Attendance', 'edit'),
            'currentMonth' => now()->format('Y-m'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer'],
            'month' => ['required', 'date_format:Y-m', 'before_or_equal:'.now()->format('Y-m')],
            'mode' => ['required', 'in:hours,times'],
            'days' => ['nullable', 'array'],
            'days.*.status' => ['nullable', 'in:present,late,absent,leave,half day'],
            'days.*.regular' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'days.*.overtime' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'days.*.check_in' => ['nullable', 'date_format:H:i'],
            'days.*.check_out' => ['nullable', 'date_format:H:i'],
        ]);
        $rules = MonthlyAttendanceRules::current();
        $mode = $rules->get('allow_mode_switch') ? $data['mode'] : $rules->get('entry_mode');
        $employee = Employee::findOrFail((int) $data['employee_id']);
        $from = Carbon::createFromFormat('Y-m-d', $data['month'].'-01')->startOfMonth();

        $result = $this->service->save($employee, $from, $mode, $data['days'] ?? [], $rules);
        ActivityLog::record($request, 'Attendance', 'Saved monthly attendance',
            $employee->name.' · '.$from->isoFormat('MMMM YYYY').' · '.$result['saved'].' days saved, '.$result['cleared'].' cleared'.($result['skipped'] ? ', '.$result['skipped'].' GPS days kept' : ''));

        $message = __(':saved days saved and :cleared cleared for :employee, :month.', [
            'saved' => $result['saved'], 'cleared' => $result['cleared'], 'employee' => $employee->name, 'month' => $from->isoFormat('MMMM YYYY'),
        ]);
        if ($result['skipped'] > 0) {
            $message .= ' '.__(':count GPS days were left as captured.', ['count' => $result['skipped']]);
        }

        return redirect()->route('admin.hr.attendance.monthly', ['employee' => $employee->id, 'month' => $from->format('Y-m'), 'mode' => $mode])->with('status', $message);
    }

    public function print(Request $request): View
    {
        $request->validate(['employee' => ['required', 'integer'], 'month' => ['nullable', 'date_format:Y-m']]);
        $rules = MonthlyAttendanceRules::current();
        $from = $this->month($request);
        $employee = Employee::with(['department', 'designation', 'project'])->findOrFail($request->integer('employee'));
        $rows = $this->service->rows($employee, $from, $rules);

        return view('admin.hr.attendance.monthly-print', [
            'employee' => $employee,
            'from' => $from,
            'to' => $from->copy()->endOfMonth(),
            'rows' => $rows,
            'summary' => AttendanceRecord::summarize($rows->pluck('record')->filter()->values()),
            'company' => CompanyProfile::first(),
            'logo' => CompanyLogo::url(),
            'preparedBy' => $request->user()->name,
            'returnTo' => route('admin.hr.attendance.monthly', ['employee' => $employee->id, 'month' => $from->format('Y-m')]),
        ]);
    }

    public function rules(Request $request): View
    {
        $rules = MonthlyAttendanceRules::current();

        return view('admin.hr.attendance.monthly-rules', [
            'rules' => $rules,
            'defaults' => MonthlyAttendanceRules::DEFAULTS,
            'setting' => AppSetting::with('updater')->find(MonthlyAttendanceRules::KEY),
            'canEdit' => $request->user()->hasPermission('Attendance', 'edit'),
        ]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $data = $request->validate(MonthlyAttendanceRules::validationRules());
        $rules = MonthlyAttendanceRules::fromArray($data);
        $rules->save($request->user()->id);
        ActivityLog::record($request, 'Attendance', 'Updated monthly attendance rules', $rules->summaryText());

        return redirect()->route('admin.hr.attendance.monthly.rules')->with('status', __('Monthly entry rules saved. The next monthly entry starts from these values.'));
    }

    public function resetRules(Request $request): RedirectResponse
    {
        MonthlyAttendanceRules::restoreDefaults();
        ActivityLog::record($request, 'Attendance', 'Restored default monthly attendance rules', MonthlyAttendanceRules::defaults()->summaryText());

        return redirect()->route('admin.hr.attendance.monthly.rules')->with('status', __('Default monthly entry rules restored.'));
    }

    private function month(Request $request): Carbon
    {
        $from = $request->filled('month') ? Carbon::createFromFormat('Y-m-d', $request->string('month').'-01')->startOfMonth() : now()->startOfMonth();

        return $from->isAfter(now()->startOfMonth()) ? now()->startOfMonth() : $from;
    }

    private function mode(Request $request, MonthlyAttendanceRules $rules): string
    {
        if (! $rules->get('allow_mode_switch') || ! $request->filled('mode')) {
            return $rules->get('entry_mode');
        }

        return $request->string('mode')->toString();
    }
}
