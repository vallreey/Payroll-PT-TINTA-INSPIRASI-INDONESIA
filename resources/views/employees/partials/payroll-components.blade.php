@php
    $initialPayrollComponents = old('payroll_components', $employee?->payroll_components ?? []);
    $initialPayrollComponents = is_array($initialPayrollComponents)
        ? array_filter($initialPayrollComponents, 'is_array')
        : [];
@endphp

<div class="mt-6 border-t border-gray-100 pt-5">
    <input type="hidden" name="payroll_components_present" value="1">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-gray-900">Komponen Gaji Khusus</h3>
            <p class="mt-1 text-xs text-gray-500">Khusus untuk karyawan ini. Nominal tetap bulanan berulang, nominal per periode diperbarui sebelum payroll dibuat, atau berdasarkan ambang kehadiran.</p>
        </div>
        <button type="button" id="add-employee-pay-component" class="rounded-lg border border-blue-600 px-3 py-2 text-xs font-medium text-blue-700 hover:bg-blue-50">Tambah komponen</button>
    </div>

    <div id="employee-pay-components" class="mt-4 space-y-3">
        @foreach ($initialPayrollComponents as $index => $component)
            <div class="employee-pay-component rounded-lg border border-gray-200 p-3">
                <input type="hidden" name="payroll_components[{{ $index }}][key]" value="{{ $component['key'] ?? '' }}" data-role="key">
                <div class="grid gap-3 sm:grid-cols-[1fr_150px_180px_auto_auto] sm:items-end">
                    <label class="text-xs font-medium text-gray-600">Nama komponen
                        <input type="text" name="payroll_components[{{ $index }}][name]" maxlength="80" required value="{{ $component['name'] ?? '' }}" data-role="name" class="{{ $input }}">
                    </label>
                    <label class="text-xs font-medium text-gray-600">Jenis
                        <select name="payroll_components[{{ $index }}][category]" data-role="category" class="{{ $input }}">
                            <option value="earning" @selected(($component['category'] ?? 'earning') === 'earning')>Penerimaan</option>
                            <option value="deduction" @selected(($component['category'] ?? '') === 'deduction')>Potongan</option>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-gray-600">Perhitungan
                        <select name="payroll_components[{{ $index }}][type]" data-role="type" class="{{ $input }}">
                            <option value="monthly" @selected(($component['type'] ?? 'monthly') === 'monthly')>Tetap bulanan</option>
                            <option value="per_period" @selected(($component['type'] ?? '') === 'per_period')>Manual per periode</option>
                            <option value="attendance" @selected(($component['type'] ?? '') === 'attendance')>Ambang kehadiran</option>
                        </select>
                    </label>
                    <button type="button" data-role="detail-toggle" aria-expanded="false" class="rounded-lg border border-blue-600 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">Detail</button>
                    <button type="button" data-role="remove" class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
                </div>

                <div data-role="details" class="mt-3 border-t border-gray-100 pt-3" hidden>
                    <div data-role="amount-panel" class="space-y-3">
                        <label data-role="period-panel" class="block max-w-sm text-xs font-medium text-gray-600" @if (($component['type'] ?? 'monthly') !== 'per_period') hidden @endif>
                            Periode berlaku
                            <input type="month" name="payroll_components[{{ $index }}][period]" value="{{ $component['period'] ?? now()->format('Y-m') }}" data-role="period" class="{{ $input }}">
                        </label>
                        <label class="block max-w-sm text-xs font-medium text-gray-600">
                            <span data-role="amount-label">{{ ($component['type'] ?? 'monthly') === 'per_period' ? 'Nominal periode ini (Rp)' : 'Nominal bulanan (Rp)' }}</span>
                            <input type="number" name="payroll_components[{{ $index }}][amount]" min="0" max="9999999999999" step="0.01" value="{{ $component['amount'] ?? 0 }}" data-role="amount" class="{{ $input }}">
                        </label>
                    </div>
                    <div data-role="attendance-panel" class="space-y-3" hidden>
                        <label class="block max-w-sm text-xs font-medium text-gray-600">Dasar ambang
                            <select name="payroll_components[{{ $index }}][attendance_metric]" data-role="attendance-metric" class="{{ $input }}">
                                <option value="late" @selected(($component['attendance_metric'] ?? 'late') === 'late')>Jumlah hari telat</option>
                                <option value="absence" @selected(($component['attendance_metric'] ?? '') === 'absence')>Jumlah hari tidak hadir</option>
                            </select>
                        </label>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-xs font-medium text-gray-700">Nilai komponen berdasarkan ambang</h4>
                            <button type="button" data-role="add-rule" class="rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50">Tambah ambang</button>
                        </div>
                        <div data-role="rules" class="space-y-2">
                            @foreach ((is_array($component['rules'] ?? null) ? array_filter($component['rules'], 'is_array') : []) as $ruleIndex => $rule)
                                <div data-role="rule-row" class="grid gap-2 rounded-lg border border-gray-200 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                    <label class="text-xs text-gray-600">Mulai jumlah hari
                                        <input type="number" name="payroll_components[{{ $index }}][rules][{{ $ruleIndex }}][count]" min="1" max="365" value="{{ $rule['count'] ?? '' }}" data-rule-field="count" class="{{ $input }}">
                                    </label>
                                    <label class="text-xs text-gray-600">Nominal mulai ambang (Rp)
                                        <input type="number" name="payroll_components[{{ $index }}][rules][{{ $ruleIndex }}][amount]" min="0" max="9999999999999" step="0.01" value="{{ $rule['amount'] ?? '' }}" data-rule-field="amount" class="{{ $input }}">
                                    </label>
                                    <button type="button" data-role="remove-rule" class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus ambang</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <p id="no-employee-pay-components" class="mt-3 text-xs text-gray-500" @if (count($initialPayrollComponents) > 0) hidden @endif>Belum ada komponen khusus untuk karyawan ini.</p>
