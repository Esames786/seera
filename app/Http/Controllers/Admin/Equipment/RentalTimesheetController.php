<?php

namespace App\Http\Controllers\Admin\Equipment;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\EquipmentRentalContract;
use App\Models\EquipmentRentalTimesheet;
use App\Services\Equipment\RentalTimesheetService;
use App\Support\CompanyLogo;
use App\Support\Equipment\RentalTimesheetRules;
use App\Support\SaveAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

/**
 * Monthly rental timesheets: the client's own sheet (days across, regular and overtime
 * hours, PO value, hours, rate, amount, VAT, total) kept in the system, approved, printed
 * and turned into the customer invoice.
 */
class RentalTimesheetController extends Controller
{
    public function __construct(private readonly RentalTimesheetService $service) {}

    public function index(Request $request): View
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $timesheets = EquipmentRentalTimesheet::with(['asset', 'customer', 'operator', 'contract', 'invoice'])
            ->when($request->filled('month'), fn ($q) => $q->whereDate('period_start', Carbon::createFromFormat('Y-m-d', $request->string('month').'-01')->startOfMonth()->toDateString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($q) => $q->where('timesheet_number', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($a) => $a->where('name', 'like', "%{$search}%")->orWhere('asset_code', 'like', "%{$search}%")->orWhere('registration_number', 'like', "%{$search}%"))
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
            })
            ->orderByDesc('period_start')->orderByDesc('id')
            ->paginate(20)->withQueryString();
        $user = $request->user();

        return view('admin.equipment.timesheets.index', [
            'timesheets' => $timesheets,
            'statuses' => EquipmentRentalTimesheet::STATUSES,
            'counts' => [
                'draft' => EquipmentRentalTimesheet::where('status', 'draft')->count(),
                'approved' => EquipmentRentalTimesheet::where('status', 'approved')->count(),
                'invoiced' => EquipmentRentalTimesheet::where('status', 'invoiced')->count(),
            ],
            'canCreate' => $user->hasPermission('Equipment', 'create'),
            'rules' => RentalTimesheetRules::current(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.equipment.timesheets.create', [
            'contracts' => EquipmentRentalContract::with(['asset', 'customer', 'operator'])->where('status', 'active')->orderBy('contract_number')->get(),
            'month' => $request->string('month')->toString() ?: now()->subMonthNoOverflow()->format('Y-m'),
            'contractId' => $request->integer('contract'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contract_id' => ['required', 'exists:equipment_rental_contracts,id'],
            'month' => ['required', 'date_format:Y-m'],
        ]);
        $contract = EquipmentRentalContract::findOrFail($data['contract_id']);
        if (! $contract->isActive()) {
            throw ValidationException::withMessages(['contract_id' => __('This rental contract is closed. Reopen it before adding a timesheet.')]);
        }
        $month = Carbon::createFromFormat('Y-m-d', $data['month'].'-01')->startOfMonth();
        if ($month->gt(now()->startOfMonth())) {
            throw ValidationException::withMessages(['month' => __('A timesheet can be opened for the current month or an earlier one.')]);
        }
        $existed = EquipmentRentalTimesheet::where('contract_id', $contract->id)->whereDate('period_start', $month->toDateString())->exists();
        $timesheet = $this->service->open($contract, $month, $request->user(), RentalTimesheetRules::current());
        if (! $existed) {
            ActivityLog::record($request, 'Equipment', 'Opened rental timesheet', $timesheet->timesheet_number.' · '.$contract->contract_number.' · '.$month->isoFormat('MMMM YYYY'));
        }

        return redirect()->route('admin.equipment.timesheets.edit', $timesheet)
            ->with('status', $existed
                ? __('A timesheet for this month already exists; it is opened below.')
                : __('Timesheet ":number" opened for :month. Enter the hours and save.', ['number' => $timesheet->timesheet_number, 'month' => $month->isoFormat('MMMM YYYY')]));
    }

    public function show(Request $request, EquipmentRentalTimesheet $timesheet): View
    {
        $timesheet->load(['days', 'asset', 'customer', 'project', 'operator', 'contract', 'preparer', 'approver', 'invoice']);
        $user = $request->user();

        return view('admin.equipment.timesheets.show', [
            'timesheet' => $timesheet,
            'canEdit' => $user->hasPermission('Equipment', 'edit'),
            'canApprove' => $user->hasPermission('Equipment', 'approve'),
            'canInvoice' => $user->hasPermission('Equipment', 'post') && $user->hasPermission('Accounts Receivable', 'create'),
            'canViewInvoice' => $user->hasPermission('Accounts Receivable', 'view'),
            'returnTo' => SaveAction::returnTo($request),
        ]);
    }

    public function edit(Request $request, EquipmentRentalTimesheet $timesheet): View|RedirectResponse
    {
        if (! $timesheet->isDraft()) {
            return redirect()->route('admin.equipment.timesheets.show', $timesheet)->with('status', __('An approved or invoiced timesheet is read-only. Reopen it to change the hours.'));
        }
        $timesheet->load(['days', 'asset', 'customer', 'project', 'operator', 'contract']);

        return view('admin.equipment.timesheets.edit', [
            'timesheet' => $timesheet,
            'rules' => RentalTimesheetRules::current(),
            'returnTo' => SaveAction::returnTo($request),
        ]);
    }

    public function update(Request $request, EquipmentRentalTimesheet $timesheet): RedirectResponse
    {
        if (! $timesheet->isDraft()) {
            return redirect()->route('admin.equipment.timesheets.show', $timesheet)->withErrors(['status' => __('An approved or invoiced timesheet is read-only. Reopen it to change the hours.')]);
        }
        $data = $request->validate([
            'hours' => ['required', 'array'],
            'hours.*.regular' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'hours.*.overtime' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['hours.*.regular' => __('regular hours'), 'hours.*.overtime' => __('overtime hours')]);

        $timesheet = $this->service->saveHours($timesheet, $data['hours'], $data['notes'] ?? null, $request->user(), RentalTimesheetRules::current());
        ActivityLog::record($request, 'Equipment', 'Saved rental timesheet hours', $timesheet->timesheet_number.' · '.number_format((float) $timesheet->total_hours, 2).' h · SAR '.number_format((float) $timesheet->total_amount, 2));

        return SaveAction::redirect($request, [
            'stay' => route('admin.equipment.timesheets.edit', [$timesheet, 'return_to' => SaveAction::returnTo($request)]),
            'close' => route('admin.equipment.timesheets.show', $timesheet),
        ])->with('status', __('Timesheet ":number" saved: :hours hours, SAR :amount incl. VAT.', [
            'number' => $timesheet->timesheet_number,
            'hours' => number_format((float) $timesheet->total_hours, 2),
            'amount' => number_format((float) $timesheet->total_amount, 2),
        ]));
    }

    public function approve(Request $request, EquipmentRentalTimesheet $timesheet): RedirectResponse
    {
        try {
            $this->service->approve($timesheet, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => __($e->getMessage())]);
        }
        ActivityLog::record($request, 'Equipment', 'Approved rental timesheet', $timesheet->timesheet_number.' · SAR '.number_format((float) $timesheet->total_amount, 2));

        return redirect()->route('admin.equipment.timesheets.show', $timesheet)->with('status', __('Timesheet ":number" approved. Print it or create the customer invoice.', ['number' => $timesheet->timesheet_number]));
    }

    public function reopen(Request $request, EquipmentRentalTimesheet $timesheet): RedirectResponse
    {
        try {
            $this->service->reopen($timesheet);
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => __($e->getMessage())]);
        }
        ActivityLog::record($request, 'Equipment', 'Reopened rental timesheet', $timesheet->timesheet_number);

