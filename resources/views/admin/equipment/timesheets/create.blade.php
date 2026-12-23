@extends('layouts.admin')

@section('title', __('New Rental Timesheet'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Rental Timesheets / New'))

@section('content')
    <x-admin.page-header :title="__('New Rental Timesheet')" :description="__('Choose the rental contract and the month. The timesheet opens with every day of the month and the weekly off days marked; enter the hours on the next screen.')">
        <a class="btn outline" href="{{ route('admin.equipment.timesheets.index') }}">{{ __('Back to Rental Timesheets') }}</a>
    </x-admin.page-header>
    @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('admin.equipment.timesheets.store') }}" id="timesheet-open-form">
        @csrf
        <x-admin.form-section :title="__('Contract and month')" columns="2">
            <div>
                <label for="contract_id">{{ __('Rental contract *') }}</label>
                <select id="contract_id" name="contract_id" class="select" required>
                    <option value="">{{ __('Select...') }}</option>
                    @foreach ($contracts as $contract)
                        <option value="{{ $contract->id }}" @selected((int) old('contract_id', $contractId) === $contract->id)>{{ $contract->contract_number }} · {{ $contract->asset?->name }}{{ $contract->asset?->registration_number ? ' ('.$contract->asset->registration_number.')' : '' }} · {{ $contract->customer?->name }}{{ $contract->operator ? ' · '.$contract->operator->name : '' }}</option>
                    @endforeach
                </select>
                @if ($contracts->isEmpty())<span class="small">{{ __('No active rental contract. Add one under Rental Contracts first.') }}</span>@endif
            </div>
            <div>
                <label for="month">{{ __('Month *') }}</label>
                <input id="month" name="month" type="month" class="input" required value="{{ old('month', $month) }}" max="{{ now()->format('Y-m') }}"/>
            </div>
        </x-admin.form-section>
        <div class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="submit" class="btn primary" @disabled($contracts->isEmpty())>{{ __('Open Timesheet') }}</button>
            <a class="btn outline" href="{{ route('admin.equipment.timesheets.index') }}">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
