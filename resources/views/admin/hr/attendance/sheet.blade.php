@extends('layouts.admin')

@section('title', __('Attendance Sheet'))
@section('breadcrumb', __('HR & Payroll / Attendance / Attendance Sheet'))

@section('content')
    @php
        $hours = fn (?int $minutes) => $minutes === null ? '-' : sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    @endphp
    <x-admin.page-header :title="__('Attendance Sheet:').' '.$employee->name" :description="__('One row per calendar day: check-in, check-out, hours worked after the shift break, late and overtime minutes. Totals feed the payroll item of the same period for reference; salary amounts are not changed here.')">
        <a class="btn outline" href="{{ route('admin.hr.employees.show', $employee) }}">{{ __('Back to Employee') }}</a>
        <a class="btn outline" href="{{ route('admin.hr.attendance.index', ['employee' => $employee->id, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">{{ __('Attendance Register') }}</a>
        <a class="btn outline" href="{{ route('admin.hr.attendance.monthly', ['employee' => $employee->id, 'month' => $from->format('Y-m')]) }}">{{ __('Monthly Entry') }}</a>
        <button type="button" class="btn outline" onclick="window.print()">{{ __('Print') }}</button>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.hr.attendance.sheet', $employee) }}" class="filter-bar" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-bottom:16px" data-no-dirty-guard>
        <div>
            <label for="month">{{ __('Month') }}</label>
            <input id="month" name="month" type="month" class="input" value="{{ $from->format('Y-m') }}"/>
        </div>
        <button type="submit" class="btn primary">{{ __('Show') }}</button>
        <a class="btn outline" href="{{ route('admin.hr.attendance.sheet', [$employee, 'month' => $from->copy()->subMonth()->format('Y-m')]) }}">{{ __('Previous month') }}</a>
        <a class="btn outline" href="{{ route('admin.hr.attendance.sheet', [$employee, 'month' => $from->copy()->addMonth()->format('Y-m')]) }}">{{ __('Next month') }}</a>
    </form>

    <div class="card-grid">
        <x-admin.metric-card color="green" :value="$summary['present']" :label="__('Present days')"/>
        <x-admin.metric-card color="yellow" :value="$summary['late']" :label="__('Late days')"/>
        <x-admin.metric-card color="red" :value="$summary['absent']" :label="__('Absent days')"/>
        <x-admin.metric-card color="cyan" :value="$summary['leave']" :label="__('Leave days')"/>
        <x-admin.metric-card color="blue" :value="$hours($summary['worked_minutes'])" :label="__('Hours worked')"/>
        <x-admin.metric-card color="blue" :value="$hours($summary['overtime_minutes'])" :label="__('Overtime hours')"/>
        <x-admin.metric-card color="yellow" :value="$summary['late_minutes']" :label="__('Late minutes')"/>
    </div>

    <x-admin.data-table :title="__('Daily attendance').' — '.$from->isoFormat('MMMM YYYY')" :subtitle="$employee->employee_code.' · '.($employee->department?->name ?? '-').' · '.__('Recorded days').': '.$summary['recorded_days'].' / '.$days->count()" id="sheet">
        <thead>
            <tr><th>{{ __('Date') }}</th><th>{{ __('Day') }}</th><th>{{ __('Shift') }}</th><th>{{ __('Check In') }}</th><th>{{ __('Check Out') }}</th><th>{{ __('Hours worked') }}</th><th>{{ __('Late (min)') }}</th><th>{{ __('Overtime (min)') }}</th><th>{{ __('Status') }}</th><th>{{ __('Source') }}</th></tr>
        </thead>
        <tbody>
            @foreach ($days as $day)
                @php $record = $records->get($day->toDateString()); @endphp
                <tr>
                    <td>{{ $day->toDateString() }}</td>
                    <td>{{ __($day->format('l')) }}</td>
                    <td>{{ $record?->shift?->name ?? '-' }}</td>
                    <td>{{ $record?->check_in ? substr($record->check_in, 0, 5) : '-' }}</td>
                    <td>{{ $record?->check_out ? substr($record->check_out, 0, 5) : '-' }}</td>
                    <td>{{ $record ? $hours($record->workedMinutes()) : '-' }}</td>
                    <td>{{ $record?->late_minutes ?? '-' }}</td>
                    <td>{{ $record?->overtime_minutes ?? '-' }}</td>
                    <td>@if($record)<x-admin.status-badge :status="$record->status"/>@else<span class="small">{{ __('No record') }}</span>@endif</td>
                    <td>{{ $record ? $record->sourceLabel() : '-' }}</td>
                </tr>
            @endforeach
            <tr>
                <th colspan="5">{{ __('Totals') }}</th>
                <th>{{ $hours($summary['worked_minutes']) }}</th>
                <th>{{ $summary['late_minutes'] }}</th>
                <th>{{ $summary['overtime_minutes'] }}</th>
                <th colspan="2">{{ __('Present') }} {{ $summary['present'] }} · {{ __('Late') }} {{ $summary['late'] }} · {{ __('Absent') }} {{ $summary['absent'] }} · {{ __('Leave') }} {{ $summary['leave'] }}</th>
            </tr>
        </tbody>
    </x-admin.data-table>
    <p class="small">{{ __('Hours worked = check-out minus check-in minus the shift break (a check-out before the check-in is read as the next day). Days without a record are shown as empty rows; overtime stays a separate approved claim for payroll.') }}</p>
@endsection
