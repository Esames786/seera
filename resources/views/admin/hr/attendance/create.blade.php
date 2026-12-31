@extends('layouts.admin')

@section('title', 'Add Attendance')
@section('breadcrumb', 'HR & Payroll / Attendance / Manual Attendance')

@section('content')
    <x-admin.page-header title="Manual Attendance" description="Record a check-in/check-out entry for an employee">
        <a class="btn outline" href="{{ route('admin.hr.attendance.monthly') }}">{{ __('Enter a whole month') }}</a>
    </x-admin.page-header>

    @include('admin.hr.attendance._form')
@endsection
