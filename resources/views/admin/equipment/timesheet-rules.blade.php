@extends('layouts.admin')

@section('title', __('Rental Timesheet Rules'))
@section('breadcrumb', __('Operations / Equipment & Vehicles / Timesheet Rules'))

@section('content')
    @php
        $v = $rules->values;
        $money = fn ($n) => number_format((float) $n, 2);
        $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    @endphp
    <x-admin.page-header :title="__('Rental Timesheet Rules')" :description="__('The company defaults every rental contract starts from and the rules every monthly timesheet follows: standard hours of a month, the weekly off day, VAT, overtime billing and whether the operator\'s attendance is filled in from the hours. Changing them does not change contracts already saved.')">
        <a class="btn outline" href="{{ route('admin.equipment.timesheets.index') }}">{{ __('Back to Rental Timesheets') }}</a>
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

    <form method="POST" action="{{ route('admin.equipment.timesheet-rules.update') }}" id="timesheet-rules-form">
        @csrf
        @method('PUT')

        <x-admin.form-section :title="__('Standard month')" columns="3">
            <div>
                <label for="working_days">{{ __('Working days per month') }}</label>
                <input id="working_days" name="working_days" type="number" min="1" max="31" class="input" value="{{ old('working_days', $v['working_days']) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Default 26: a 30-day month minus the Fridays.') }}</span>
            </div>
            <div>
                <label for="hours_per_day">{{ __('Hours per day') }}</label>
                <input id="hours_per_day" name="hours_per_day" type="number" min="1" max="24" step="0.5" class="input" value="{{ old('hours_per_day', $num($v['hours_per_day'])) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Default 10: 26 × 10 = 260 hours. With 8 hours the month is 208 hours.') }}</span>
            </div>
            <div>
                <label for="weekly_off">{{ __('Weekly off day') }}</label>
                <select id="weekly_off" name="weekly_off" class="select" @disabled(! $canEdit)>
                    @foreach (['friday' => __('Friday (default)'), 'saturday' => __('Saturday'), 'friday_saturday' => __('Friday and Saturday'), 'sunday' => __('Sunday'), 'none' => __('No weekly off day')] as $key => $label)
                        <option value="{{ $key }}" @selected(old('weekly_off', $v['weekly_off']) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="small">{{ __('Shown highlighted on the timesheet; hours may still be entered on an off day.') }}</span>
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('Billing')" columns="3">
            <div>
                <label for="vat_rate">{{ __('VAT %') }}</label>
                <input id="vat_rate" name="vat_rate" type="number" min="0" max="100" step="0.01" class="input" value="{{ old('vat_rate', $num($v['vat_rate'])) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Default 15. The customer invoice follows the sales VAT policy; a different rate there needs a Super Admin reason.') }}</span>
            </div>
            <div>
                <label for="overtime_multiplier">{{ __('Overtime rate factor') }}</label>
                <input id="overtime_multiplier" name="overtime_multiplier" type="number" min="1" max="3" step="0.05" class="input" value="{{ old('overtime_multiplier', $num($v['overtime_multiplier'])) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Overtime hours are billed at hourly rate × this factor. Default 1 = the same rate.') }}</span>
            </div>
            <div>
                <label for="subject">{{ __('Default subject') }}</label>
                <input id="subject" name="subject" class="input" maxlength="150" value="{{ old('subject', $v['subject']) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Printed under "Subject" on new contracts, e.g. Supply of Rental Machines.') }}</span>
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('Operator attendance')" columns="3">
            <div>
                <label for="sync_attendance">{{ __('Fill in attendance from the timesheet') }}</label>
                <select id="sync_attendance" name="sync_attendance" class="select" @disabled(! $canEdit)>
                    <option value="1" @selected(old('sync_attendance', $v['sync_attendance'] ? '1' : '0') === '1')>{{ __('Yes (default)') }}</option>
                    <option value="0" @selected(old('sync_attendance', $v['sync_attendance'] ? '1' : '0') === '0')>{{ __('No - attendance is entered separately') }}</option>
                </select>
                <span class="small">{{ __('Saving the hours writes one present record per day for the operator (check-in 07:00, hours worked, overtime minutes). Records typed by HR or captured by GPS are never replaced.') }}</span>
            </div>
        </x-admin.form-section>

        @if ($canEdit)
            <div class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="submit" class="btn primary">{{ __('Save Timesheet Rules') }}</button>
                <a class="btn outline" href="{{ route('admin.equipment.timesheet-rules') }}">{{ __('Cancel') }}</a>
            </div>
        @else
            <p class="small">{{ __('You can read these rules. Changing them needs the Equipment edit permission.') }}</p>
        @endif
    </form>

    @if ($canEdit && ! $rules->isDefault())
        <form method="POST" action="{{ route('admin.equipment.timesheet-rules.reset') }}" style="margin-top:12px">
            @csrf
            <button type="submit" class="btn outline">{{ __('Restore Default Rules') }}</button>
            <span class="small">{{ __('Puts every rule back to the shipped default shown in brackets.') }}</span>
        </form>
    @endif

    <x-admin.data-table :title="__('Worked example with the rules in force')" :subtitle="__('PO value 18,000 for the month; 256.5 regular hours and 4 overtime hours worked')" id="example">
        <thead>
            <tr><th>{{ __('Step') }}</th><th>{{ __('Calculation') }}</th><th>{{ __('SAR') }}</th></tr>
        </thead>
        <tbody>
            <tr><td>{{ __('Standard hours') }}</td><td>{{ $v['working_days'] }} × {{ $num($v['hours_per_day']) }}</td><td>{{ $num($example['monthly_hours']) }} {{ __('hours') }}</td></tr>
            <tr><td>{{ __('Per hour rate') }}</td><td>{{ $money($example['po_value']) }} ÷ {{ $num($example['monthly_hours']) }}</td><td>{{ $money($example['hourly_rate']) }}</td></tr>
            <tr><td>{{ __('Regular hours') }}</td><td>{{ $num($example['regular_hours']) }} × {{ $money($example['hourly_rate']) }}</td><td>{{ $money($example['regular_hours'] * $example['hourly_rate']) }}</td></tr>
            <tr><td>{{ __('Overtime') }}</td><td>{{ $num($example['overtime_hours']) }} × {{ $money($example['overtime_rate']) }}</td><td>{{ $money($example['overtime_hours'] * $example['overtime_rate']) }}</td></tr>
            <tr><td>{{ __('Amount') }}</td><td>{{ __('Regular + overtime') }}</td><td>{{ $money($example['amount']) }}</td></tr>
            <tr><td>{{ __('VAT') }} {{ $num($v['vat_rate']) }} %</td><td>{{ $money($example['amount']) }} × {{ $num($v['vat_rate']) }} %</td><td>{{ $money($example['vat']) }}</td></tr>
            <tr><th colspan="2">{{ __('Total') }}</th><th>{{ $money($example['total']) }}</th></tr>
        </tbody>
    </x-admin.data-table>
@endsection
