@extends('layouts.admin')

@section('title', __('Attendance Pay Rules'))
@section('breadcrumb', __('HR & Payroll / Payroll / Attendance Pay Rules'))

@section('content')
    @php
        $v = $rules->values;
        $money = fn ($n) => number_format((float) $n, 2);
        $isDefault = fn (string $key) => $v[$key] == $defaults[$key];
    @endphp
    <x-admin.page-header :title="__('Attendance Pay Rules')" :description="__('How absence, late arrival and overtime recorded in attendance change the monthly pay. One rule set for the company; changes apply to payroll runs processed from now on.')">
        <a class="btn outline" href="{{ route('admin.hr.payroll.index') }}">{{ __('Back to Payroll') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="alert error">{{ $errors->first() }}</div>
    @endif

    <p class="help-box">
        <strong>{{ __('Rules in force now:') }}</strong>
        @foreach ($rules->summaryParts() as [$template, $params]){{ __($template, $params) }}@if(! $loop->last) · @endif @endforeach
        @if ($setting)
            <br><span class="small">{{ __('Last changed') }} {{ $setting->updated_at?->format('Y-m-d H:i') }}{{ $setting->updater ? ' · '.$setting->updater->name : '' }}</span>
        @else
            <br><span class="small">{{ __('Shipped defaults are in use; nobody has changed them yet.') }}</span>
        @endif
    </p>

    <form method="POST" action="{{ route('admin.hr.payroll-rules.update') }}" id="pay-rules-form">
        @csrf
        @method('PUT')

        <x-admin.form-section :title="__('Apply the rules')" columns="3">
            <div>
                <label for="enabled">{{ __('Attendance affects pay') }}</label>
                <select id="enabled" name="enabled" class="select" @disabled(! $canEdit)>
                    <option value="1" @selected(old('enabled', $v['enabled'] ? '1' : '0') === '1')>{{ __('Yes (default)') }}</option>
                    <option value="0" @selected(old('enabled', $v['enabled'] ? '1' : '0') === '0')>{{ __('No - pay basic + allowances + approved overtime only') }}</option>
                </select>
                <span class="small">{{ __('Switch off to return to fixed monthly pay. Nothing already processed changes.') }}</span>
            </div>
            <div>
                <label for="month_basis">{{ __('Daily rate divisor') }}</label>
                <select id="month_basis" name="month_basis" class="select" @disabled(! $canEdit)>
                    <option value="fixed30" @selected(old('month_basis', $v['month_basis']) === 'fixed30')>{{ __('Monthly wage ÷ 30 (default)') }}</option>
                    <option value="calendar" @selected(old('month_basis', $v['month_basis']) === 'calendar')>{{ __('Monthly wage ÷ days in the month (28-31)') }}</option>
                    <option value="working" @selected(old('month_basis', $v['month_basis']) === 'working')>{{ __('Monthly wage ÷ working days (e.g. 26 = Fridays off)') }}</option>
                </select>
                <span class="small">{{ __('Saudi practice: every month counts as 30 days.') }}</span>
            </div>
            <div>
                <label for="working_days_per_month">{{ __('Working days per month') }}</label>
                <input id="working_days_per_month" name="working_days_per_month" type="number" min="1" max="31" class="input" value="{{ old('working_days_per_month', $v['working_days_per_month']) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Used only with the working-days divisor: 26 days × 8 hours = 208 hours, × 10 hours = 260 hours a month.') }}</span>
            </div>
            <div>
                <label for="hours_per_day">{{ __('Working hours per day') }}</label>
                <input id="hours_per_day" name="hours_per_day" type="number" min="1" max="24" class="input" value="{{ old('hours_per_day', $v['hours_per_day']) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Hourly rate = daily rate ÷ this number. Default 8.') }}</span>
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('Absence deductions')" columns="3">
            <div>
                <label for="absence_base">{{ __('Deduct from') }}</label>
                <select id="absence_base" name="absence_base" class="select" @disabled(! $canEdit)>
                    <option value="gross" @selected(old('absence_base', $v['absence_base']) === 'gross')>{{ __('Basic + allowances (default)') }}</option>
                    <option value="basic" @selected(old('absence_base', $v['absence_base']) === 'basic')>{{ __('Basic salary only') }}</option>
                </select>
                <span class="small">{{ __('The wage the daily and hourly rates are taken from.') }}</span>
            </div>
            <div>
                <label for="deduct_absent">{{ __('Absent day') }}</label>
                <select id="deduct_absent" name="deduct_absent" class="select" @disabled(! $canEdit)>
                    <option value="1" @selected(old('deduct_absent', $v['deduct_absent'] ? '1' : '0') === '1')>{{ __('Deduct one daily rate (default)') }}</option>
                    <option value="0" @selected(old('deduct_absent', $v['deduct_absent'] ? '1' : '0') === '0')>{{ __('No deduction') }}</option>
                </select>
                <span class="small">{{ __('Attendance status "absent".') }}</span>
            </div>
            <div>
                <label for="deduct_half_day">{{ __('Half day') }}</label>
                <select id="deduct_half_day" name="deduct_half_day" class="select" @disabled(! $canEdit)>
                    <option value="1" @selected(old('deduct_half_day', $v['deduct_half_day'] ? '1' : '0') === '1')>{{ __('Deduct half a daily rate (default)') }}</option>
                    <option value="0" @selected(old('deduct_half_day', $v['deduct_half_day'] ? '1' : '0') === '0')>{{ __('No deduction') }}</option>
                </select>
                <span class="small">{{ __('Attendance status "half day".') }}</span>
            </div>
            <div>
                <label for="deduct_unpaid_leave">{{ __('Unpaid leave') }}</label>
                <select id="deduct_unpaid_leave" name="deduct_unpaid_leave" class="select" @disabled(! $canEdit)>
                    <option value="1" @selected(old('deduct_unpaid_leave', $v['deduct_unpaid_leave'] ? '1' : '0') === '1')>{{ __('Deduct the approved unpaid leave days (default)') }}</option>
                    <option value="0" @selected(old('deduct_unpaid_leave', $v['deduct_unpaid_leave'] ? '1' : '0') === '0')>{{ __('No deduction') }}</option>
                </select>
                <span class="small">{{ __('Approved leave requests whose leave type is marked unpaid. Paid leave is never deducted.') }}</span>
            </div>
            <div>
                <label for="missing_days">{{ __('Day without any attendance record') }}</label>
                <select id="missing_days" name="missing_days" class="select" @disabled(! $canEdit)>
                    <option value="ignore" @selected(old('missing_days', $v['missing_days']) === 'ignore')>{{ __('Ignore (default)') }}</option>
                    <option value="absent" @selected(old('missing_days', $v['missing_days']) === 'absent')>{{ __('Count as absent') }}</option>
                </select>
                <span class="small">{{ __('Choose "Count as absent" only when every working day, including days off, is recorded for every employee.') }}</span>
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('Late arrival')" columns="3">
            <div>
                <label for="late_rule">{{ __('Late rule') }}</label>
                <select id="late_rule" name="late_rule" class="select" @disabled(! $canEdit)>
                    <option value="minutes" @selected(old('late_rule', $v['late_rule']) === 'minutes')>{{ __('Deduct the late minutes at the minute rate (default)') }}</option>
                    <option value="days" @selected(old('late_rule', $v['late_rule']) === 'days')>{{ __('Every N late days = one absent day') }}</option>
                    <option value="none" @selected(old('late_rule', $v['late_rule']) === 'none')>{{ __('No late deduction') }}</option>
                </select>
                <span class="small">{{ __('Late minutes come from the attendance record (after the shift grace period).') }}</span>
            </div>
            <div>
                <label for="late_days_per_absence">{{ __('Late days per absent day (N)') }}</label>
                <input id="late_days_per_absence" name="late_days_per_absence" type="number" min="1" max="31" class="input" value="{{ old('late_days_per_absence', $v['late_days_per_absence']) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Used only by the "every N late days" rule. Default 3.') }}</span>
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('Overtime')" columns="3">
            <div>
                <label for="overtime_rule">{{ __('Overtime source') }}</label>
                <select id="overtime_rule" name="overtime_rule" class="select" @disabled(! $canEdit)>
                    <option value="attendance" @selected(old('overtime_rule', $v['overtime_rule']) === 'attendance')>{{ __('Overtime minutes from attendance (default)') }}</option>
                    <option value="records" @selected(old('overtime_rule', $v['overtime_rule']) === 'records')>{{ __('Approved overtime records only') }}</option>
                </select>
                <span class="small">{{ __('With the attendance source, approved overtime records are still paid unless they are linked to an attendance day already counted.') }}</span>
            </div>
            <div>
                <label for="overtime_base">{{ __('Overtime hourly rate from') }}</label>
                <select id="overtime_base" name="overtime_base" class="select" @disabled(! $canEdit)>
                    <option value="basic" @selected(old('overtime_base', $v['overtime_base']) === 'basic')>{{ __('Basic salary (default)') }}</option>
                    <option value="gross" @selected(old('overtime_base', $v['overtime_base']) === 'gross')>{{ __('Basic + allowances') }}</option>
                </select>
                <span class="small">{{ __('Saudi Labour Law article 107 calculates overtime on the basic wage.') }}</span>
            </div>
            <div>
                <label for="overtime_multiplier">{{ __('Overtime multiplier') }}</label>
                <input id="overtime_multiplier" name="overtime_multiplier" type="number" step="0.05" min="1" max="3" class="input" value="{{ old('overtime_multiplier', $v['overtime_multiplier']) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Default 1.5 (hourly rate + 50%).') }}</span>
            </div>
        </x-admin.form-section>

        @if ($canEdit)
            <div class="form-actions" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                <button type="submit" class="btn primary">{{ __('Save Pay Rules') }}</button>
                <a class="btn outline" href="{{ route('admin.hr.payroll-rules') }}">{{ __('Cancel') }}</a>
            </div>
        @else
            <p class="small">{{ __('You can read these rules. Changing them needs the Payroll edit permission.') }}</p>
        @endif
    </form>

    @if ($canEdit && ! $rules->isDefault())
        <form method="POST" action="{{ route('admin.hr.payroll-rules.reset') }}" style="margin-top:12px">
            @csrf
            <button type="submit" class="btn outline">{{ __('Restore Default Rules') }}</button>
            <span class="small">{{ __('Puts every rule back to the shipped default shown in brackets.') }}</span>
        </form>
    @endif

    <x-admin.data-table :title="__('Worked example with the rules in force')" :subtitle="__('Basic 3,000 + allowances 1,500; 2 absent days, 45 late minutes, 3 overtime hours in the month')" id="example">
        <thead>
            <tr><th>{{ __('Step') }}</th><th>{{ __('Calculation') }}</th><th>{{ __('SAR') }}</th></tr>
        </thead>
        <tbody>
            @if ($v['enabled'])
                <tr><td>{{ __('Daily rate') }}</td><td>{{ $money($v['absence_base'] === 'gross' ? 4500 : 3000) }} ÷ {{ $example['days'] }}</td><td>{{ $money($example['daily']) }}</td></tr>
                <tr><td>{{ __('Hourly rate') }}</td><td>{{ $money($example['daily']) }} ÷ {{ $v['hours_per_day'] }}</td><td>{{ $money($example['hourly']) }}</td></tr>
                <tr><td>{{ __('Absence deduction') }}</td><td>{{ $v['deduct_absent'] ? '2 × '.$money($example['daily']) : __('No deduction') }}</td><td>− {{ $money($example['absence']) }}</td></tr>
                <tr><td>{{ __('Late deduction') }}</td><td>{{ $v['late_rule'] === 'minutes' ? '45 × '.$money($example['hourly']).' ÷ 60' : ($v['late_rule'] === 'days' ? __('Counted in days: every :n late days = 1 absent day', ['n' => $v['late_days_per_absence']]) : __('No deduction')) }}</td><td>− {{ $money($example['late']) }}</td></tr>
                <tr><td>{{ __('Overtime') }}</td><td>{{ $v['overtime_rule'] === 'attendance' ? '3 × '.$money($example['overtime_hourly']) : __('Approved overtime records only') }}</td><td>+ {{ $money($example['overtime']) }}</td></tr>
                <tr><th colspan="2">{{ __('Net before fixed deductions') }}</th><th>{{ $money(4500 - $example['absence'] - $example['late'] + $example['overtime']) }}</th></tr>
            @else
                <tr><td colspan="3" class="table-empty">{{ __('Attendance pay rules are switched off: pay = basic + allowances + approved overtime − fixed deductions.') }}</td></tr>
            @endif
        </tbody>
    </x-admin.data-table>
@endsection
