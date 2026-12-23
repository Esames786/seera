<?php

namespace App\Http\Controllers\Admin\Equipment;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EquipmentAsset;
use App\Models\EquipmentRentalContract;
use App\Models\Project;
use App\Services\Equipment\RentalTimesheetService;
use App\Support\Equipment\RentalTimesheetRules;
use App\Support\SaveAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Rental contracts: which machine is rented to which customer under which PO, with the
 * operator and the hourly rate derived from the PO value and the standard hours.
 */
class RentalContractController extends Controller
{
    public function index(Request $request): View
    {
        $contracts = EquipmentRentalContract::with(['asset', 'customer', 'project', 'operator'])
            ->withCount('timesheets')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($q) => $q->where('contract_number', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($a) => $a->where('name', 'like', "%{$search}%")->orWhere('asset_code', 'like', "%{$search}%")->orWhere('registration_number', 'like', "%{$search}%"))
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('start_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('admin.equipment.rentals.index', [
            'contracts' => $contracts,
            'activeCount' => EquipmentRentalContract::where('status', 'active')->count(),
            'rules' => RentalTimesheetRules::current(),
        ]);
    }

    public function create(): View
    {
        return view('admin.equipment.rentals.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['contract_number'] = EquipmentRentalContract::nextNumber((int) date('Y', strtotime($data['start_date'])));
        $data['created_by'] = $request->user()->id;
        $contract = EquipmentRentalContract::create($data);
        $this->rememberOwner($request, $contract);

        ActivityLog::record($request, 'Equipment', 'Created rental contract', $contract->contract_number.' · '.$contract->asset?->label().' · '.$contract->customer?->name);

        return SaveAction::redirect($request, [
            'stay' => route('admin.equipment.rentals.edit', [$contract, 'return_to' => SaveAction::returnTo($request)]),
            'close' => route('admin.equipment.rentals.index'),
            'new' => route('admin.equipment.rentals.create'),
        ])->with('status', __('Rental contract ":number" saved. Open Rental Timesheets to enter the hours of a month.', ['number' => $contract->contract_number]));
    }

    public function edit(Request $request, EquipmentRentalContract $rental): View
    {
        $rental->load(['asset', 'customer', 'project', 'operator', 'timesheets' => fn ($q) => $q->orderByDesc('period_start')]);

        return view('admin.equipment.rentals.edit', ['contract' => $rental, 'returnTo' => SaveAction::returnTo($request)] + $this->formOptions());
    }

    public function update(Request $request, EquipmentRentalContract $rental): RedirectResponse
    {
        $data = $this->validated($request, $rental);
        $rental->update($data);
        $this->rememberOwner($request, $rental);

        ActivityLog::record($request, 'Equipment', 'Updated rental contract', $rental->contract_number);

        return SaveAction::redirect($request, [
            'stay' => route('admin.equipment.rentals.edit', [$rental, 'return_to' => SaveAction::returnTo($request)]),
            'close' => route('admin.equipment.rentals.index'),
        ])->with('status', __('Rental contract ":number" updated. Rates apply to timesheets opened from now on.', ['number' => $rental->contract_number]));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?EquipmentRentalContract $contract = null): array
    {
        $data = $request->validate([
            'equipment_asset_id' => ['required', 'exists:equipment_assets,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'operator_employee_id' => ['nullable', 'exists:employees,id'],
            'po_number' => ['nullable', 'string', 'max:80'],
            'subject' => ['nullable', 'string', 'max:150'],
            'po_value' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'working_days' => ['required', 'integer', 'min:1', 'max:31'],
            'hours_per_day' => ['required', 'numeric', 'min:1', 'max:24'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(EquipmentRentalContract::STATUSES))],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        $rules = RentalTimesheetRules::current();
        $rates = RentalTimesheetService::rates((float) $data['po_value'], (int) $data['working_days'], (float) $data['hours_per_day'], (float) $rules->get('overtime_multiplier'));
        // A typed hourly rate overrides the PO-derived one (a contract priced per hour rather than per month).
        if (filled($data['hourly_rate'] ?? null) && (float) $data['hourly_rate'] > 0) {
            $rates['hourly_rate'] = round((float) $data['hourly_rate'], 6);
            $rates['overtime_rate'] = round($rates['hourly_rate'] * (float) $rules->get('overtime_multiplier'), 6);
        }
        unset($data['owner_name']);

        return $data + $rates + ['subject' => $data['subject'] ?? null ?: $rules->get('subject')];
    }

    /** The machine's owner (a sub-rented machine) is kept on the asset and printed on the timesheet. */
    private function rememberOwner(Request $request, EquipmentRentalContract $contract): void
    {
        if ($request->has('owner_name')) {
            EquipmentAsset::whereKey($contract->equipment_asset_id)->update(['owner_name' => trim((string) $request->input('owner_name')) ?: null]);
        }
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        $rules = RentalTimesheetRules::current();

        return [
            'assets' => EquipmentAsset::orderBy('asset_code')->get(['id', 'asset_code', 'name', 'registration_number', 'owner_name', 'current_operator_id', 'current_project_id']),
            'customers' => Customer::where('status', 'active')->orderBy('name')->get(['id', 'code', 'name']),
            'projects' => Project::where('status', '!=', 'inactive')->orderBy('name')->get(['id', 'code', 'name', 'customer_id']),
            'employees' => Employee::where('status', 'active')->orderBy('employee_code')->get(['id', 'employee_code', 'first_name', 'last_name']),
            'statuses' => EquipmentRentalContract::STATUSES,
            'rules' => $rules,
        ];
    }
}