        return redirect()->route('admin.equipment.timesheets.edit', $timesheet)->with('status', __('Timesheet ":number" reopened for changes.', ['number' => $timesheet->timesheet_number]));
    }

    public function invoice(Request $request, EquipmentRentalTimesheet $timesheet): RedirectResponse
    {
        if (! $request->user()->hasPermission('Accounts Receivable', 'create')) {
            abort(403, 'Creating a customer invoice needs the Accounts Receivable create permission.');
        }
        try {
            $invoice = $this->service->createInvoice($timesheet, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => __($e->getMessage())]);
        }
        ActivityLog::record($request, 'Accounting', 'Created customer invoice', $invoice->invoice_number.' from rental timesheet '.$timesheet->timesheet_number);

        return redirect()->route('admin.accounting.accounts-receivable.show', [$invoice, 'return_to' => route('admin.equipment.timesheets.show', $timesheet, false)])
            ->with('status', __('Draft invoice ":number" created from timesheet :timesheet. Approve it to post the accounting entry and create the ZATCA record.', ['number' => $invoice->invoice_number, 'timesheet' => $timesheet->timesheet_number]));
    }

    public function print(Request $request, EquipmentRentalTimesheet $timesheet): View
    {
        $timesheet->load(['days', 'asset', 'customer', 'project', 'operator', 'contract', 'preparer', 'approver']);

        return view('admin.equipment.timesheets.print', [
            'timesheet' => $timesheet,
            'company' => \App\Models\CompanyProfile::first(),
            'logo' => CompanyLogo::url(),
            'returnTo' => route('admin.equipment.timesheets.show', $timesheet),
        ]);
    }
}
