<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\SaveAction;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Shift;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /** Monthly attendance sheet of one employee (client request, 22 December 2026): days, hours, totals. */
    public function sheet(Request $request, Employee $employee): View
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $from = $request->filled('month') ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $request->string('month').'-01')->startOfMonth() : now()->startOfMonth();
        $to = $from->copy()->endOfMonth();
        $records = $employee->attendanceRecords()->with('shift')
            ->whereDate('attendance_date', '>=', $from->toDateString())->whereDate('attendance_date', '<=', $to->toDateString())
            ->orderBy('attendance_date')->orderBy('id')->get()->keyBy(fn (AttendanceRecord $record) => $record->attendance_date->toDateString());
        $days = collect(\Carbon\CarbonPeriod::create($from, $to)->toArray())->map(fn ($day) => \Illuminate\Support\Carbon::instance($day));

        return view('admin.hr.attendance.sheet', [
            'employee' => $employee->load('department'),
            'from' => $from, 'to' => $to, 'days' => $days, 'records' => $records,
            'summary' => AttendanceRecord::summarize($records->values()),
        ]);
    }

    public function index(Request $request): View
    {
        $records = AttendanceRecord::with(['employee.department', 'project', 'site', 'shift'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->whereHas('employee', fn ($e) => $e->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%"));
            })
            ->when($request->filled('employee'), fn ($q) => $q->where('employee_id', $request->integer('employee')))
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->integer('department'))))
            ->when($request->filled('project'), fn ($q) => $q->where('project_id', $request->integer('project')))
            ->when($request->filled('site'), fn ($q) => $q->where('site_id', $request->integer('site')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->string('source')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('attendance_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('attendance_date', '<=', $request->date('to')))
            ->orderByDesc('attendance_date')
            ->orderBy('employee_id')
            ->paginate(15)
            ->withQueryString();

        $today = now()->toDateString();

        return view('admin.hr.attendance.index', [
            'records' => $records,
            // The employee filter comes from the employee page; the scoped Employee query decides whether it may be named.
            'filterEmployee' => $request->filled('employee') ? Employee::find($request->integer('employee')) : null,
            'presentToday' => AttendanceRecord::whereDate('attendance_date', $today)->where('status', 'present')->count(),
            'lateToday' => AttendanceRecord::whereDate('attendance_date', $today)->where('status', 'late')->count(),
            'absentToday' => AttendanceRecord::whereDate('attendance_date', $today)->where('status', 'absent')->count(),
            'outsideGeofence' => AttendanceRecord::whereDate('attendance_date', $today)->where('geofence_status', 'outside')->count(),
        ] + $this->formOptions());
    }

    public function create(Request $request): View
    {
        return view('admin.hr.attendance.create', [
            // Opened from an employee page: that employee is preselected and the form returns there.
            'prefillEmployee' => $request->filled('employee') ? Employee::find($request->integer('employee')) : null,
        ] + $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $record = AttendanceRecord::create($this->validated($request));
        $record->load('employee');

        ActivityLog::record($request, 'Attendance', 'Created attendance record', $record->employee->name.' - '.$record->attendance_date->toDateString());

        // Save stays on the record; Save & close returns to the origin (an employee page) or the register.
        return SaveAction::redirect($request, [
            'stay' => route('admin.hr.attendance.edit', [$record, 'return_to' => SaveAction::returnTo($request)]),
            'close' => route('admin.hr.attendance.index'),
        ])->with('status', 'Attendance record saved successfully.');
    }

    public function edit(Request $request, AttendanceRecord $attendance_record): View
    {
        return view('admin.hr.attendance.edit', ['record' => $attendance_record, 'returnTo' => SaveAction::returnTo($request)] + $this->formOptions());
    }

    public function update(Request $request, AttendanceRecord $attendance_record): RedirectResponse
    {
        if ($attendance_record->isGpsRecord()) {
            // A location-validated record keeps what the runtime captured: source, geofence status, employee, site
            // and the position evidence (never in the form). Other fields may be corrected; the correction is logged.
            $request->merge(['source' => $attendance_record->source, 'geofence_status' => $attendance_record->geofence_status, 'employee_id' => $attendance_record->employee_id, 'site_id' => $attendance_record->site_id, 'project_id' => $attendance_record->project_id]);
            $data = $this->validated($request, $attendance_record);
            unset($data['source'], $data['geofence_status'], $data['employee_id'], $data['site_id'], $data['project_id']);
            $changes = collect($data)->filter(fn ($value, $key) => (string) $attendance_record->{$key} !== (string) $value)->keys()->implode(', ');
            $attendance_record->update($data);
            $attendance_record->load('employee');
            ActivityLog::record($request, 'Attendance', 'Corrected GPS attendance record', $attendance_record->employee->name.' - '.$attendance_record->attendance_date->toDateString().($changes !== '' ? ' ('.$changes.')' : ' (no field changed)'));

            return SaveAction::redirect($request, [
                'stay' => route('admin.hr.attendance.edit', [$attendance_record, 'return_to' => SaveAction::returnTo($request)]),
                'close' => route('admin.hr.attendance.index'),
            ])->with('status', 'Attendance record corrected; the captured location evidence was kept.');
        }

        $attendance_record->update($this->validated($request, $attendance_record));
        $attendance_record->load('employee');

        ActivityLog::record($request, 'Attendance', 'Updated attendance record', $attendance_record->employee->name.' - '.$attendance_record->attendance_date->toDateString());

        return SaveAction::redirect($request, [
            'stay' => route('admin.hr.attendance.edit', [$attendance_record, 'return_to' => SaveAction::returnTo($request)]),
            'close' => route('admin.hr.attendance.index'),
        ])->with('status', 'Attendance record updated successfully.');
    }

    public function destroy(Request $request, AttendanceRecord $attendance_record): RedirectResponse
    {
        $label = $attendance_record->employee->name.' - '.$attendance_record->attendance_date->toDateString();
        $attendance_record->delete();

        ActivityLog::record($request, 'Attendance', 'Deleted attendance record', $label);

        return redirect()->route('admin.hr.attendance.index')
            ->with('status', 'Attendance record deleted successfully.');
    }

    private function validated(Request $request, ?AttendanceRecord $record = null): array
    {
        $employeeId = $request->input('employee_id');

        // Date columns are stored with a time component, so the duplicate check
        // compares on the date part rather than using a plain unique rule.
        $uniquePerDay = function (string $attribute, mixed $value, callable $fail) use ($employeeId, $record) {
            $exists = AttendanceRecord::where('employee_id', $employeeId)
                ->whereDate('attendance_date', $value)
                ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                ->exists();

            if ($exists) {
                $fail('This employee already has an attendance record on that date.');
            }
        };

        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'site_id' => ['nullable', 'exists:sites,id'],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'attendance_date' => ['required', 'date', 'before_or_equal:today', $uniquePerDay],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'late_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'overtime_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'status' => ['required', 'in:present,late,absent,leave,half day'],
            // A runtime (GPS) record keeps its captured source and geofence status; HR may only type the manual values.
            'source' => ['required', $record?->isGpsRecord() ? 'in:'.$record->source : 'in:manual,mobile,offline'],
            'geofence_status' => ['required', $record?->isGpsRecord() ? 'in:'.$record->geofence_status : 'in:inside,outside,unknown'],
            'remarks' => ['nullable', 'string'],
        ]);
    }

    private function formOptions(): array
    {
        return [
            'employees' => Employee::orderBy('employee_code')->get(),
            'departments' => Department::orderBy('name')->get(),
            'projects' => Project::orderBy('name')->get(),
            'sites' => Site::orderBy('name')->get(),
            'shifts' => Shift::orderBy('code')->get(),
            'statuses' => AttendanceRecord::STATUSES,
            'sources' => AttendanceRecord::SOURCES,
            'geofenceStatuses' => AttendanceRecord::GEOFENCE_STATUSES,
        ];
    }
}
