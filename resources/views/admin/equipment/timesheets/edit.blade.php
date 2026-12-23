@extends('layouts.admin')

@section('title', __('Rental Timesheet'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Rental Timesheets / Enter Hours'))

@section('content')
    @php
        /** @var \App\Models\EquipmentRentalTimesheet $timesheet */
        $money = fn ($n) => number_format((float) $n, 2);
        $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $contract = $timesheet->contract;
    @endphp
    <x-admin.page-header :title="$timesheet->timesheet_number.' — '.$timesheet->monthLabel()" :description="__('Enter the hours worked each day, exactly as on the paper timesheet. Save keeps the draft; approve it from the timesheet page when the month is complete.')">
        <a class="btn outline" href="{{ route('admin.equipment.timesheets.show', $timesheet) }}">{{ __('Timesheet Page') }}</a>
        <a class="btn outline" href="{{ \App\Support\SaveAction::cancelUrl(route('admin.equipment.timesheets.index')) }}">{{ __('Back to Rental Timesheets') }}</a>
    </x-admin.page-header>
    @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif

    <div class="card workspace-header" data-workspace-header>
        <div class="identity">
            <h2>{{ $timesheet->asset?->name }}{{ $timesheet->asset?->registration_number ? ' · '.$timesheet->asset->registration_number : '' }}</h2>
            <div><x-admin.status-badge :status="$timesheet->status"/> <span class="badge blue">{{ $timesheet->monthLabel() }}</span></div>
        </div>
        <dl>
            <dt>{{ __('Operator Name') }}</dt><dd>{{ $timesheet->operator?->name ?? '-' }}</dd>
            <dt>{{ __('Owner') }}</dt><dd>{{ $timesheet->asset?->owner_name ?? '-' }}</dd>
            <dt>{{ __('Project') }}</dt><dd>{{ $timesheet->project ? $timesheet->project->code.' · '.$timesheet->project->name : '-' }}</dd>
        </dl>
        <dl>
            <dt>{{ __('Client') }}</dt><dd>{{ $timesheet->customer?->name }}</dd>
            <dt>{{ __('Subject') }}</dt><dd>{{ $contract?->subject ?? '-' }}{{ $contract?->po_number ? ' · PO '.$contract->po_number : '' }}</dd>
            <dt>{{ __('PO value / per hour rate') }}</dt><dd>SAR {{ $money($contract?->po_value) }} · {{ $num($contract?->monthly_hours) }} h · SAR {{ $money($timesheet->hourly_rate) }}</dd>
        </dl>
    </div>

    <form method="POST" action="{{ route('admin.equipment.timesheets.update', $timesheet) }}" id="timesheet-form" data-timesheet-form data-hourly-rate="{{ (float) $timesheet->hourly_rate }}" data-overtime-rate="{{ (float) $timesheet->overtime_rate }}" data-vat-rate="{{ (float) $timesheet->vat_rate }}" data-standard-hours="{{ (float) ($contract?->hours_per_day ?? $rules->get('hours_per_day')) }}">
        @csrf
        @method('PUT')
        <x-admin.form-section :title="__('MONTH: :from - :to', ['from' => $timesheet->period_start->format('d M'), 'to' => $timesheet->period_end->format('d M Y')])">
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
                <button type="button" class="btn outline sm" data-fill-standard>{{ __('Fill :n h on every working day', ['n' => $num($contract?->hours_per_day ?? $rules->get('hours_per_day'))]) }}</button>
                <button type="button" class="btn outline sm" data-clear-hours>{{ __('Clear all hours') }}</button>
            </div>
            @include('admin.equipment.timesheets._grid', ['editable' => true])
        </x-admin.form-section>

        <x-admin.form-section :title="__('Totals')" columns="4">
            <div><label>{{ __('No of Hour') }}</label><div class="input" data-total="regular">{{ $num($timesheet->regular_hours) }}</div></div>
            <div><label>{{ __('Over Time') }}</label><div class="input" data-total="overtime">{{ $num($timesheet->overtime_hours) }}</div></div>
            <div><label>{{ __('Total Hours') }}</label><div class="input" data-total="hours">{{ $num($timesheet->total_hours) }}</div></div>
            <div><label>{{ __('Per Hour Rate') }}</label><div class="input">{{ $money($timesheet->hourly_rate) }}</div></div>
            <div><label>{{ __('Amount') }}</label><div class="input" data-total="amount">{{ $money($timesheet->taxable_amount) }}</div></div>
            <div><label>{{ __('VAT') }} {{ $num($timesheet->vat_rate) }} %</label><div class="input" data-total="vat">{{ $money($timesheet->vat_amount) }}</div></div>
            <div><label>{{ __('Total') }}</label><div class="input" data-total="total"><strong>{{ $money($timesheet->total_amount) }}</strong></div></div>
            <div style="grid-column:1 / -1">
                <label for="notes">{{ __('Notes') }}</label>
                <textarea id="notes" name="notes" class="textarea" rows="2" maxlength="2000">{{ old('notes', $timesheet->notes) }}</textarea>
            </div>
        </x-admin.form-section>

        <x-admin.form-actions :cancel="route('admin.equipment.timesheets.show', $timesheet)" :closeLabel="__('Save & go to timesheet')"/>
    </form>
    <p class="small">{{ $rules->get('sync_attendance') && $timesheet->operator_employee_id
        ? __('Saving also writes the operator\'s attendance for these days (present, hours worked, overtime minutes). Days with no hours are left without a record.')
        : __('Attendance is not written from this timesheet (no operator on the contract, or the rule is switched off).') }}</p>
<script>
(function () {
    var form = document.querySelector('[data-timesheet-form]'); if (!form) return;
    var hourly = parseFloat(form.dataset.hourlyRate) || 0, otRate = parseFloat(form.dataset.overtimeRate) || 0, vat = parseFloat(form.dataset.vatRate) || 0, std = parseFloat(form.dataset.standardHours) || 0;
    var fmt = function (n) { return n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
    var short = function (n) { return (Math.round(n * 100) / 100).toString(); };
    function sum(kind) { var t = 0; form.querySelectorAll('[data-hours="' + kind + '"]').forEach(function (i) { t += parseFloat(i.value) || 0; }); return Math.round(t * 100) / 100; }
    function set(name, text) { var el = form.querySelector('[data-total="' + name + '"]'); if (el) el.textContent = text; }
    function recalc() {
        var r = sum('regular'), o = sum('overtime');
        var amount = Math.round((r * hourly + o * otRate) * 100) / 100, vatAmount = Math.round(amount * vat) / 100;
        set('regular', short(r)); set('overtime', short(o)); set('hours', short(r + o)); set('amount', fmt(amount)); set('vat', fmt(vatAmount)); set('total', fmt(amount + vatAmount));
    }
    form.addEventListener('input', function (e) { if (e.target.matches('[data-hours]')) recalc(); });
    var fill = form.querySelector('[data-fill-standard]');
    if (fill) fill.addEventListener('click', function () {
        form.querySelectorAll('[data-hours="regular"]').forEach(function (i) { if (!i.closest('td').style.background) i.value = std ? short(std) : ''; });
        recalc();
    });
    var clear = form.querySelector('[data-clear-hours]');
    if (clear) clear.addEventListener('click', function () { form.querySelectorAll('[data-hours]').forEach(function (i) { i.value = ''; }); recalc(); });
    recalc();
})();
</script>
@endsection