</div>

<template id="employee-pay-component-template">
    <div class="employee-pay-component rounded-lg border border-gray-200 p-3">
        <input type="hidden" data-role="key">
        <div class="grid gap-3 sm:grid-cols-[1fr_150px_180px_auto_auto] sm:items-end">
            <label class="text-xs font-medium text-gray-600">Nama komponen
                <input type="text" data-role="name" maxlength="80" required class="{{ $input }}">
            </label>
            <label class="text-xs font-medium text-gray-600">Jenis
                <select data-role="category" class="{{ $input }}">
                    <option value="earning">Penerimaan</option>
                    <option value="deduction">Potongan</option>
                </select>
            </label>
            <label class="text-xs font-medium text-gray-600">Perhitungan
                <select data-role="type" class="{{ $input }}">
                    <option value="monthly">Tetap bulanan</option>
                    <option value="per_period">Manual per periode</option>
                    <option value="attendance">Ambang kehadiran</option>
                </select>
            </label>
            <button type="button" data-role="detail-toggle" aria-expanded="false" class="rounded-lg border border-blue-600 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">Detail</button>
            <button type="button" data-role="remove" class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
        </div>
        <div data-role="details" class="mt-3 border-t border-gray-100 pt-3" hidden>
            <div data-role="amount-panel" class="space-y-3">
                <label data-role="period-panel" class="block max-w-sm text-xs font-medium text-gray-600" hidden>
                    Periode berlaku
                    <input type="month" data-role="period" value="{{ now()->format('Y-m') }}" class="{{ $input }}">
                </label>
                <label class="block max-w-sm text-xs font-medium text-gray-600">
                    <span data-role="amount-label">Nominal bulanan (Rp)</span>
                    <input type="number" data-role="amount" min="0" max="9999999999999" step="0.01" value="0" class="{{ $input }}">
                </label>
            </div>
            <div data-role="attendance-panel" class="space-y-3" hidden>
                <label class="block max-w-sm text-xs font-medium text-gray-600">Dasar ambang
                    <select data-role="attendance-metric" class="{{ $input }}">
                        <option value="late">Jumlah hari telat</option>
                        <option value="absence">Jumlah hari tidak hadir</option>
                    </select>
                </label>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-xs font-medium text-gray-700">Nilai komponen berdasarkan ambang</h4>
                    <button type="button" data-role="add-rule" class="rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50">Tambah ambang</button>
                </div>
                <div data-role="rules" class="space-y-2"></div>
            </div>
        </div>
    </div>
</template>

<template id="employee-pay-rule-template">
    <div data-role="rule-row" class="grid gap-2 rounded-lg border border-gray-200 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        <label class="text-xs text-gray-600">Mulai jumlah hari
            <input type="number" data-rule-field="count" min="1" max="365" class="{{ $input }}">
        </label>
        <label class="text-xs text-gray-600">Nominal mulai ambang (Rp)
            <input type="number" data-rule-field="amount" min="0" max="9999999999999" step="0.01" class="{{ $input }}">
        </label>
        <button type="button" data-role="remove-rule" class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus ambang</button>
    </div>
</template>

