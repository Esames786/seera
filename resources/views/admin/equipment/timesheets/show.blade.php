@extends('layouts.admin')

@section('title', __('Rental Timesheet'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Rental Timesheets / View'))

@section('content')
    @php
        /** @var \App\Models\EquipmentRentalTimesheet $timesheet */
        $money = fn ($n) => number_format((float) $n, 2);
        $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $contract = $timesheet->contract;
    @endphp
    <x-admin.page-header :title="$timesheet->timesheet_number.' — '.$timesheet->monthLabel()" :description="__('The month\'s timesheet as the client sees it. Approve it when the hours are final, print it for signature, then create the customer invoice.')">
        @if ($timesheet->isDraft() && $canEdit)<a class="btn primary" href="{{ route('admin.equipment.timesheets.edit', $timesheet) }}">{{ __('Enter Hours') }}</a>@endif
        <a class="btn outline" href="{{ route('admin.equipment.timesheets.print', $timesheet) }}" target="_blank" rel="noopener">{{ __('Print Timesheet') }}</a>
        <a class="btn outline" href="{{ \App\Support\SaveAction::cancelUrl(route('admin.equipment.timesheets.index')) }}">{{ __('Back to Rental Timesheets') }}</a>
    </x-admin.page-header>
    @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif

    <div class="card workspace-header" data-workspace-header>
        <div class="identity">
            <h2>{{ $timesheet->asset?->name }}{{ $timesheet->asset?->registration_number ? ' · '.$timesheet->asset->registration_number : '' }}</h2>
            <div><x-admin.status-badge :status="$timesheet->status"/> <span class="badge blue">{{ $timesheet->monthLabel() }}</span>@if ($timesheet->invoice) <span class="badge green">{{ $timesheet->invoice->invoice_number }}</span>@endif</div>
        </div>
        <dl>
            <dt>{{ __('Operator Name') }}</dt><dd>{{ $timesheet->operator?->name ?? '-' }}</dd>
            <dt>{{ __('Owner') }}</dt><dd>{{ $timesheet->asset?->owner_name ?? '-' }}</dd>
            <dt>{{ __('Project') }}</dt><dd>{{ $timesheet->project ? $timesheet->project->code.' · '.$timesheet->project->name : '-' }}</dd>
            <dt>{{ __('Prepared by') }}</dt><dd>{{ $timesheet->preparer?->name ?? '-' }}</dd>
        </dl>
        <dl>
            <dt>{{ __('Client') }}</dt><dd>{{ $timesheet->customer?->name }}</dd>
            <dt>{{ __('Subject') }}</dt><dd>{{ $contract?->subject ?? '-' }}{{ $contract?->po_number ? ' · PO '.$contract->po_number : '' }}</dd>
            <dt>{{ __('Contract') }}</dt><dd>{{ $contract?->contract_number }} · {{ $num($contract?->monthly_hours) }} h · SAR {{ $money($contract?->po_value) }}</dd>
            <dt>{{ __('Approved by') }}</dt><dd>{{ $timesheet->approver ? $timesheet->approver->name.' · '.$timesheet->approved_at?->format('Y-m-d H:i') : '-' }}</dd>
        </dl>
    </div>

    <div class="card" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:16px" id="actions">
        @if ($timesheet->isDraft() && $canApprove)
            <form method="POST" action="{{ route('admin.equipment.timesheets.approve', $timesheet) }}">@csrf<button type="submit" class="btn primary" @disabled((float) $timesheet->total_hours <= 0)>{{ __('Approve Timesheet') }}</button></form>
        @endif
        @if ($timesheet->isApproved() && $canApprove)
            <form method="POST" action="{{ route('admin.equipment.timesheets.reopen', $timesheet) }}">@csrf<button type="submit" class="btn outline">{{ __('Reopen for Changes') }}</button></form>
        @endif
        @if ($timesheet->isApproved() && $canInvoice)
            <form method="POST" action="{{ route('admin.equipment.timesheets.invoice', $timesheet) }}">@csrf<button type="submit" class="btn primary">{{ __('Create Customer Invoice') }}</button></form>
        @endif
        @if ($timesheet->invoice && $canViewInvoice)
            <a class="btn outline" href="{{ route('admin.accounting.accounts-receivable.show', $timesheet->invoice) }}">{{ __('Open Invoice') }} {{ $timesheet->invoice->invoice_number }}</a>
        @endif
        <span class="small">
            @if ($timesheet->isDraft()){{ __('Draft: hours can still change. Approve when the month is final.') }}
            @elseif ($timesheet->isApproved()){{ __('Approved: read-only. Create the customer invoice, or reopen to change the hours.') }}
            @else{{ __('Invoiced: the hours and amounts are frozen with the invoice.') }}@endif
        </span>
    </div>

    <x-admin.data-table :title="__('TIME SHEET').' — '.$timesheet->monthLabel()" :subtitle="__('MONTH: :from - :to', ['from' => $timesheet->period_start->format('d M'), 'to' => $timesheet->period_end->format('d M Y')])" id="hours">
        <tr><td style="padding:0;border:0">@include('admin.equipment.timesheets._grid', ['editable' => false])</td></tr>
    </x-admin.data-table>

    <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px">
        <x-admin.data-table :title="__('Totals')" class="detail-table" id="totals">
            <tbody>
                <tr><th>{{ __('PO Value') }}</th><td class="num">{{ $money($contract?->po_value) }}</td></tr>
                <tr><th>{{ __('No of Hour') }}</th><td class="num">{{ $num($timesheet->regular_hours) }}</td></tr>
                <tr><th>{{ __('Over Time') }}</th><td class="num">{{ $num($timesheet->overtime_hours) }}</td></tr>
                <tr><th>{{ __('Total Hours') }}</th><td class="num">{{ $num($timesheet->total_hours) }}</td></tr>
                <tr><th>{{ __('Per Hour Rate') }}</th><td class="num">{{ $money($timesheet->hourly_rate) }}{{ (float) $timesheet->overtime_rate != (float) $timesheet->hourly_rate ? ' · '.__('overtime').' '.$money($timesheet->overtime_rate) : '' }}</td></tr>
                <tr><th>{{ __('Amount') }}</th><td class="num">SAR {{ $money($timesheet->taxable_amount) }}</td></tr>
                <tr><th>{{ __('VAT') }} {{ $num($timesheet->vat_rate) }} %</th><td class="num">{{ $money($timesheet->vat_amount) }}</td></tr>
                <tr><th>{{ __('Total') }}</th><td class="num"><strong>SAR {{ $money($timesheet->total_amount) }}</strong></td></tr>
            </tbody>
        </x-admin.data-table>
        <x-admin.data-table :title="__('Notes and attendance')" class="detail-table" id="notes">
            <tbody>
                <tr><th>{{ __('Notes') }}</th><td>{{ $timesheet->notes ?: '-' }}</td></tr>
                <tr><th>{{ __('Operator attendance') }}</th><td>{{ $timesheet->attendance_synced_at ? __('Written from this timesheet on :time', ['time' => $timesheet->attendance_synced_at->format('Y-m-d H:i')]) : __('Not written from this timesheet') }}
                    @if ($timesheet->operator) · <a href="{{ route('admin.hr.attendance.sheet', [$timesheet->operator, 'month' => $timesheet->period_start->format('Y-m')]) }}">{{ __('Attendance Sheet') }}</a>@endif</td></tr>
                <tr><th>{{ __('Customer invoice') }}</th><td>{{ $timesheet->invoice?->invoice_number ?? __('Not created yet') }}</td></tr>
            </tbody>
        </x-admin.data-table>
    </div>
@endsection
