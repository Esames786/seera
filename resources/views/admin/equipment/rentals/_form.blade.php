@php
    /** @var \App\Models\EquipmentRentalContract|null $contract */
    $v = $rules->values;
    $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $selectedAsset = old('equipment_asset_id', $contract?->equipment_asset_id);
    $ownerNow = old('owner_name', $contract?->asset?->owner_name);
@endphp
<form method="POST" action="{{ $contract ? route('admin.equipment.rentals.update', $contract) : route('admin.equipment.rentals.store') }}" id="rental-contract-form" data-rental-form>
    @csrf
    @if ($contract)@method('PUT')@endif

    <x-admin.form-section :title="__('Machine and customer')" columns="3">
        <div>
            <label for="equipment_asset_id">{{ __('Equipment / vehicle *') }}</label>
            <select id="equipment_asset_id" name="equipment_asset_id" class="select" required data-asset-select>
                <option value="">{{ __('Select...') }}</option>
                @foreach ($assets as $asset)
                    <option value="{{ $asset->id }}" data-owner="{{ $asset->owner_name }}" data-operator="{{ $asset->current_operator_id }}" data-project="{{ $asset->current_project_id }}" @selected((string) $selectedAsset === (string) $asset->id)>{{ $asset->asset_code }} - {{ $asset->name }}{{ $asset->registration_number ? ' ('.$asset->registration_number.')' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="owner_name">{{ __('Owner of the machine') }}</label>
            <input id="owner_name" name="owner_name" class="input" maxlength="120" value="{{ $ownerNow }}" placeholder="{{ __('Printed on the timesheet, e.g. Hashim') }}" data-owner-input/>
        </div>
        <div>
            <label for="operator_employee_id">{{ __('Operator') }}</label>
            <select id="operator_employee_id" name="operator_employee_id" class="select" data-operator-select>
                <option value="">{{ __('Select...') }}</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected((string) old('operator_employee_id', $contract?->operator_employee_id) === (string) $employee->id)>{{ $employee->employee_code }} - {{ $employee->first_name }} {{ $employee->last_name }}</option>
                @endforeach
            </select>
            <span class="small">{{ __('The operator\'s attendance is filled in from the timesheet hours.') }}</span>
        </div>
        <div>
            <label for="customer_id">{{ __('Client *') }}</label>
            <select id="customer_id" name="customer_id" class="select" required>
                <option value="">{{ __('Select...') }}</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) old('customer_id', $contract?->customer_id) === (string) $customer->id)>{{ $customer->code ? $customer->code.' - ' : '' }}{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="project_id">{{ __('Project') }}</label>
            <select id="project_id" name="project_id" class="select" data-project-select>
                <option value="">{{ __('Select...') }}</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected((string) old('project_id', $contract?->project_id) === (string) $project->id)>{{ $project->code }} - {{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="subject">{{ __('Subject') }}</label>
            <input id="subject" name="subject" class="input" maxlength="150" value="{{ old('subject', $contract?->subject ?? $v['subject']) }}"/>
        </div>
    </x-admin.form-section>

    <x-admin.form-section :title="__('PO and rate')" columns="4">
        <div>
            <label for="po_number">{{ __('PO number') }}</label>
            <input id="po_number" name="po_number" class="input" maxlength="80" value="{{ old('po_number', $contract?->po_number) }}"/>
        </div>
        <div>
            <label for="po_value">{{ __('PO value per month (SAR) *') }}</label>
            <input id="po_value" name="po_value" type="number" min="0" step="0.01" class="input" required value="{{ old('po_value', $contract?->po_value) }}" data-rate-input/>
        </div>
        <div>
            <label for="working_days">{{ __('Working days *') }}</label>
            <input id="working_days" name="working_days" type="number" min="1" max="31" class="input" required value="{{ old('working_days', $contract?->working_days ?? $v['working_days']) }}" data-rate-input/>
            <span class="small">{{ __('Default :n from Timesheet Rules.', ['n' => $v['working_days']]) }}</span>
        </div>
        <div>
            <label for="hours_per_day">{{ __('Hours per day *') }}</label>
            <input id="hours_per_day" name="hours_per_day" type="number" min="1" max="24" step="0.5" class="input" required value="{{ old('hours_per_day', $num($contract?->hours_per_day ?? $v['hours_per_day'])) }}" data-rate-input/>
            <span class="small">{{ __('Default :n from Timesheet Rules.', ['n' => $num($v['hours_per_day'])]) }}</span>
        </div>
        <div>
            <label>{{ __('Standard hours / per hour rate') }}</label>
            <div class="input" style="background:var(--surface-muted,#f6f7f9)" data-rate-preview>{{ $contract ? $num($contract->monthly_hours).' h · SAR '.number_format((float) $contract->hourly_rate, 2) : '-' }}</div>
            <span class="small">{{ __('Rate = PO value ÷ (working days × hours per day).') }}</span>
        </div>
        <div>
            <label for="hourly_rate">{{ __('Per hour rate override (SAR)') }}</label>
            <input id="hourly_rate" name="hourly_rate" type="number" min="0" step="0.000001" class="input" value="{{ old('hourly_rate') }}" placeholder="{{ __('Leave empty to use the PO rate') }}"/>
        </div>
        <div>
            <label for="vat_rate">{{ __('VAT % *') }}</label>
            <input id="vat_rate" name="vat_rate" type="number" min="0" max="100" step="0.01" class="input" required value="{{ old('vat_rate', $num($contract?->vat_rate ?? $v['vat_rate'])) }}"/>
        </div>
        <div>
            <label for="status">{{ __('Status *') }}</label>
            <select id="status" name="status" class="select" required>
                @foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected(old('status', $contract?->status ?? 'active') === $key)>{{ __($label) }}</option>@endforeach
            </select>
        </div>
    </x-admin.form-section>

    <x-admin.form-section :title="__('Period and notes')" columns="3">
        <div>
            <label for="start_date">{{ __('Start date *') }}</label>
            <input id="start_date" name="start_date" type="date" class="input" required value="{{ old('start_date', $contract?->start_date?->toDateString() ?? now()->startOfMonth()->toDateString()) }}"/>
        </div>
        <div>
            <label for="end_date">{{ __('End date') }}</label>
            <input id="end_date" name="end_date" type="date" class="input" value="{{ old('end_date', $contract?->end_date?->toDateString()) }}"/>
        </div>
        <div style="grid-column:1 / -1">
            <label for="notes">{{ __('Notes') }}</label>
            <textarea id="notes" name="notes" class="textarea" rows="2">{{ old('notes', $contract?->notes) }}</textarea>
        </div>
    </x-admin.form-section>

    <x-admin.form-actions :cancel="route('admin.equipment.rentals.index')" :saveNew="! $contract"/>
</form>
<script>
(function () {
    var form = document.querySelector('[data-rental-form]'); if (!form) return;
    var preview = form.querySelector('[data-rate-preview]');
    function rate() {
        var po = parseFloat(form.po_value.value) || 0, days = parseFloat(form.working_days.value) || 0, hours = parseFloat(form.hours_per_day.value) || 0;
        var monthly = Math.round(days * hours * 100) / 100;
        preview.textContent = monthly > 0 ? monthly + ' h · SAR ' + (po / monthly).toFixed(2) : '-';
    }
    form.querySelectorAll('[data-rate-input]').forEach(function (el) { el.addEventListener('input', rate); });
    rate();
    var assetSelect = form.querySelector('[data-asset-select]');
    assetSelect.addEventListener('change', function () {
        var opt = assetSelect.options[assetSelect.selectedIndex]; if (!opt) return;
        var owner = form.querySelector('[data-owner-input]'); if (owner && !owner.value) owner.value = opt.dataset.owner || '';
        var operator = form.querySelector('[data-operator-select]'); if (operator && !operator.value && opt.dataset.operator) operator.value = opt.dataset.operator;
        var project = form.querySelector('[data-project-select]'); if (project && !project.value && opt.dataset.project) project.value = opt.dataset.project;
    });
})();
</script>
