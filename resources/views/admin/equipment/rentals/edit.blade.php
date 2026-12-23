@extends('layouts.admin')

@section('title', __('Edit Rental Contract'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Rental Contracts / Edit'))

@section('content')
    <x-admin.page-header :title="$contract->contract_number.' — '.($contract->asset?->label() ?? '')" :description="__('Changing the PO value, days or hours changes the rate of timesheets opened from now on; timesheets already opened keep the rate they were opened with.')">
        <a class="btn primary" href="{{ route('admin.equipment.timesheets.create', ['contract' => $contract->id]) }}">{{ __('+ New Timesheet') }}</a>
        <a class="btn outline" href="{{ \App\Support\SaveAction::cancelUrl(route('admin.equipment.rentals.index')) }}">{{ __('Back to Rental Contracts') }}</a>
    </x-admin.page-header>
    @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
    @include('admin.equipment.rentals._form')

    <x-admin.data-table :title="__('Timesheets of this contract')" :subtitle="$contract->timesheets->count().' '.__('months')" id="timesheets">
        <thead><tr><th>{{ __('Timesheet') }}</th><th>{{ __('Month') }}</th><th class="num">{{ __('Hours') }}</th><th class="num">{{ __('Amount') }}</th><th class="num">{{ __('Total incl. VAT') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
            @forelse ($contract->timesheets as $sheet)
                <tr>
                    <td>{{ $sheet->timesheet_number }}</td>
                    <td>{{ $sheet->monthLabel() }}</td>
                    <td class="num">{{ number_format((float) $sheet->total_hours, 2) }}</td>
                    <td class="num">{{ number_format((float) $sheet->taxable_amount, 2) }}</td>
                    <td class="num">{{ number_format((float) $sheet->total_amount, 2) }}</td>
                    <td><x-admin.status-badge :status="$sheet->status"/></td>
                    <td><a class="btn outline sm" href="{{ route('admin.equipment.timesheets.show', $sheet) }}">{{ __('Open') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="table-empty">{{ __('No timesheet yet. Use + New Timesheet to open a month.') }}</td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>
@endsection
