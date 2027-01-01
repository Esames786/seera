<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="robots" content="noindex"/>
    <title>{{ $timesheet->timesheet_number }}</title>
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
        /** @var \App\Models\EquipmentRentalTimesheet $timesheet */
        $money = fn ($n) => number_format((float) $n, 2);
        $num = fn ($n) => (float) $n == 0 ? '' : rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $contract = $timesheet->contract;
        $days = $timesheet->days;
    @endphp
    <div class="sheet">
        <div class="noprint">
            <button onclick="window.print()">Print / Save as PDF · طباعة</button>
            <a href="{{ $returnTo }}">Back · عودة</a>
        </div>

        <div class="ts-head">{{ $timesheet->asset?->name }}{{ $timesheet->asset?->category ? ' · '.$timesheet->asset->category : '' }}</div>
        <div class="row" style="align-items:center;margin-top:8px">
            <div>
                @if ($logo)<img class="logo" src="{{ $logo }}" alt="{{ $company?->name }}"/><br/>@endif
                <strong>{{ $company?->name }}</strong>@if ($company?->name_ar) <span class="ar" style="display:inline">{{ $company->name_ar }}</span>@endif<br/>
                <span class="small">@if ($company?->cr_number)C.R: {{ $company->cr_number }} @endif @if ($company?->vat_number)· VAT: {{ $company->vat_number }}@endif</span>
            </div>
            <div style="text-align:right">
                <div class="small">Timesheet No. / رقم كشف الساعات: <strong>{{ $timesheet->timesheet_number }}</strong></div>
                <div class="small">Status: <span class="status">{{ $timesheet->statusLabel() }}</span></div>
                @if ($timesheet->invoice)<div class="small">Invoice: {{ $timesheet->invoice->invoice_number }}</div>@endif
            </div>
        </div>

        <div class="ts-title">TIME SHEET · كشف ساعات العمل</div>

        <table class="info">
            <tr><th>Operator Name:</th><td>{{ $timesheet->operator?->name ?? '-' }}</td><th>Plate No.</th><td>{{ $timesheet->asset?->registration_number ?? $timesheet->asset?->asset_code }}</td></tr>
            <tr><th>Owner:</th><td>{{ $timesheet->asset?->owner_name ?? $company?->name }}</td><th>Subject:</th><td>{{ $contract?->subject ?? '-' }}{{ $contract?->po_number ? ' · PO '.$contract->po_number : '' }}</td></tr>
            <tr><th>Project:</th><td>{{ $timesheet->project?->name ?? '-' }}</td><th>Client</th><td>{{ $timesheet->customer?->name }}</td></tr>
        </table>

        <div class="month">MONTH: {{ $timesheet->period_start->format('d M') }} - {{ $timesheet->period_end->format('d M - Y') }}</div>

        <div class="table-wrap">
            <table class="grid">
                <thead>
                    <tr><th class="lbl"></th><th class="lbl"></th>@foreach ($days as $day)<th class="{{ $day->is_off ? 'off' : '' }}">{{ substr($day->work_date->format('D'), 0, 1) }}</th>@endforeach</tr>
                    <tr><th class="lbl">Sr#</th><th class="lbl"></th>@foreach ($days as $day)<th class="{{ $day->is_off ? 'off' : '' }}">{{ $day->work_date->day }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    <tr><td class="lbl">1</td><td class="lbl">Regular Hours</td>@foreach ($days as $day)<td class="{{ $day->is_off ? 'off' : '' }}">{{ $num($day->regular_hours) }}</td>@endforeach</tr>
                    <tr><td class="lbl">2</td><td class="lbl">Over Time</td>@foreach ($days as $day)<td class="{{ $day->is_off ? 'off' : '' }}">{{ $num($day->overtime_hours) }}</td>@endforeach</tr>
                </tbody>
            </table>
        </div>

        <div class="bottom">
            <table class="totals-box">
                <tr><th>PO Value</th><td>{{ $money($contract?->po_value) }}</td></tr>
                <tr><th>No of Hour</th><td>{{ $num($timesheet->regular_hours) ?: '0' }}</td></tr>
                <tr><th>Over Time</th><td>{{ $num($timesheet->overtime_hours) ?: '0' }}</td></tr>
                <tr><th style="background:#4fc3c3">Total Hours</th><td style="background:#4fc3c3">{{ number_format((float) $timesheet->total_hours, 2) }}</td></tr>
                <tr><th>Per Hour Rate</th><td>{{ $money($timesheet->hourly_rate) }}</td></tr>
                <tr><th style="background:#4fc3c3">Amount</th><td style="background:#4fc3c3">SAR {{ $money($timesheet->taxable_amount) }}</td></tr>
                <tr><th>VAT {{ rtrim(rtrim(number_format((float) $timesheet->vat_rate, 2, '.', ''), '0'), '.') }}%</th><td>{{ $money($timesheet->vat_amount) }}</td></tr>
                <tr><th style="background:#4fc3c3">Total</th><td style="background:#4fc3c3"><strong>SAR {{ $money($timesheet->total_amount) }}</strong></td></tr>
            </table>
            <div>
                <div style="text-align:center;font-weight:600;margin-top:12px">Notes:</div>
                <div class="notes-box">{{ $timesheet->notes }}</div>
            </div>
            <table class="sign">
                <tr><td>Prepared By :</td><td><strong>{{ $timesheet->preparer?->name ?? '' }}</strong></td></tr>
                <tr><td>Approved By :</td><td><strong>{{ $timesheet->approver?->name ?? '' }}</strong></td></tr>
                <tr><td>Signature :</td><td><span class="line"></span></td></tr>
                <tr><td>Date :</td><td><span class="line">{{ $timesheet->approved_at?->format('d-m-Y') ?? '' }}</span></td></tr>
            </table>
        </div>
        <p class="small">Hours entered in SEERA ERP · {{ $timesheet->asset?->asset_code }} · {{ $timesheet->monthLabel() }} · printed {{ now()->format('Y-m-d H:i') }}</p>
    </div>
</body>
</html>
