@extends('layouts.admin')

@section('title', __('Rental Timesheets'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Rental Timesheets'))

@section('content')
    @php $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'); @endphp
    <x-admin.page-header :title="__('Rental Timesheets')" :description="__('One timesheet per machine per month: hours per day, the amount at the contract rate, VAT and the customer invoice. Draft → Approved → Invoiced.')">
        @if ($canCreate)
            <a class="btn primary" href="{{ route('admin.equipment.timesheets.create') }}">{{ __('+ New Timesheet') }}</a>
        @endif
        <a class="btn outline" href="{{ route('admin.equipment.rentals.index') }}">{{ __('Rental Contracts') }}</a>
        <a class="btn outline" href="{{ route('admin.equipment.timesheet-rules') }}">{{ __('Timesheet Rules') }}</a>
    </x-admin.page-header>

    <div class="card-grid">
        <x-admin.metric-card color="gray" :value="$counts['draft']" :label="__('Draft')"/>
        <x-admin.metric-card color="green" :value="$counts['approved']" :label="__('Approved, not invoiced')"/>
        <x-admin.metric-card color="blue" :value="$counts['invoiced']" :label="__('Invoiced')"/>
    </div>

    <x-admin.data-table :title="__('Rental Timesheets')" :subtitle="$timesheets->total().' '.__('timesheets')">
        <x-slot:headerActions>
            <form method="GET" action="{{ route('admin.equipment.timesheets.index') }}" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center" data-no-dirty-guard>
                <input name="search" class="input" style="width:170px" placeholder="{{ __('Timesheet, machine, client') }}" value="{{ request('search') }}"/>
                <input name="month" type="month" class="input" style="width:auto" value="{{ request('month') }}"/>
                <select name="status" class="select" style="width:auto"><option value="">{{ __('All statuses') }}</option>@foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ __($label) }}</option>@endforeach</select>
                <button type="submit" class="btn outline sm">{{ __('Filter') }}</button>
            </form>
        </x-slot:headerActions>
        <thead>
            <tr><th>{{ __('Timesheet') }}</th><th>{{ __('Month') }}</th><th>{{ __('Machine') }}</th><th>{{ __('Client') }}</th><th>{{ __('Operator') }}</th><th class="num">{{ __('Regular h') }}</th><th class="num">{{ __('Overtime h') }}</th><th class="num">{{ __('Amount') }}</th><th class="num">{{ __('Total incl. VAT') }}</th><th>{{ __('Status') }}</th><th>{{ __('Invoice') }}</th><th>{{ __('Actions') }}</th></tr>
        </thead>
        <tbody>
            @forelse ($timesheets as $sheet)
                <tr>
                    <td>{{ $sheet->timesheet_number }}</td>
                    <td>{{ $sheet->monthLabel() }}</td>
                    <td>{{ $sheet->asset?->name }}{{ $sheet->asset?->registration_number ? ' · '.$sheet->asset->registration_number : '' }}</td>
                    <td>{{ $sheet->customer?->name }}</td>
                    <td>{{ $sheet->operator?->name ?? '-' }}</td>
                    <td class="num">{{ $num($sheet->regular_hours) }}</td>
                    <td class="num">{{ $num($sheet->overtime_hours) }}</td>
                    <td class="num">{{ number_format((float) $sheet->taxable_amount, 2) }}</td>
                    <td class="num">{{ number_format((float) $sheet->total_amount, 2) }}</td>
                    <td><x-admin.status-badge :status="$sheet->status"/></td>
                    <td>{{ $sheet->invoice?->invoice_number ?? '-' }}</td>
                    <td style="white-space:nowrap">
                        <a class="btn outline sm" href="{{ route('admin.equipment.timesheets.show', $sheet) }}">{{ __('Open') }}</a>
                        <a class="btn outline sm" href="{{ route('admin.equipment.timesheets.print', $sheet) }}" target="_blank" rel="noopener">{{ __('Print') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="12" class="table-empty">{{ __('No timesheet yet. Add a rental contract, then open its first month with + New Timesheet.') }}</td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>
    {{ $timesheets->links() }}
@endsection
