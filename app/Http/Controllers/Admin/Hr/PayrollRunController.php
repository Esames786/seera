<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Project;
use App\Models\SalaryStructure;
use App\Services\DocumentNumberService;
use App\Services\Payroll\AttendancePayCalculator;
use App\Services\Payroll\PayrollAccountingService;
use App\Services\Payroll\PayrollBankExportService;
use App\Services\Payroll\PayrollSettlementService;
use App\Support\Payroll\AttendancePayRules;
use App\Support\SaveAction;
use App\Support\Workspace\DocumentActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayrollRunController extends Controller
{
    public function __construct(
        private readonly PayrollAccountingService $accounting,
        private readonly PayrollSettlementService $settlement,
        private readonly PayrollBankExportService $bankExport,
        private readonly AttendancePayCalculator $attendancePay,
    ) {}

    public function index(Request $request): View
    {
        $runs = PayrollRun::with(['branch', 'project'])
            ->withCount('items')
            ->when($request->filled('year'), fn ($q) => $q->where('payroll_year', $request->integer('year')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('payroll_year')
            ->orderByDesc('payroll_month')
            ->paginate(10)
            ->withQueryString();

        return view('admin.hr.payroll.index', [
            'runs' => $runs,
            'draftRuns' => PayrollRun::where('status', 'draft')->count(),
            'processedRuns' => PayrollRun::where('status', 'processed')->count(),
            'approvedRuns' => PayrollRun::whereIn('status', ['approved', 'paid'])->count(),
            'currentNet' => (float) PayrollRun::where('payroll_year', now()->year)->sum('net_amount'),
        ] + $this->formOptions());
    }

    public function create(): View
    {
        return view('admin.hr.payroll.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = $this->nextCode($data['payroll_year'], $data['payroll_month']);
        $data['status'] = 'draft';

        $run = PayrollRun::create($data);

        ActivityLog::record($request, 'Payroll', 'Created payroll run', $run->code.' - '.$run->periodLabel());

        return redirect()->route('admin.hr.payroll.show', $run)
            ->with('status', 'Payroll run "'.$run->code.'" created. Process it to generate salary items.');
    }

    /**
     * Payroll run workspace: summary header, paged items with payslip links,
     * accounting state with Finance actions, activity. Read-only.
     */
    public function show(Request $request, PayrollRun $payroll_run): View
    {
        $payroll_run->load(['branch', 'project', 'approver', 'journalEntry.lines.account', 'reversalJournal',
            'activeSettlement.paymentAccount', 'activeSettlement.journalEntry', 'activeSettlement.creator',
            'settlements.paymentAccount', 'settlements.journalEntry', 'settlements.reversalJournal']);
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $user = $request->user();
        // Salary payment and bank export act on the WHOLE run: a scoped viewer who sees only some rows gets neither.
        $wholeRun = PayrollSettlementService::coversWholeRun($user, $payroll_run);
        $settlementRole = $user->hasPermission('Payroll', 'post') && $user->hasPermission('Accounts Payable', 'process');
        $settlementError = $this->settlement->eligibilityError($payroll_run);
        $canExport = $wholeRun && $user->hasPermission('Payroll', 'export') && $payroll_run->isApproved();
        $items = $payroll_run->items()->with(['employee.department', 'employee.designation', 'employee.project'])
            ->orderBy('id')->paginate(25)->withQueryString()->fragment('items');
        $totals = $payroll_run->items()->selectRaw('COALESCE(SUM(basic_salary),0) as basic, COALESCE(SUM(total_allowances),0) as allowances, COALESCE(SUM(overtime_amount),0) as overtime, COALESCE(SUM(total_deductions),0) as deductions, COALESCE(SUM(gross_amount),0) as gross, COALESCE(SUM(net_amount),0) as net, COUNT(*) as employees')->first();

        return view('admin.hr.payroll.show', [
            'run' => $payroll_run,
            'items' => $items,
            'totals' => $totals,
            'canProcess' => $wholeRun && ! $payroll_run->isApproved() && $user->hasPermission('Payroll', 'process'),
            'canEdit' => $wholeRun && ! $payroll_run->isApproved() && $user->hasPermission('Payroll', 'edit'),
            'canApprove' => $wholeRun && $payroll_run->status === 'processed' && $user->hasPermission('Payroll', 'approve'),
            'canPost' => $wholeRun && $payroll_run->isApproved() && ! $payroll_run->reversal_journal_id && $payroll_run->accounting_status !== PayrollRun::ACCOUNTING_POSTED && $user->hasPermission('Payroll', 'post'),
            'canReverse' => $wholeRun && $payroll_run->accounting_status === PayrollRun::ACCOUNTING_POSTED && $user->hasPermission('Payroll', 'post') && $user->hasPermission('Payroll', 'approve'),
            'canViewJournal' => $user->hasPermission('Journal Entries', 'view'),
            'canViewEmployee' => $user->hasPermission('HR', 'view'),
            'activity' => DocumentActivity::latest($user, [$payroll_run->code], ['Payroll', 'Accounting']),
            // Salary payment (Phase 2)
            'wholeRun' => $wholeRun,
            'settlement' => $payroll_run->activeSettlement,
            'settlements' => $payroll_run->settlements,
            'settlementRole' => $settlementRole,
            'settlementError' => $settlementError,
            'canSettle' => $wholeRun && $settlementRole && $settlementError === null,
            'canReverseSettlement' => $wholeRun && $settlementRole && $user->hasPermission('Payroll', 'approve') && $payroll_run->isPaid(),
            'canViewSettlementFinance' => $user->hasPermission('Accounts Payable', 'view') || $user->hasPermission('Journal Entries', 'view'),
            'settlementAccounts' => PayrollSettlementService::paymentAccounts()->get(),
            // Bank export (Phase 2)
            'canExport' => $canExport,
            'canExportRole' => $user->hasPermission('Payroll', 'export'),
            'readiness' => $canExport ? $this->bankExport->readiness($payroll_run) : null,
            'exports' => $canExport ? $payroll_run->bankExports()->with('generator')->get() : collect(),
        ]);
    }

    /** Finance: record the full salary payment of a posted run from a Cash / Bank account. Replay-safe. */
    public function settle(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('Payroll', 'post') && $user->hasPermission('Accounts Payable', 'process'), 403, 'Recording a salary payment needs Payroll post and the Accounts Payable payment right.');
        abort_unless(PayrollSettlementService::coversWholeRun($user, $payroll_run), 403, 'This payroll run includes employees outside your scope; only a user authorized for the whole run can pay it.');
        $data = $request->validate([
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_account_id' => ['required', 'integer'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ], ['payment_date.before_or_equal' => 'The payment date cannot be in the future.']);
        try {
            [$settlement, $replayed] = $this->settlement->settle($payroll_run->id, $data, $user->id);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }
        if ($replayed) {
            return redirect()->to(route('admin.hr.payroll.show', $payroll_run).'#payment')
                ->with('status', 'This salary payment of SAR '.number_format((float) $settlement->amount, 2).' was already recorded on '.$settlement->payment_date->toDateString().'; nothing was added.');
        }
        ActivityLog::record($request, 'Payroll', 'Recorded salary payment', $payroll_run->code.' - SAR '.number_format((float) $settlement->amount, 2).' from '.$settlement->paymentAccount?->label());

        return redirect()->to(route('admin.hr.payroll.show', $payroll_run).'#payment')
            ->with('status', 'Salary payment recorded: '.$settlement->journalEntry?->journal_number.' (Dr payroll payable, Cr '.$settlement->paymentAccount?->account_name.'). The run is now Paid.');
    }

    /** Finance-only: reverse the salary payment; the run becomes unpaid again, the original settlement stays in history. */
    public function reverseSettlement(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('Payroll', 'post') && $user->hasPermission('Accounts Payable', 'process') && $user->hasPermission('Payroll', 'approve'), 403);
        abort_unless(PayrollSettlementService::coversWholeRun($user, $payroll_run), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Give the reason for reversing the salary payment; it is kept on the settlement.']);
        try {
            $this->settlement->reverse($payroll_run->id, trim($data['reason']), $user->id);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }
        ActivityLog::record($request, 'Payroll', 'Reversed salary payment', $payroll_run->code.': '.trim($data['reason']));

        return redirect()->to(route('admin.hr.payroll.show', $payroll_run).'#payment')
            ->with('status', 'Salary payment reversed (Dr bank / cash, Cr payroll payable); the run is unpaid again and the original settlement stays in history.');
    }

    /** Generate a new, frozen version of the generic bank transfer file (CSV). Whole-run authorization required. */
    public function bankExport(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('Payroll', 'export'), 403);
        abort_unless(PayrollSettlementService::coversWholeRun($user, $payroll_run), 403, 'This payroll run includes employees outside your scope; only a user authorized for the whole run can export it.');
        try {
            $export = $this->bankExport->generate($payroll_run, $user->id);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }
        ActivityLog::record($request, 'Payroll', 'Bank export generated', $payroll_run->code.' - '.$export->file_name.' · '.$export->row_count.' employees · SAR '.number_format((float) $export->total_amount, 2));

        return redirect()->to(route('admin.hr.payroll.show', $payroll_run).'#export')
            ->with('status', 'Bank transfer file '.$export->file_name.' generated for '.$export->row_count.' bank-transfer employees (SAR '.number_format((float) $export->total_amount, 2).'). Download it from the Bank Export section.');
    }

    /** Download a generated file exactly as it was frozen. No public URL; Payroll export + whole-run authorization. */
    public function bankExportDownload(Request $request, PayrollRun $payroll_run, int $export)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('Payroll', 'export'), 403);
        abort_unless(PayrollSettlementService::coversWholeRun($user, $payroll_run), 403);
        $file = $payroll_run->bankExports()->findOrFail($export);
        ActivityLog::record($request, 'Payroll', 'Bank export downloaded', $payroll_run->code.' - '.$file->file_name);

        return response($this->bankExport->csv($file), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$file->file_name.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Finance: post the approved run to accounting, or retry after a failure. Idempotent. */
    public function post(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        abort_unless(PayrollSettlementService::coversWholeRun($request->user(), $payroll_run), 403, 'This payroll run includes employees outside your scope; only a user authorized for the whole run can post it.');
        if (! $payroll_run->isApproved()) {
            return back()->withErrors(['posting' => 'Only an approved payroll run can be posted to accounting.']);
        }
        try {
            $this->accounting->attempt($payroll_run->id, $request->user()->id);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }
        $payroll_run->refresh();

        return redirect()->route('admin.hr.payroll.show', $payroll_run)
            ->with('status', $payroll_run->accounting_status === PayrollRun::ACCOUNTING_POSTED
                ? 'Payroll accounting posted: '.$payroll_run->journalEntry?->journal_number.'.'
                : 'Payroll accounting checked: '.$payroll_run->accountingLabel().'. Existing journals are never duplicated.');
    }

    /** Finance: reverse the posted payroll journal; the run stays approved and immutable. */
    public function reverse(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('Payroll', 'post') && $request->user()->hasPermission('Payroll', 'approve'), 403);
        abort_unless(PayrollSettlementService::coversWholeRun($request->user(), $payroll_run), 403, 'This payroll run includes employees outside your scope; only a user authorized for the whole run can reverse it.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Give the reason for reversing; it is kept on the run.']);
        try {
            $this->accounting->reverse($payroll_run->id, trim($data['reason']), $request->user()->id);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }
        ActivityLog::record($request, 'Payroll', 'Reversed payroll accounting', $payroll_run->code.': '.trim($data['reason']));

        return redirect()->route('admin.hr.payroll.show', $payroll_run)
            ->with('status', 'Reversing journal posted; the original payroll journal and the approved run stay in history.');
    }

    /** Printable payslip from the stored payroll row (historical values, never recalculated). */
    public function payslip(Request $request, PayrollRun $payroll_run, int $item): View
    {
        // The item must belong to this run and be visible to the viewer's scope (payroll_run_items are scoped through the employee).
        $row = $payroll_run->items()->with(['employee.department', 'employee.designation', 'employee.project', 'employee.branch'])->findOrFail($item);

        return view('admin.hr.payroll.payslip', [
            'run' => $payroll_run,
            'item' => $row,
            'company' => CompanyProfile::query()->first(),
            'generatedAt' => now(),
            'returnTo' => SaveAction::returnTo($request) ?? route('admin.hr.payroll.show', $payroll_run, false),
        ]);
    }

    public function edit(PayrollRun $payroll_run): View
    {
        return view('admin.hr.payroll.edit', ['run' => $payroll_run] + $this->formOptions());
    }

    public function update(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        return DB::transaction(function () use ($request, $payroll_run) {
            $payroll_run = PayrollRun::whereKey($payroll_run->id)->lockForUpdate()->firstOrFail();
            abort_unless(PayrollSettlementService::coversWholeRun($request->user(), $payroll_run), 403);
            if ($payroll_run->isApproved() || $payroll_run->isFinanciallyLocked()) {
                return back()->withErrors(['payroll' => 'An approved payroll run can no longer be edited.']);
            }

            $payroll_run->update($this->validated($request));

            ActivityLog::record($request, 'Payroll', 'Updated payroll run', $payroll_run->code);

            return redirect()->route('admin.hr.payroll.show', $payroll_run)
                ->with('status', 'Payroll run updated successfully.');
        }, 3);
    }

    public function destroy(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        return DB::transaction(function () use ($request, $payroll_run) {
            $payroll_run = PayrollRun::whereKey($payroll_run->id)->lockForUpdate()->firstOrFail();
            abort_unless(PayrollSettlementService::coversWholeRun($request->user(), $payroll_run), 403);
            if ($payroll_run->isApproved() || $payroll_run->isFinanciallyLocked()) {
                return back()->withErrors(['payroll' => 'An approved payroll run cannot be deleted.']);
            }

            $code = $payroll_run->code;
            $payroll_run->delete();

            ActivityLog::record($request, 'Payroll', 'Deleted payroll run', $code);

            return redirect()->route('admin.hr.payroll.index')
                ->with('status', 'Payroll run "'.$code.'" deleted successfully.');
        }, 3);
    }

    /**
     * Phase 3 rule: net = basic + allowances + approved overtime - deductions.
     */
    public function process(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        return DB::transaction(function () use ($request, $payroll_run) {
            $payroll_run = PayrollRun::whereKey($payroll_run->id)->lockForUpdate()->firstOrFail();
            abort_unless(PayrollSettlementService::coversWholeRun($request->user(), $payroll_run), 403);
            if ($payroll_run->isApproved() || $payroll_run->isFinanciallyLocked()) {
                return back()->withErrors(['payroll' => 'An approved payroll run cannot be reprocessed.']);
            }

            $employees = Employee::where('status', 'active')
                ->when($payroll_run->branch_id, fn ($q) => $q->where('branch_id', $payroll_run->branch_id))
                ->when($payroll_run->project_id, fn ($q) => $q->where('project_id', $payroll_run->project_id))
                ->get();

            if ($employees->isEmpty()) {
                return back()->withErrors(['payroll' => 'No active employees match this payroll run scope.']);
            }

            $payroll_run->items()->delete();

            $gross = 0.0;
            $deductions = 0.0;
            $net = 0.0;
            $rules = AttendancePayRules::current();

            foreach ($employees as $employee) {
                $item = $this->buildItem($payroll_run, $employee, $rules);

                $payroll_run->items()->create($item);

                $gross += $item['gross_amount'];
                $deductions += $item['total_deductions'];
                $net += $item['net_amount'];
            }

            $payroll_run->update([
                'total_employees' => $employees->count(),
                'gross_amount' => round($gross, 2),
                'total_deductions' => round($deductions, 2),
                'net_amount' => round($net, 2),
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            ActivityLog::record($request, 'Payroll', 'Processed payroll run', $payroll_run->code.' - '.$employees->count().' employees'.($rules->enabled() ? ' - attendance pay rules applied' : ' - attendance pay rules off'));

            return redirect()->route('admin.hr.payroll.show', $payroll_run)
                ->with('status', 'Payroll processed for '.$employees->count().' employees.');
        }, 3);
    }

    public function approve(Request $request, PayrollRun $payroll_run): RedirectResponse
    {
        $approved = DB::transaction(function () use ($request, $payroll_run) {
            // Re-check under lock: two Approve clicks or a race with Process cannot approve twice.
            $run = PayrollRun::whereKey($payroll_run->id)->lockForUpdate()->firstOrFail();
            abort_unless(PayrollSettlementService::coversWholeRun($request->user(), $run), 403, 'This payroll run includes employees outside your scope; only a user authorized for the whole run can approve it.');
            if ($run->status !== 'processed') {
                return false;
            }
            $run->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);

            return true;
        });
        if (! $approved) {
            return back()->withErrors(['payroll' => 'Only a processed payroll run can be approved.']);
        }

        ActivityLog::record($request, 'Payroll', 'Approved payroll run', $payroll_run->code);

        // Accounting runs AFTER the approval has committed and never undoes it: a failure
        // leaves the run approved with the reason for Finance, who can retry.
        try {
            $this->accounting->attempt($payroll_run->id, $request->user()->id);
        } catch (ValidationException) {
            // Recorded on the run as posting_error; shown in the Accounting section.
        }
        $payroll_run->refresh();

        return redirect()->route('admin.hr.payroll.show', $payroll_run)
            ->with('status', 'Payroll run "'.$payroll_run->code.'" approved. Accounting: '.$payroll_run->accountingLabel().'.');
    }

    private function buildItem(PayrollRun $run, Employee $employee, ?AttendancePayRules $rules = null): array
    {
        $structure = SalaryStructure::with('items')
            ->where('employee_id', $employee->id)
            ->where('status', 'active')
            ->whereDate('effective_from', '<=', $run->period_end)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $run->period_start))
            ->orderByDesc('effective_from')
            ->first();

        // Without a structure the employee's own profile is used for the allowances
        // too, not the basic salary alone: dropping them silently understated the
        // pay of anyone whose structure had not been created yet (client feedback FR-04).
        $basic = (float) ($structure?->basic_salary ?? $employee->basic_salary);
        $allowances = $structure ? (float) $structure->totalAllowances() : $employee->defaultAllowanceTotal();
        $fixedDeductions = (float) ($structure?->totalDeductions() ?? 0);

        // Attendance pay rules (client request, December 2026): absence, late and attendance overtime
        // under the rules in force at Process time; the amounts are stored on the row and never recalculated.
        $pay = $this->attendancePay->forEmployee($rules ?? AttendancePayRules::current(), $employee, $run->period_start, $run->period_end, $basic, $allowances, $fixedDeductions);
        $totals = $pay['totals'];

        return [
            'employee_id' => $employee->id,
            'basic_salary' => round($basic, 2),
            'total_allowances' => round($allowances, 2),
            'overtime_amount' => $pay['overtime_amount'],
            'total_deductions' => $pay['total_deductions'],
            'gross_amount' => $pay['gross_amount'],
            'net_amount' => $pay['net_amount'],
            'present_days' => $totals['present'] + $totals['late'],
            'leave_days' => $totals['leave'],
            'absent_days' => $totals['absent'],
            'late_minutes' => $totals['late_minutes'],
            'worked_minutes' => $totals['worked_minutes'],
            'attendance_overtime_minutes' => $totals['overtime_minutes'],
            'absence_days' => $pay['absence_days'],
            'absence_deduction' => $pay['absence_deduction'],
            'late_deduction' => $pay['late_deduction'],
            'attendance_overtime_amount' => $pay['attendance_overtime_amount'],
            'pay_rule_notes' => $pay['notes'],
            'remarks' => $structure ? null : 'No salary structure - the employee profile basic salary and allowances were used.',
        ];
    }

    private function nextCode(int $year, int $month): string
    {
        $prefix = sprintf('PR-%04d%02d', $year, $month);

        return app(DocumentNumberService::class)
            ->next('payroll-'.$year.'-'.$month, $prefix.'-', 'payroll_runs', 'code', 2);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'payroll_month' => ['required', 'integer', 'min:1', 'max:12'],
            'payroll_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $month = Carbon::create($data['payroll_year'], $data['payroll_month'], 1);

        $data['period_start'] = $data['period_start'] ?? $month->copy()->startOfMonth()->toDateString();
        $data['period_end'] = $data['period_end'] ?? $month->copy()->endOfMonth()->toDateString();

        return $data;
    }

    private function formOptions(): array
    {
        return [
            'branches' => Branch::orderBy('name')->get(),
            'projects' => Project::orderBy('name')->get(),
            'months' => collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => Carbon::create(null, $m, 1)->format('F')])->all(),
            'years' => range(now()->year - 2, now()->year + 1),
            'statuses' => PayrollRun::STATUSES,
        ];
    }
}
