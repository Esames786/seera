@extends('layouts.admin')

@section('title', __('Monthly Attendance'))
@section('breadcrumb', __('HR & Payroll / Attendance / Monthly Entry'))

@section('content')
    @php
        $hoursMode = $mode === 'hours';
        $hrs = fn (?int $minutes) => $minutes === null ? '-' : sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
        $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $editable = $employee && $canEdit;
    @endphp
    <x-admin.page-header :title="__('Monthly Attendance')" :description="__('Pick an employee and a month: every day of the month is listed once. Type the hours of each day (Regular Hours / Over Time, as on the paper timesheet) or the check-in and check-out, then save the whole month at once. Days without a record stay empty.')">
        <a class="btn outline" href="{{ route('admin.hr.attendance.index') }}">{{ __('Attendance Register') }}</a>
        <a class="btn outline" href="{{ route('admin.hr.attendance.create') }}">{{ __('Single day entry') }}</a>
        <a class="btn outline" href="{{ route('admin.hr.attendance.monthly.rules') }}">{{ __('Monthly Entry Rules') }}</a>
        @if ($employee)
            <a class="btn outline" href="{{ route('admin.hr.attendance.monthly.print', ['employee' => $employee->id, 'month' => $from->format('Y-m')]) }}" target="_blank" rel="noopener">{{ __('Print Month Sheet') }}</a>
            <a class="btn outline" href="{{ route('admin.hr.attendance.sheet', [$employee, 'month' => $from->format('Y-m')]) }}">{{ __('Attendance Sheet') }}</a>
        @endif
    </x-admin.page-header>

    @if (session('status'))
        <div class="alert success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert error">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('admin.hr.attendance.monthly') }}" class="filter-bar" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-bottom:16px" data-no-dirty-guard id="monthly-picker">
        <div style="min-width:260px">
            <label for="employee">{{ __('Employee') }}</label>
            <select id="employee" name="employee" class="select" required>
                <option value="">{{ __('Select...') }}</option>
                @foreach ($employees as $option)
                    <option value="{{ $option->id }}" @selected($employee && $employee->id === $option->id)>{{ $option->name }} · {{ $option->employee_code }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="month">{{ __('Month') }}</label>
            <input id="month" name="month" type="month" class="input" value="{{ $from->format('Y-m') }}" max="{{ $currentMonth }}" required/>
        </div>
        @if ($rules->get('allow_mode_switch'))
            <div>
                <label for="mode">{{ __('Enter as') }}</label>
                <select id="mode" name="mode" class="select" onchange="if (this.form.employee.value) this.form.submit()">
                    <option value="hours" @selected($hoursMode)>{{ __('Hours per day') }}</option>
                    <option value="times" @selected(! $hoursMode)>{{ __('Check-in and check-out') }}</option>
                </select>
            </div>
        @else
            <input type="hidden" name="mode" value="{{ $mode }}"/>
        @endif
        <button type="submit" class="btn primary">{{ __('Show month') }}</button>
        @if ($employee)
            <a class="btn outline" href="{{ route('admin.hr.attendance.monthly', ['employee' => $employee->id, 'month' => $from->copy()->subMonth()->format('Y-m'), 'mode' => $mode]) }}">{{ __('Previous month') }}</a>
            @if ($from->format('Y-m') < $currentMonth)
                <a class="btn outline" href="{{ route('admin.hr.attendance.monthly', ['employee' => $employee->id, 'month' => $from->copy()->addMonth()->format('Y-m'), 'mode' => $mode]) }}">{{ __('Next month') }}</a>
            @endif
        @endif
    </form>

    @if (! $employee)
        <p class="help-box">{{ __('Choose an employee and a month to open the sheet. Rules in force:') }}
            @foreach ($rules->summaryParts() as [$template, $params]){{ __($template, $params) }}@if(! $loop->last) · @endif @endforeach
        </p>
    @else
        <div class="card-grid">
            <x-admin.metric-card color="green" :value="$summary['present'] + $summary['late'] + $summary['half_day']" :label="__('Days present')"/>
            <x-admin.metric-card color="red" :value="$summary['absent']" :label="__('Absent days')"/>
            <x-admin.metric-card color="cyan" :value="$summary['leave']" :label="__('Leave days')"/>
            <x-admin.metric-card color="blue" :value="$hrs($summary['worked_minutes'])" :label="__('Hours worked')"/>
            <x-admin.metric-card color="blue" :value="$hrs($summary['overtime_minutes'])" :label="__('Overtime hours')"/>
            <x-admin.metric-card color="green" :value="$hrs($summary['worked_minutes'] + $summary['overtime_minutes'])" :label="__('Total hours (incl. overtime)')"/>
        </div>

        <form method="POST" action="{{ route('admin.hr.attendance.monthly.update') }}" id="monthly-attendance-form" data-monthly-attendance data-mode="{{ $mode }}" data-fill-hours="{{ $num($rules->get('hours_per_day')) }}" data-day-start="{{ $rules->get('day_start') }}" data-day-end="{{ $rules->checkOutAfter((float) $rules->get('hours_per_day')) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="employee_id" value="{{ $employee->id }}"/>
            <input type="hidden" name="month" value="{{ $from->format('Y-m') }}"/>
            <input type="hidden" name="mode" value="{{ $mode }}"/>

            <x-admin.data-table :title="$employee->name.' — '.$from->isoFormat('MMMM YYYY')" :subtitle="$employee->employee_code.' · '.($employee->designation?->name ?? $employee->department?->name ?? '-').' · '.($employee->project?->name ?? __('No project')).' · '.($hoursMode ? __('Hours per day') : __('Check-in and check-out'))" id="month-grid">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Day') }}</th>
                        <th>{{ __('Status') }}</th>
                        @if ($hoursMode)
                            <th>{{ __('Regular Hours') }}</th>
                        @else
                            <th>{{ __('Check In') }}</th>
                            <th>{{ __('Check Out') }}</th>
                        @endif
                        <th>{{ __('Over Time (h)') }}</th>
                        <th>{{ __('Total Hours') }}</th>
                        <th>{{ __('Note') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $k = $row['key'];
                            $disabled = ! $editable || $row['locked'] || $row['is_future'];
                            $style = $row['is_off'] ? 'background:#fffbe0' : '';
                        @endphp
                        <tr data-day="{{ $k }}" data-off="{{ $row['is_off'] ? 1 : 0 }}" data-locked="{{ $disabled ? 1 : 0 }}" style="{{ $style }}">
                            <td>{{ $k }}</td>
                            <td>{{ __($row['date']->format('l')) }}@if ($row['is_off']) <span class="small">({{ __('off') }})</span>@endif</td>
                            <td>
                                <select name="days[{{ $k }}][status]" class="select" style="min-width:7.5em;padding:3px 4px" data-field="status" @disabled($disabled) aria-label="{{ __('Status on :date', ['date' => $k]) }}">
                                    <option value="">{{ __('— none —') }}</option>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('days.'.$k.'.status', $row['status']) === $status)>{{ __(ucfirst($status)) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            @if ($hoursMode)
                                <td><input name="days[{{ $k }}][regular]" type="number" min="0" max="24" step="0.5" inputmode="decimal" class="input" style="width:4.5em;padding:3px 4px;text-align:center" value="{{ old('days.'.$k.'.regular', $row['regular']) }}" data-field="regular" @disabled($disabled) aria-label="{{ __('Regular hours on :date', ['date' => $k]) }}"/></td>
                            @else
                                <td><input name="days[{{ $k }}][check_in]" type="time" class="input" style="width:7em;padding:3px 4px" value="{{ old('days.'.$k.'.check_in', $row['check_in']) }}" data-field="check_in" @disabled($disabled) aria-label="{{ __('Check-in on :date', ['date' => $k]) }}"/></td>
                                <td><input name="days[{{ $k }}][check_out]" type="time" class="input" style="width:7em;padding:3px 4px" value="{{ old('days.'.$k.'.check_out', $row['check_out']) }}" data-field="check_out" @disabled($disabled) aria-label="{{ __('Check-out on :date', ['date' => $k]) }}"/></td>
                            @endif
                            <td><input name="days[{{ $k }}][overtime]" type="number" min="0" max="24" step="0.5" inputmode="decimal" class="input" style="width:4.5em;padding:3px 4px;text-align:center" value="{{ old('days.'.$k.'.overtime', $row['overtime']) }}" data-field="overtime" @disabled($disabled) aria-label="{{ __('Overtime hours on :date', ['date' => $k]) }}"/></td>
                            <td data-worked>{{ $row['record'] ? $hrs($row['worked_minutes'] + (int) $row['record']->overtime_minutes) : '-' }}</td>
                            <td class="small">
                                @if ($row['locked'])
                                    {{ __('GPS record, kept as captured') }} · {{ $row['record']->sourceLabel() }}
                                @elseif ($row['is_future'])
                                    {{ __('Future day') }}
                                @elseif ($row['record'])
                                    {{ $row['record']->remarks ? \Illuminate\Support\Str::limit($row['record']->remarks, 40) : $row['record']->sourceLabel() }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <th colspan="3">{{ __('Totals') }}</th>
                        @if ($hoursMode)
                            <th data-total="regular">{{ $num($rows->sum('worked_minutes') / 60) }}</th>
                        @else
                            <th colspan="2" data-total="days">{{ $rows->filter(fn ($r) => $r['record'])->count() }} {{ __('days') }}</th>
                        @endif
                        <th data-total="overtime">{{ $num($summary['overtime_minutes'] / 60) }}</th>
                        <th data-total="hours">{{ $hrs($summary['worked_minutes'] + $summary['overtime_minutes']) }}</th>
                        <th></th>
                    </tr>
                </tbody>
            </x-admin.data-table>

            @if ($editable)
                <div class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                    <button type="submit" class="btn primary">{{ __('Save Month') }}</button>
                    <button type="button" class="btn outline" data-fill>{{ $hoursMode ? __('Fill working days with :hours h', ['hours' => $num($rules->get('hours_per_day'))]) : __('Fill working days :from–:to', ['from' => $rules->get('day_start'), 'to' => $rules->checkOutAfter((float) $rules->get('hours_per_day'))]) }}</button>
                    <button type="button" class="btn outline" data-clear>{{ __('Clear empty-able days') }}</button>
                    <a class="btn outline" href="{{ route('admin.hr.attendance.monthly', ['employee' => $employee->id, 'month' => $from->format('Y-m'), 'mode' => $mode]) }}">{{ __('Cancel') }}</a>
                </div>
                <p class="small">{{ __('Fill only touches empty working days; a day set to "— none —" with no hours or times is removed when you save. GPS records and future days cannot be changed here.') }}</p>
            @else
                <p class="small">{{ __('You can read this month. Saving it needs the Attendance edit permission.') }}</p>
            @endif
        </form>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    var form = document.querySelector('[data-monthly-attendance]');
    if (!form) return;
    var hoursMode = form.dataset.mode === 'hours';
    var rows = Array.prototype.slice.call(form.querySelectorAll('tr[data-day]'));
    var field = function (row, name) { return row.querySelector('[data-field="' + name + '"]'); };
    var toMinutes = function (t) { if (!t) return null; var p = t.split(':'); return parseInt(p[0], 10) * 60 + parseInt(p[1], 10); };
    var fmt = function (m) { return Math.floor(m / 60) + ':' + ('0' + (m % 60)).slice(-2); };
    var dec = function (n) { return (Math.round(n * 100) / 100).toString(); };
    var worked = function (row) {
        if (hoursMode) {
            var v = parseFloat(field(row, 'regular').value);
            return isNaN(v) ? 0 : Math.round(v * 60);
        }
        var a = toMinutes(field(row, 'check_in').value), b = toMinutes(field(row, 'check_out').value);
        if (a === null || b === null) return 0;
        var m = b - a; if (m < 0) m += 1440; return m;
    };
    var recalc = function () {
        var total = 0, ot = 0, days = 0;
        rows.forEach(function (row) {
            var m = worked(row), status = field(row, 'status').value;
            var o = parseFloat(field(row, 'overtime').value); if (isNaN(o)) o = 0;
            var has = status !== '' || m > 0 || o > 0;
            row.querySelector('[data-worked]').textContent = has ? fmt(m + Math.round(o * 60)) : '-';
            if (has) days++;
            total += m; ot += o;
        });
        var r = form.querySelector('[data-total="regular"]'); if (r) r.textContent = dec(total / 60);
        var d = form.querySelector('[data-total="days"]'); if (d) d.textContent = days + ' ' + d.textContent.replace(/^\d+\s*/, '');
        var t = form.querySelector('[data-total="overtime"]'); if (t) t.textContent = dec(ot);
        var h = form.querySelector('[data-total="hours"]'); if (h) h.textContent = fmt(total + Math.round(ot * 60));
    };
    var autoStatus = function (row) {
        var s = field(row, 'status');
        if (s.value === '' && worked(row) > 0) s.value = 'present';
    };
    form.addEventListener('input', function (e) {
        var row = e.target.closest('tr[data-day]');
        if (row && e.target.dataset.field !== 'status') autoStatus(row);
        recalc();
    });
    form.addEventListener('change', recalc);
    var fill = form.querySelector('[data-fill]');
    if (fill) fill.addEventListener('click', function () {
        rows.forEach(function (row) {
            if (row.dataset.locked === '1' || row.dataset.off === '1') return;
            if (field(row, 'status').value !== '' || worked(row) > 0) return;
            if (hoursMode) { field(row, 'regular').value = form.dataset.fillHours; }
            else { field(row, 'check_in').value = form.dataset.dayStart; field(row, 'check_out').value = form.dataset.dayEnd; }
            field(row, 'status').value = 'present';
        });
        recalc();
    });
    var clear = form.querySelector('[data-clear]');
    if (clear) clear.addEventListener('click', function () {
        rows.forEach(function (row) {
            if (row.dataset.locked === '1') return;
            field(row, 'status').value = '';
            field(row, 'overtime').value = '';
            if (hoursMode) field(row, 'regular').value = '';
            else { field(row, 'check_in').value = ''; field(row, 'check_out').value = ''; }
        });
        recalc();
    });
})();
</script>
@endpush
