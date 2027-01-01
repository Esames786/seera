<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="robots" content="noindex"/>
    <title>{{ $employee->employee_code }} · {{ $from->isoFormat('MMMM YYYY') }}</title>
    @include('admin.accounting.partials._print-styles')
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        /* Keep the coloured headers and the yellow off-day columns when printing (browsers drop backgrounds by default). */
        *, th, td { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        .sheet { max-width: 277mm; }
        .ts-title { text-align: center; font-size: 18px; font-weight: 700; text-decoration: underline; margin: 10px 0 8px; }
        .ts-head { background: #4fc3c3; color: #fff; text-align: center; font-weight: 700; padding: 6px; }
        .info { width: 100%; margin: 0; }
        .info th { width: 14%; background: #c8ecec; text-align: left; }
        .info td { width: 36%; }
        .month { background: #ff8c1a; color: #fff; font-weight: 700; display: inline-block; padding: 4px 16px; margin: 8px 0 4px; }
        table.grid th, table.grid td { padding: 3px 2px; text-align: center; font-size: 12px; min-width: 22px; }
        table.grid th.lbl, table.grid td.lbl { text-align: left; min-width: 100px; }
        table.grid .off { background: #ffff66; }
        table.grid .abs { color: #b00020; font-weight: 700; }
        .totals-box { width: 240px; margin-top: 12px; }
        .totals-box th { background: #c8ecec; text-align: left; width: 55%; }
        .totals-box td { text-align: right; }
        .sign { width: 100%; margin-top: 12px; }
        .sign td { border: 0; padding: 8px 6px; }
        .sign .line { border-bottom: 1px solid #333; display: inline-block; min-width: 180px; }
        .notes-box { border: 1px solid #333; min-height: 90px; padding: 6px; }
        .bottom { display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap; }
        .bottom > * { flex: 1 1 220px; }
    </style>
</head>
<body>
    @php
        $num = fn ($n) => (float) $n == 0 ? '' : rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $hrs = fn (int $minutes) => rtrim(rtrim(number_format($minutes / 60, 2, '.', ''), '0'), '.');
        $letter = fn (?string $status) => match ($status) { 'present' => 'P', 'late' => 'L', 'absent' => 'A', 'leave' => 'LV', 'half day' => 'H', default => '' };
    @endphp
    <div class="sheet">
        <div class="noprint">
            <button onclick="window.print()">Print / Save as PDF · طباعة</button>
            <a href="{{ $returnTo }}">Back · عودة</a>
        </div>

        <div class="ts-head">{{ $employee->designation?->name ?? $employee->department?->name ?? 'Employee' }}</div>
        <div class="row" style="align-items:center;margin-top:8px">
            <div>
                @if ($logo)<img class="logo" src="{{ $logo }}" alt="{{ $company?->name }}"/><br/>@endif
                <strong>{{ $company?->name }}</strong>@if ($company?->name_ar) <span class="ar" style="display:inline">{{ $company->name_ar }}</span>@endif<br/>
                <span class="small">@if ($company?->cr_number)C.R: {{ $company->cr_number }} @endif @if ($company?->vat_number)· VAT: {{ $company->vat_number }}@endif</span>
            </div>
            <div style="text-align:right">
                <div class="small">Employee No. / رقم الموظف: <strong>{{ $employee->employee_code }}</strong></div>
                <div class="small">Recorded days: {{ $summary['recorded_days'] }} / {{ $rows->count() }}</div>
            </div>
        </div>

        <div class="ts-title">ATTENDANCE TIME SHEET · كشف الحضور الشهري</div>

        <table class="info">
            <tr><th>Employee Name:</th><td>{{ $employee->name }}</td><th>Department:</th><td>{{ $employee->department?->name ?? '-' }}</td></tr>
            <tr><th>Designation:</th><td>{{ $employee->designation?->name ?? '-' }}</td><th>Project:</th><td>{{ $employee->project?->name ?? '-' }}</td></tr>
        </table>

        <div class="month">MONTH: {{ $from->format('d M') }} - {{ $to->format('d M - Y') }}</div>

        <div class="table-wrap">
            <table class="grid">
                <thead>
                    <tr><th class="lbl"></th><th class="lbl"></th>@foreach ($rows as $row)<th class="{{ $row['is_off'] ? 'off' : '' }}">{{ substr($row['date']->format('D'), 0, 1) }}</th>@endforeach</tr>
                    <tr><th class="lbl">Sr#</th><th class="lbl"></th>@foreach ($rows as $row)<th class="{{ $row['is_off'] ? 'off' : '' }}">{{ $row['date']->day }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    <tr><td class="lbl">1</td><td class="lbl">Regular Hours</td>@foreach ($rows as $row)<td class="{{ $row['is_off'] ? 'off' : '' }}">{{ $row['record'] ? $num($row['worked_minutes'] / 60) : '' }}</td>@endforeach</tr>
                    <tr><td class="lbl">2</td><td class="lbl">Over Time</td>@foreach ($rows as $row)<td class="{{ $row['is_off'] ? 'off' : '' }}">{{ $row['record'] ? $num(((int) $row['record']->overtime_minutes) / 60) : '' }}</td>@endforeach</tr>
                    <tr><td class="lbl">3</td><td class="lbl">Status</td>@foreach ($rows as $row)<td class="{{ $row['is_off'] ? 'off' : '' }} {{ $row['status'] === 'absent' ? 'abs' : '' }}">{{ $letter($row['status']) }}</td>@endforeach</tr>
                </tbody>
            </table>
        </div>

        <div class="bottom">
            <table class="totals-box">
                <tr><th>No of Hour</th><td>{{ $hrs($summary['worked_minutes']) ?: '0' }}</td></tr>
                <tr><th>Over Time</th><td>{{ $hrs($summary['overtime_minutes']) ?: '0' }}</td></tr>
                <tr><th style="background:#4fc3c3">Total Hours</th><td style="background:#4fc3c3">{{ number_format(($summary['worked_minutes'] + $summary['overtime_minutes']) / 60, 2) }}</td></tr>
                <tr><th>Days Present</th><td>{{ $summary['present'] + $summary['late'] + $summary['half_day'] }}</td></tr>
                <tr><th>Days Absent</th><td>{{ $summary['absent'] }}</td></tr>
                <tr><th>Leave Days</th><td>{{ $summary['leave'] }}</td></tr>
            </table>
            <div>
                <div style="text-align:center;font-weight:600;margin-top:12px">Notes:</div>
                <div class="notes-box"><span class="small">P = present · L = late · A = absent · LV = leave · H = half day</span></div>
            </div>
            <table class="sign">
                <tr><td>Prepared By :</td><td><strong>{{ $preparedBy }}</strong></td></tr>
                <tr><td>Approved By :</td><td><span class="line"></span></td></tr>
                <tr><td>Signature :</td><td><span class="line"></span></td></tr>
                <tr><td>Date :</td><td><span class="line"></span></td></tr>
            </table>
        </div>
        <p class="small">Attendance recorded in SEERA ERP · {{ $employee->employee_code }} · {{ $from->isoFormat('MMMM YYYY') }} · printed {{ now()->format('Y-m-d H:i') }}</p>
    </div>
</body>
</html>