<script>
    (() => {
        const list = document.getElementById('employee-pay-components');
        const componentTemplate = document.getElementById('employee-pay-component-template');
        const ruleTemplate = document.getElementById('employee-pay-rule-template');
        const empty = document.getElementById('no-employee-pay-components');
        const indices = Array.from(list.querySelectorAll('[name^="payroll_components["]'))
            .map((field) => field.name.match(/^payroll_components\[(\d+)\]/))
            .filter(Boolean)
            .map((match) => Number(match[1]));
        let nextIndex = indices.length ? Math.max(...indices) + 1 : 0;

        const updateMode = (row) => {
            const type = row.querySelector('[data-role="type"]').value;
            const attendance = type === 'attendance';
            const perPeriod = type === 'per_period';
            const amount = row.querySelector('[data-role="amount"]');
            const period = row.querySelector('[data-role="period"]');
            const metric = row.querySelector('[data-role="attendance-metric"]');
            const attendancePanel = row.querySelector('[data-role="attendance-panel"]');
            const amountPanel = row.querySelector('[data-role="amount-panel"]');
            amountPanel.hidden = attendance;
            attendancePanel.hidden = !attendance;
            amount.disabled = attendance;
            period.disabled = !perPeriod;
            metric.disabled = !attendance;
            row.querySelector('[data-role="period-panel"]').hidden = !perPeriod;
            row.querySelector('[data-role="amount-label"]').textContent =
                perPeriod ? 'Nominal periode ini (Rp)' : 'Nominal bulanan (Rp)';
            row.querySelectorAll('[data-rule-field]').forEach((field) => {
                field.disabled = !attendance;
                field.required = attendance;
            });
        };
        const setFieldNames = (row, index) => {
            row.querySelectorAll('[data-role]').forEach((field) => {
                const role = field.dataset.role;
                const names = {
                    key: 'key',
                    name: 'name',
                    category: 'category',
                    type: 'type',
                    amount: 'amount',
                    period: 'period',
                    'attendance-metric': 'attendance_metric',
                };
                if (names[role]) field.name = `payroll_components[${index}][${names[role]}]`;
            });
            row.querySelectorAll('[data-rule-field]').forEach((field, ruleIndex) => {
                field.name = `payroll_components[${index}][rules][${ruleIndex}][${field.dataset.ruleField}]`;
            });
        };
        const updateRuleNames = (row) => {
            const componentIndex = Number(row.querySelector('[data-role="key"]').name.match(/^payroll_components\[(\d+)\]/)[1]);
            row.querySelectorAll('[data-role="rule-row"]').forEach((rule, ruleIndex) => {
                rule.querySelectorAll('[data-rule-field]').forEach((field) => {
                    field.name = `payroll_components[${componentIndex}][rules][${ruleIndex}][${field.dataset.ruleField}]`;
                    field.required = true;
                });
            });
        };
        const addRule = (row) => {
            row.querySelector('[data-role="rules"]').appendChild(ruleTemplate.content.firstElementChild.cloneNode(true));
            updateRuleNames(row);
        };
        const updateEmpty = () => { empty.hidden = list.children.length > 0; };

        list.querySelectorAll('.employee-pay-component').forEach((row) => {
            updateRuleNames(row);
            updateMode(row);
        });

        document.getElementById('add-employee-pay-component').addEventListener('click', () => {
            const row = componentTemplate.content.firstElementChild.cloneNode(true);
            const componentIndex = nextIndex++;
            row.querySelector('[data-role="key"]').value = `special_${Date.now()}_${componentIndex}`;
            setFieldNames(row, componentIndex);
            list.appendChild(row);
            updateMode(row);
            updateEmpty();
        });

        list.addEventListener('change', (event) => {
            if (event.target.matches('[data-role="type"]')) updateMode(event.target.closest('.employee-pay-component'));
        });
        list.addEventListener('click', (event) => {
            const row = event.target.closest('.employee-pay-component');
            if (!row) return;
            if (event.target.closest('[data-role="detail-toggle"]')) {
                const details = row.querySelector('[data-role="details"]');
                details.hidden = !details.hidden;
                row.querySelector('[data-role="detail-toggle"]').setAttribute('aria-expanded', String(!details.hidden));
            } else if (event.target.closest('[data-role="add-rule"]')) {
                addRule(row);
            } else if (event.target.closest('[data-role="remove-rule"]')) {
                event.target.closest('[data-role="rule-row"]').remove();
                updateRuleNames(row);
            } else if (event.target.closest('[data-role="remove"]')) {
                row.remove();
                updateEmpty();
            }
        });
    })();
</script>
