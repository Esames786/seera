@extends('layouts.admin')

@section('title', __('Rental Contracts'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Rental Contracts'))

@section('content')
    @php $user = auth()->user(); $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'); @endphp
    <x-admin.page-header :title="__('Rental Contracts')" :description="__('Which machine is rented to which client under which PO, with the operator and the per hour rate. Monthly hours are entered on Rental Timesheets.')">
        @if ($user->hasPermission('Equipment', 'create'))
            <a class="btn primary" href="{{ route('admin.equipment.rentals.create') }}">{{ __('+ New Rental Contract') }}</a>
        @endif
        <a class="btn outline" href="{{ route('admin.equipment.timesheets.index') }}">{{ __('Rental Timesheets') }}</a>
        <a class="btn outline" href="{{ route('admin.equipment.timesheet-rules') }}">{{ __('Timesheet Rules') }}</a>
    </x-admin.page-header>

    <div class="card-grid">
        <x-admin.metric-card color="green" :value="$activeCount" :label="__('Active contracts')"/>
        <x-admin.metric-card color="blue" :value="$num($rules->monthlyHours())" :label="__('Standard hours per month (rules)')"/>
    </div>

    <x-admin.data-table :title="__('Rental Contracts')" :subtitle="$contracts->total().' '.__('contracts')">
        <x-slot:headerActions>
            <form method="GET" action="{{ route('admin.equipment.rentals.index') }}" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center" data-no-dirty-guard>
                <input name="search" class="input" style="width:180px" placeholder="{{ __('Contract, PO, machine, client') }}" value="{{ request('search') }}"/>
                <select name="status" class="select" style="width:auto"><option value="">{{ __('All statuses') }}</option>@foreach (\App\Models\EquipmentRentalContract::STATUSES as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ __($label) }}</option>@endforeach</select>
                <button type="submit" class="btn outline sm">{{ __('Filter') }}</button>
            </form>
        </x-slot:headerActions>
        <thead>
            <tr><th>{{ __('Contract') }}</th><th>{{ __('Machine') }}</th><th>{{ __('Client') }}</th><th>{{ __('Operator') }}</th><th>{{ __('PO') }}</th><th class="num">{{ __('Std. hours') }}</th><th class="num">{{ __('Per hour') }}</th><th>{{ __('From') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Timesheets') }}</th><th>{{ __('Actions') }}</th></tr>
        </thead>
        <tbody>
            @forelse ($contracts as $contract)
                <tr>
                    <td>{{ $contract->contract_number }}</td>
                    <td>{{ $contract->asset?->asset_code }} · {{ $contract->asset?->name }}{{ $contract->asset?->registration_number ? ' · '.$contract->asset->registration_number : '' }}</td>
                    <td>{{ $contract->customer?->name }}{{ $contract->project ? ' · '.$contract->project->code : '' }}</td>
                    <td>{{ $contract->operator?->name ?? '-' }}</td>
                    <td>{{ $contract->po_number ?: '-' }} · SAR {{ number_format((float) $contract->po_value, 2) }}</td>
                    <td class="num">{{ $num($contract->monthly_hours) }}</td>
                    <td class="num">{{ number_format((float) $contract->hourly_rate, 2) }}</td>
                    <td>{{ $contract->start_date->toDateString() }}{{ $contract->end_date ? ' → '.$contract->end_date->toDateString() : '' }}</td>
                    <td><x-admin.status-badge :status="$contract->status"/></td>
                    <td class="num">{{ $contract->timesheets_count }}</td>
                    <td style="white-space:nowrap">
                        @if ($user->hasPermission('Equipment', 'edit'))<a class="btn outline sm" href="{{ route('admin.equipment.rentals.edit', $contract) }}">{{ __('Edit') }}</a>@endif
                        @if ($user->hasPermission('Equipment', 'create') && $contract->isActive())<a class="btn primary sm" href="{{ route('admin.equipment.timesheets.create', ['contract' => $contract->id]) }}">{{ __('New Timesheet') }}</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" class="table-empty">{{ __('No rental contract yet. Register the machine under Equipment & Vehicles, then add its contract here.') }}</td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>
    {{ $contracts->links() }}
@endsection
