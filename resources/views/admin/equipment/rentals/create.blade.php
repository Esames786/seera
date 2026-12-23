@extends('layouts.admin')

@section('title', __('New Rental Contract'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Rental Contracts / New'))

@section('content')
    <x-admin.page-header :title="__('New Rental Contract')" :description="__('A machine rented to a client with its operator under one PO. The per hour rate is the PO value divided by the standard hours (working days × hours per day); every monthly timesheet bills the hours worked at that rate.')">
        <a class="btn outline" href="{{ \App\Support\SaveAction::cancelUrl(route('admin.equipment.rentals.index')) }}">{{ __('Back to Rental Contracts') }}</a>
    </x-admin.page-header>
    @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
    @include('admin.equipment.rentals._form', ['contract' => null])
@endsection
