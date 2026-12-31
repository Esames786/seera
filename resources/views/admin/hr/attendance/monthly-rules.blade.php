@extends('layouts.admin')

@section('title', __('Monthly Entry Rules'))
@section('breadcrumb', __('HR & Payroll / Attendance / Monthly Entry Rules'))

@section('content')
    @php
        $v = $rules->values;
        $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    @endphp
    <x-admin.page-header :title="__('Monthly Entry Rules')" :description="__('What the monthly attendance screen starts from: whether days are typed as hours or as check-in / check-out, the time the day starts, the hours put on every working day by the Fill button, and the weekly off day. Records already saved are not changed.')">
        <a class="btn outline" href="{{ route('admin.hr.attendance.monthly') }}">{{ __('Back to Monthly Attendance') }}</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="alert success">{{ session('status') }}</div>
    @endif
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

    <form method="POST" action="{{ route('admin.hr.attendance.monthly.rules.update') }}" id="monthly-rules-form">
        @csrf
        @method('PUT')

        <x-admin.form-section :title="__('How days are entered')" columns="3">
            <div>
                <label for="entry_mode">{{ __('Default entry') }}</label>
                <select id="entry_mode" name="entry_mode" class="select" @disabled(! $canEdit)>
                    <option value="hours" @selected(old('entry_mode', $v['entry_mode']) === 'hours')>{{ __('Hours per day (default)') }}</option>
                    <option value="times" @selected(old('entry_mode', $v['entry_mode']) === 'times')>{{ __('Check-in and check-out') }}</option>
                </select>
                <span class="small">{{ __('Hours: Regular Hours / Over Time per day, like the paper timesheet. Times: a check-in and a check-out per day.') }}</span>
            </div>
            <div>
                <label for="allow_mode_switch">{{ __('Users may switch') }}</label>
                <select id="allow_mode_switch" name="allow_mode_switch" class="select" @disabled(! $canEdit)>
                    <option value="1" @selected(old('allow_mode_switch', $v['allow_mode_switch'] ? '1' : '0') === '1')>{{ __('Yes (default)') }}</option>
                    <option value="0" @selected(old('allow_mode_switch', $v['allow_mode_switch'] ? '1' : '0') === '0')>{{ __('No - everyone uses the default') }}</option>
                </select>
                <span class="small">{{ __('Shows the "Enter as" choice on the monthly screen.') }}</span>
            </div>
            <div>
                <label for="weekly_off">{{ __('Weekly off day') }}</label>
                <select id="weekly_off" name="weekly_off" class="select" @disabled(! $canEdit)>
                    @foreach (['friday' => __('Friday (default)'), 'saturday' => __('Saturday'), 'friday_saturday' => __('Friday and Saturday'), 'sunday' => __('Sunday'), 'none' => __('No weekly off day')] as $key => $label)
                        <option value="{{ $key }}" @selected(old('weekly_off', $v['weekly_off']) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="small">{{ __('Highlighted on the sheet and skipped by Fill; hours may still be typed on it.') }}</span>
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('Working day')" columns="3">
            <div>
                <label for="day_start">{{ __('Day starts at') }}</label>
                <input id="day_start" name="day_start" type="time" class="input" value="{{ old('day_start', $v['day_start']) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Default 07:00. Check-in written when hours are typed; the check-out is this plus the hours.') }}</span>
            </div>
            <div>
                <label for="hours_per_day">{{ __('Hours per working day') }}</label>
                <input id="hours_per_day" name="hours_per_day" type="number" min="0.5" max="24" step="0.5" class="input" value="{{ old('hours_per_day', $num($v['hours_per_day'])) }}" @disabled(! $canEdit)/>
                <span class="small">{{ __('Default 10. What the Fill button puts on every empty working day; 8 for an 8-hour site.') }}</span>
            </div>
        </x-admin.form-section>

        @if ($canEdit)
            <div class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="submit" class="btn primary">{{ __('Save Monthly Entry Rules') }}</button>
                <a class="btn outline" href="{{ route('admin.hr.attendance.monthly.rules') }}">{{ __('Cancel') }}</a>
            </div>
        @else
            <p class="small">{{ __('You can read these rules. Changing them needs the Attendance edit permission.') }}</p>
        @endif
    </form>

    @if ($canEdit && ! $rules->isDefault())
        <form method="POST" action="{{ route('admin.hr.attendance.monthly.rules.reset') }}" style="margin-top:12px">
            @csrf
            <button type="submit" class="btn outline">{{ __('Restore Default Rules') }}</button>
            <span class="small">{{ __('Puts every rule back to the shipped default shown in brackets.') }}</span>
        </form>
    @endif
@endsection
