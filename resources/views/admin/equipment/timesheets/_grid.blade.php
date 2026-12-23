{{-- Month grid, days across: weekday letter row, day-number row, Regular Hours and Over Time rows. $editable adds inputs. --}}
@php
    /** @var \App\Models\EquipmentRentalTimesheet $timesheet */
    $num = fn ($n) => (float) $n == 0 ? '' : rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $days = $timesheet->days;
    // One letter per weekday as on the paper sheet (S M T W T F S); Arabic uses the first letter of the day name.
    $letters = app()->getLocale() === 'ar'
        ? ['Sun' => 'ح', 'Mon' => 'ن', 'Tue' => 'ث', 'Wed' => 'ر', 'Thu' => 'خ', 'Fri' => 'ج', 'Sat' => 'س']
        : ['Sun' => 'S', 'Mon' => 'M', 'Tue' => 'T', 'Wed' => 'W', 'Thu' => 'T', 'Fri' => 'F', 'Sat' => 'S'];
@endphp
<div class="table-wrap" style="overflow-x:auto">
    <table class="table timesheet-grid" data-timesheet-grid style="min-width:900px;border-collapse:collapse">
        <thead>
            <tr>
                <th style="text-align:left;min-width:120px">{{ __('Sr#') }}</th>
                <th style="text-align:left;min-width:120px"></th>
                @foreach ($days as $day)<th class="{{ $day->is_off ? 'off-day' : '' }}" style="text-align:center;padding:2px 4px;font-weight:600{{ $day->is_off ? ';background:#fff3a8' : '' }}" title="{{ __($day->work_date->format('l')) }}">{{ $letters[$day->work_date->format('D')] ?? '' }}</th>@endforeach
            </tr>
            <tr>
                <th></th>
                <th style="text-align:left">{{ __('Day') }}</th>
                @foreach ($days as $day)<th style="text-align:center;padding:2px 4px{{ $day->is_off ? ';background:#fff3a8' : '' }}">{{ $day->work_date->day }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td><strong>{{ __('Regular Hours') }}</strong></td>
                @foreach ($days as $day)
                    <td style="text-align:center;padding:2px{{ $day->is_off ? ';background:#fffbe0' : '' }}">
                        @if ($editable)
                            <input name="hours[{{ $day->work_date->toDateString() }}][regular]" type="number" min="0" max="24" step="0.5" inputmode="decimal" class="input" style="width:3.4em;padding:3px 2px;text-align:center" value="{{ old('hours.'.$day->work_date->toDateString().'.regular', $num($day->regular_hours)) }}" data-hours="regular" aria-label="{{ __('Regular hours on :date', ['date' => $day->work_date->toDateString()]) }}"/>
                        @else
                            {{ $num($day->regular_hours) }}
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                <td>2</td>
                <td><strong>{{ __('Over Time') }}</strong></td>
                @foreach ($days as $day)
                    <td style="text-align:center;padding:2px{{ $day->is_off ? ';background:#fffbe0' : '' }}">
                        @if ($editable)
                            <input name="hours[{{ $day->work_date->toDateString() }}][overtime]" type="number" min="0" max="24" step="0.5" inputmode="decimal" class="input" style="width:3.4em;padding:3px 2px;text-align:center" value="{{ old('hours.'.$day->work_date->toDateString().'.overtime', $num($day->overtime_hours)) }}" data-hours="overtime" aria-label="{{ __('Overtime hours on :date', ['date' => $day->work_date->toDateString()]) }}"/>
                        @else
                            {{ $num($day->overtime_hours) }}
                        @endif
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>
<p class="small">{{ __('Highlighted columns are the weekly off days from Timesheet Rules; hours may still be entered on them.') }}</p>
