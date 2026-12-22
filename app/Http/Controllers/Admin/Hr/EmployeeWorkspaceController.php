<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmployeeShiftAssignment;
use App\Models\EmployeeVisa;
use App\Support\EmployeeWorkspacePanels as Panels;
use App\Support\LinkedIdentityNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeWorkspaceController extends Controller
{
    use \App\Http\Controllers\Concerns\ServesWorkspacePanels {
        authorizePanel as authorizeWorkspacePanel;
    }

    private function authorizePanel(Request $request, string $panel, string $action): void
    {
        $this->authorizeWorkspacePanel($request, Panels::class, $panel, $action);
    }

    public function panel(Request $request, Employee $employee, string $panel): JsonResponse
    {
        $this->authorizePanel($request, $panel, 'view');
        $request->validate(['record' => ['nullable', 'integer'], 'page' => ['nullable', 'integer', 'min:1']]);
        $record = $request->filled('record') ? Panels::query($employee, $panel)->findOrFail($request->integer('record')) : null;
        if ($panel === 'account') {
            $record = Panels::query($employee, $panel)->first();
            abort_if($employee->user_id && (! $record || ! app(LinkedIdentityNavigation::class)->canUser($request->user(), $record, 'view')), 403);
        }
        $module = Panels::PANELS[$panel][1];
        $canCreate = $panel !== 'payroll-history' && $request->user()->hasPermission($module, $panel === 'shifts' ? 'edit' : 'create');
        $canEdit = $record && Panels::editable($panel, $record) && $request->user()->hasPermission($module, 'edit');
        $canSave = $record ? $canEdit : $canCreate;
        $rows = Panels::query($employee, $panel)->latest('id')->paginate(10);
        $visible = array_keys(array_filter(Panels::PANELS, fn ($definition) => $request->user()->hasPermission($definition[1], 'view')));
        $hasNext = array_search($panel, $visible, true) < count($visible) - 1;

        return response()->json(['html' => view('admin.hr.employees._workspace-panel', [
            'employee' => $employee, 'panel' => $panel, 'record' => $record,
            'title' => Panels::PANELS[$panel][0], 'module' => $module,
            'fields' => Panels::fields($employee, $panel, $record), 'rows' => $rows,
            'columns' => Panels::columns($panel), 'canCreate' => $canCreate,
            'canSave' => $canSave,
            'hasNext' => $hasNext,
        ])->render()]);
    }

    public function save(Request $request, Employee $employee, string $panel): JsonResponse
    {
        return DB::transaction(function () use ($request, $employee, $panel) {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();

            return $this->saveLocked($request, $employee, $panel);
        });
    }

    private function saveLocked(Request $request, Employee $employee, string $panel): JsonResponse
    {
        $request->validate(['record_id' => ['nullable', 'integer'], '_save_action' => ['nullable', 'in:stay,next,close']]);
        $this->authorizePanel($request, $panel, in_array($panel, ['shifts', 'visas'], true) || $request->filled('record_id') ? 'edit' : 'create');
        abort_if($panel === 'payroll-history', 403);
        abort_if($request->filled('employee_id') && $request->integer('employee_id') !== $employee->id, 403);
        $record = $request->filled('record_id') ? Panels::query($employee, $panel)->lockForUpdate()->findOrFail($request->integer('record_id')) : null;
        abort_if($record && ! Panels::editable($panel, $record), 403, 'This historical or approved record is read-only.');
        $request->merge(['employee_id' => $employee->id]);

        if ($panel === 'shifts') {
            $this->saveShift($request, $employee, $record);
        } elseif ($panel === 'visas') {
            $this->saveVisa($request, $employee, $record);
        } else {
            $controller = app(Panels::PANELS[$panel][3]);
            if (in_array($panel, ['leaves', 'overtime'], true)) {
                abort_unless($request->input('status', 'pending') === 'pending', 403, 'Approval is a separate action.');
                $request->merge(['status' => 'pending']);
            }
            if ($panel === 'attendance') {
                $request->merge(['project_id' => $employee->project_id, 'site_id' => $employee->site_id, 'source' => $record?->source ?? 'manual']);
            }
            if ($panel === 'overtime' && $request->filled('attendance_record_id')) {
                abort_unless(AttendanceRecord::whereKey($request->integer('attendance_record_id'))->where('employee_id', $employee->id)->exists(), 403);
            }
            if ($panel === 'account') {
                abort_unless($request->user()->hasPermission('HR', 'view'), 403);
                abort_if(! $record && $employee->user_id, 409, 'This employee already has an account.');
                $request->validate(['password' => ['nullable', 'string', 'min:8', 'max:72']]);
                $defaults = $employee->only(['department_id', 'designation_id', 'branch_id', 'project_id', 'site_id', 'contract_type', 'employee_classification', 'iqama_number']);
                $request->merge($defaults + [
                    'joining_date' => $employee->joining_date?->toDateString(), 'iqama_expiry_date' => $employee->iqama_expiry_date?->toDateString(),
                    'employee_id' => $employee->employee_code, 'source_employee_id' => $employee->id,
                ]);
            }
            // Controllers retain the accepted validation, calculation, audit and
            // file cleanup logic. Module permissions and ownership are checked above.
            $record ? $controller->update($request, $record) : $controller->store($request);
        }

        $employee->refresh();
        $savedId = $record?->id ?? Panels::query($employee, $panel)->latest('id')->value('id');

        return response()->json([
            'message' => __('Saved successfully. This section is up to date.'),
            'panel_url' => route('admin.hr.employees.workspace.panel', [$employee, $panel, 'record' => $savedId]),
        ]);
    }

    public function action(Request $request, Employee $employee, string $panel, int $record, string $action): JsonResponse
    {
        return DB::transaction(function () use ($request, $employee, $panel, $record, $action) {
            Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();

            return $this->actionLocked($request, $employee, $panel, $record, $action);
        });
    }

    private function actionLocked(Request $request, Employee $employee, string $panel, int $record, string $action): JsonResponse
    {
        abort_unless(in_array($action, ['approve', 'reject', 'delete'], true), 404);
        $this->authorizePanel($request, $panel, $action === 'delete' ? 'delete' : $action);
        $model = Panels::query($employee, $panel)->lockForUpdate()->findOrFail($record);
        abort_unless(Panels::editable($panel, $model), 403);
        if ($action === 'delete') {
            abort_unless(in_array($panel, ['attendance', 'leaves', 'overtime', 'eosb', 'shifts', 'visas'], true), 403);
        } else {
            abort_unless(in_array($panel, ['leaves', 'overtime', 'eosb'], true) && ($action !== 'reject' || $panel === 'leaves'), 403);
        }
        if ($panel === 'shifts') {
            $model->delete();
            ActivityLog::record($request, 'HR', 'Removed employee shift assignment', $employee->name);
        } elseif ($panel === 'visas') {
            $model->delete();
            ActivityLog::record($request, 'HR', 'Removed employee exit / re-entry visa', $employee->name.' · '.$model->visa_number);
        } else {
            $method = $action === 'delete' ? 'destroy' : $action;
            app(Panels::PANELS[$panel][3])->{$method}($request, $model);
        }

        return response()->json(['message' => __('Action completed.')]);
    }

    /** Exit / re-entry visa: end date defaults to start + duration; alerts follow the visa length. */
    private function saveVisa(Request $request, Employee $employee, ?EmployeeVisa $record): void
    {
        $data = $request->validate([
            'visa_type' => ['required', Rule::in(EmployeeVisa::TYPES)],
            'duration_days' => ['required', 'integer', Rule::in(EmployeeVisa::DURATIONS)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'visa_number' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(EmployeeVisa::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['end_date'] = $data['end_date'] ?? \Illuminate\Support\Carbon::parse($data['start_date'])->addDays((int) $data['duration_days'])->toDateString();
        if ($record) {
            $record->update($data);
        } else {
            $employee->visas()->create($data + ['created_by' => $request->user()->id]);
        }
        ActivityLog::record($request, 'HR', $record ? 'Updated employee exit / re-entry visa' : 'Added employee exit / re-entry visa', $employee->name.' · '.($data['visa_number'] ?? '-'));
    }

    private function saveShift(Request $request, Employee $employee, ?EmployeeShiftAssignment $record): void
    {
        $data = $request->validate([
            'shift_id' => ['required', 'exists:shifts,id'], 'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'], 'status' => ['required', 'in:active,inactive'],
        ]);
        DB::transaction(function () use ($request, $employee, $record, $data) {
            Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $overlap = $employee->shiftAssignments()->where('status', 'active')
                ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                ->where('effective_from', '<=', $data['effective_to'] ?? '9999-12-31')
                ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $data['effective_from']))->exists();
            if ($data['status'] === 'active' && $overlap) {
                throw ValidationException::withMessages(['effective_from' => 'This overlaps an active shift assignment. Close the previous assignment first.']);
            }
            $record ? $record->update($data) : $employee->shiftAssignments()->create($data);
            ActivityLog::record($request, 'HR', 'Saved employee shift assignment', $employee->name);
        });
    }
}
