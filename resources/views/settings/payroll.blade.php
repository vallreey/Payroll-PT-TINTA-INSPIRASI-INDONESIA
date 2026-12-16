<x-app-layout title="Aturan Penggajian">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Aturan Penggajian</h1>
            <p class="mt-1 text-sm text-gray-500">Konfigurasikan perhitungan gaji dan komponen yang tampil pada slip.</p>
        </div>
    </x-slot:heading>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('settings.payroll.update') }}" method="POST" class="mx-auto max-w-5xl space-y-6">
        @csrf
        @method('PUT')

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="payroll-components-heading">
            <div class="border-b border-gray-200 px-5 py-4 sm:px-6">
                <h2 id="payroll-components-heading" class="text-base font-semibold text-gray-900">Komponen Penggajian</h2>
                <p class="mt-1 text-sm text-gray-500">Pilih nama komponen lalu tekan Detail untuk mengubah aturan.</p>
            </div>
            <div class="divide-y divide-gray-200">
                @foreach ([
                    ['period', 'Periode Penggajian', 'Cutoff dan pembagi hari kerja cuti'],
                    ['meal', 'Uang Makan', 'Nominal harian serta potongan makan'],
                    ['additional', 'Premi / Tunjangan Tambahan', 'Atur penerimaan atau potongan tetap maupun berdasarkan kehadiran'],
                ] as [$key, $label, $description])
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5 sm:px-6">
                        <div class="min-w-0">
                            <h3 class="truncate text-sm font-medium text-gray-900">{{ $label }}</h3>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $description }}</p>
                        </div>
                        <button type="button" data-payroll-detail="payroll-detail-{{ $key }}" aria-controls="payroll-detail-{{ $key }}" aria-expanded="false" class="shrink-0 rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">Detail</button>
                    </div>
                @endforeach
                <div class="flex items-center justify-between gap-4 px-5 py-3.5 sm:px-6">
                    <div class="min-w-0">
                        <h3 class="truncate text-sm font-medium text-gray-900">Gaji Pokok per Karyawan</h3>
                        <p class="mt-0.5 text-xs text-gray-500">Atur gaji pokok dan komponen khusus melalui profil masing-masing karyawan.</p>
                    </div>
                    <a href="{{ route('employees.index') }}" class="shrink-0 rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">Atur gaji</a>
                </div>
            </div>
        </section>

        <section id="payroll-detail-period" class="payroll-detail-panel rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" hidden>
            <h2 class="text-base font-semibold text-gray-900">Periode Penggajian</h2>
            <p class="mt-1 text-sm text-gray-500">Periode berjalan dari sehari setelah cutoff bulan sebelumnya hingga cutoff bulan ini.</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label class="block text-sm font-medium text-gray-700">
                    Tanggal cutoff
                    <input type="number" name="cutoff_day" min="1" max="28" required value="{{ old('cutoff_day', $payroll['cutoff_day']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
                <label class="block text-sm font-medium text-gray-700">
                    Pembagi hari kerja cuti
                    <input type="number" name="leave_workdays" min="1" max="31" required value="{{ old('leave_workdays', $payroll['leave_workdays']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
            </div>
        </section>

        <section id="payroll-detail-meal" class="payroll-detail-panel rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" hidden>
            <h2 class="text-base font-semibold text-gray-900">Uang Makan</h2>
            <p class="mt-1 text-sm text-gray-500">Atur nilai uang makan per hari kerja dan potongan sesuai aturan perusahaan.</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label class="block text-sm font-medium text-gray-700">
                    Uang makan per hari kerja (Rp)
                    <input type="number" name="meal_daily_amount" min="0" required value="{{ old('meal_daily_amount', $payroll['meal_daily_amount']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
                <label class="block text-sm font-medium text-gray-700">
                    Potongan uang makan: terlambat (Rp)
                    <input type="number" name="meal_late_deduction" min="0" required value="{{ old('meal_late_deduction', $payroll['meal_late_deduction']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
                <label class="block text-sm font-medium text-gray-700">
                    Potongan uang makan: tidak lengkap absen (Rp)
                    <input type="number" name="meal_missing_punch_deduction" min="0" required value="{{ old('meal_missing_punch_deduction', $payroll['meal_missing_punch_deduction']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
                <label class="block text-sm font-medium text-gray-700">
                    Potongan uang makan: setengah hari (Rp)
                    <input type="number" name="meal_half_day_deduction" min="0" required value="{{ old('meal_half_day_deduction', $payroll['meal_half_day_deduction']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
                <label class="block text-sm font-medium text-gray-700">
                    Potongan uang makan: cuti tahunan/khusus (Rp)
                    <input type="number" name="meal_leave_deduction" min="0" required value="{{ old('meal_leave_deduction', $payroll['meal_leave_deduction']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
            </div>
        </section>

        <section id="payroll-detail-additional" class="payroll-detail-panel rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" hidden>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Premi / Tunjangan Tambahan</h2>
                    <p class="mt-1 text-sm text-gray-500">Premi kehadiran dan potongan keterlambatan bawaan diatur bersama komponen tambahan. Komponen dapat memakai nominal tetap atau aturan telat dan ketidakhadiran.</p>
                </div>
                <button id="add-payroll-component" type="button" class="rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">Tambah komponen</button>
            </div>
            <div class="mt-4 space-y-3" id="payroll-components">
                @foreach (old('components', $payroll['components']) as $index => $component)
                    @php
                        $isAttendancePremium = $component['key'] === 'premi_kehadiran';
                        $isLateDeduction = $component['key'] === 'potongan_keterlambatan';
                        $isBuiltin = $isAttendancePremium || $isLateDeduction;
                        $attendanceMetric = $component['attendance_metric'] ?? 'fixed';
                        $showLateRules = $isAttendancePremium || $isLateDeduction || in_array($attendanceMetric, ['late', 'both'], true);
                        $showAbsenceRules = $isAttendancePremium || in_array($attendanceMetric, ['absence', 'both'], true);
                    @endphp
                    <div class="payroll-component rounded-lg border border-gray-200 p-3">
                        <input type="hidden" name="components[{{ $index }}][key]" value="{{ $component['key'] }}">
                        <div class="flex flex-wrap items-end gap-3">
                            <label class="min-w-[12rem] flex-1 text-xs font-medium text-gray-600">Nama komponen
                                <input type="text" name="components[{{ $index }}][name]" maxlength="80" required value="{{ $component['name'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                            </label>
                            <button type="button" class="toggle-component-details rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50" aria-expanded="false">Detail</button>
                            <button type="button" class="remove-payroll-component rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
                        </div>
                        <div class="payroll-component-details mt-3 space-y-4 border-t border-gray-100 pt-3" hidden>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @if ($isBuiltin)
                                    <input type="hidden" name="components[{{ $index }}][category]" value="{{ $component['category'] }}">
                                    <input type="hidden" name="components[{{ $index }}][attendance_metric]" value="{{ $attendanceMetric }}">
                                    <div class="text-xs font-medium text-gray-600">
                                        Jenis
                                        <p class="mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800">{{ $component['category'] === 'earning' ? 'Penerimaan' : 'Potongan' }}</p>
                                    </div>
                                @else
                                    <label class="text-xs font-medium text-gray-600">Jenis
                                        <select name="components[{{ $index }}][category]" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                                            <option value="earning" @selected($component['category'] === 'earning')>Penerimaan</option>
                                            <option value="deduction" @selected($component['category'] === 'deduction')>Potongan</option>
                                        </select>
                                    </label>
                                    <label class="text-xs font-medium text-gray-600">Aturan nominal
                                        <select name="components[{{ $index }}][attendance_metric]" class="component-attendance-metric mt-1 w-full rounded-lg border-gray-300 text-sm">
                                            <option value="fixed" @selected($attendanceMetric === 'fixed')>Nominal tetap</option>
                                            <option value="late" @selected($attendanceMetric === 'late')>Berdasarkan telat/absen check-in-out</option>
                                            <option value="absence" @selected($attendanceMetric === 'absence')>Berdasarkan tidak hadir</option>
                                            <option value="both" @selected($attendanceMetric === 'both')>Berdasarkan keduanya</option>
                                        </select>
                                    </label>
                                @endif
                                <label class="text-xs font-medium text-gray-600">{{ $isAttendancePremium ? 'Premi penuh per periode (Rp)' : 'Nominal dasar bulanan (Rp)' }}
                                    <input type="number" name="components[{{ $index }}][amount]" min="0" required value="{{ $component['amount'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                                </label>
                            </div>
                                <div class="component-rule-panel rounded-lg border border-gray-200 p-3" data-rule-metric="late" @if (! $showLateRules) hidden @endif>
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <h4 class="text-xs font-semibold text-gray-700">{{ $isLateDeduction ? 'Potongan berdasarkan keterlambatan/absen check-in-out' : 'Aturan berdasarkan keterlambatan/absen check-in-out' }}</h4>
                                            <p class="mt-1 text-xs text-gray-500">Nominal dasar berlaku sebelum ambang pertama. Nilai aturan menjadi nominal komponen mulai ambang tersebut.</p>
                                        </div>
                                        <button type="button" class="add-component-rule shrink-0 rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50" data-rule-metric="late">Tambah ambang</button>
                                    </div>
                                    <div class="component-rules mt-3 space-y-2">
                                        @foreach ($component['late_rules'] ?? [] as $ruleIndex => $rule)
                                            <div class="component-rule grid gap-2 rounded-lg border border-gray-200 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                                <label class="text-xs text-gray-600">Mulai telat/absen berapa hari?
                                                    <input type="number" name="components[{{ $index }}][late_rules][{{ $ruleIndex }}][count]" min="1" max="365" required value="{{ $rule['count'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm text-gray-900">
                                                </label>
                                                <label class="text-xs text-gray-600">{{ $isLateDeduction ? 'Total potongan (Rp)' : 'Nominal komponen mulai ambang ini (Rp)' }}
                                                    <input type="number" name="components[{{ $index }}][late_rules][{{ $ruleIndex }}][amount]" min="0" required value="{{ $rule['amount'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm text-gray-900">
                                                </label>
                                                <button type="button" class="remove-component-rule rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="component-rule-panel rounded-lg border border-gray-200 p-3" data-rule-metric="absence" @if (! $showAbsenceRules) hidden @endif>
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <h4 class="text-xs font-semibold text-gray-700">Aturan berdasarkan ketidakhadiran</h4>
                                            <p class="mt-1 text-xs text-gray-500">Cuti tahunan/khusus yang disetujui tidak dihitung. Nominal aturan berlaku mulai ambang tersebut.</p>
                                        </div>
                                        <button type="button" class="add-component-rule shrink-0 rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50" data-rule-metric="absence">Tambah ambang</button>
                                    </div>
                                    <div class="component-rules mt-3 space-y-2">
                                        @foreach ($component['absence_rules'] ?? [] as $ruleIndex => $rule)
                                            <div class="component-rule grid gap-2 rounded-lg border border-gray-200 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                                <label class="text-xs text-gray-600">Mulai tidak hadir berapa hari?
                                                    <input type="number" name="components[{{ $index }}][absence_rules][{{ $ruleIndex }}][count]" min="1" max="365" required value="{{ $rule['count'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm text-gray-900">
                                                </label>
                                                <label class="text-xs text-gray-600">Nominal komponen mulai ambang ini (Rp)
                                                    <input type="number" name="components[{{ $index }}][absence_rules][{{ $ruleIndex }}][amount]" min="0" required value="{{ $rule['amount'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm text-gray-900">
                                                </label>
                                                <button type="button" class="remove-component-rule rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @if ($attendanceMetric === 'both' && ! $isBuiltin)
                                <p class="text-xs text-gray-500">Jika kedua aturan aktif, penerimaan memakai nominal terendah; potongan memakai nominal tertinggi.</p>
                            @endif
                            @if ($isAttendancePremium)
                                <p class="text-xs text-gray-500">Jika aturan keterlambatan dan ketidakhadiran menghasilkan nilai berbeda, premi yang lebih rendah berlaku.</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <p id="no-payroll-components" class="mt-4 text-sm text-gray-500" @if (count(old('components', $payroll['components'])) > 0) hidden @endif>Belum ada komponen. Tambahkan premi, tunjangan, atau potongan.</p>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan aturan</button>
        </div>
    </form>

    <template id="payroll-component-template">
        <div class="payroll-component rounded-lg border border-gray-200 p-3">
            <input type="hidden" data-field="key">
            <div class="flex flex-wrap items-end gap-3">
                <label class="min-w-[12rem] flex-1 text-xs font-medium text-gray-600">Nama komponen
                    <input type="text" data-field="name" maxlength="80" required class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
                <button type="button" class="toggle-component-details rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50" aria-expanded="false">Detail</button>
                <button type="button" class="remove-payroll-component rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
            </div>
            <div class="payroll-component-details mt-3 space-y-4 border-t border-gray-100 pt-3" hidden>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="text-xs font-medium text-gray-600">Jenis
                        <select data-field="category" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                            <option value="earning">Penerimaan</option>
                            <option value="deduction">Potongan</option>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-gray-600">Aturan nominal
                        <select data-field="attendance_metric" class="component-attendance-metric mt-1 w-full rounded-lg border-gray-300 text-sm">
                            <option value="fixed">Nominal tetap</option>
                            <option value="late">Berdasarkan telat/absen check-in-out</option>
                            <option value="absence">Berdasarkan tidak hadir</option>
                            <option value="both">Berdasarkan keduanya</option>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-gray-600">Nominal bulanan (Rp)
                        <input type="number" data-field="amount" min="0" required class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                    </label>
                </div>
                <div class="component-rule-panel rounded-lg border border-gray-200 p-3" data-rule-metric="late" hidden>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-semibold text-gray-700">Aturan berdasarkan keterlambatan/absen check-in-out</h4>
                            <p class="mt-1 text-xs text-gray-500">Nominal dasar berlaku sebelum ambang pertama. Nilai aturan menjadi nominal komponen mulai ambang tersebut.</p>
                        </div>
                        <button type="button" class="add-component-rule shrink-0 rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50" data-rule-metric="late">Tambah ambang</button>
                    </div>
                    <div class="component-rules mt-3 space-y-2"></div>
                </div>
                <div class="component-rule-panel rounded-lg border border-gray-200 p-3" data-rule-metric="absence" hidden>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-semibold text-gray-700">Aturan berdasarkan ketidakhadiran</h4>
                            <p class="mt-1 text-xs text-gray-500">Cuti tahunan/khusus yang disetujui tidak dihitung. Nominal aturan berlaku mulai ambang tersebut.</p>
                        </div>
                        <button type="button" class="add-component-rule shrink-0 rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50" data-rule-metric="absence">Tambah ambang</button>
                    </div>
                    <div class="component-rules mt-3 space-y-2"></div>
                </div>
                <p class="component-both-help text-xs text-gray-500" hidden>Jika kedua aturan aktif, penerimaan memakai nominal terendah; potongan memakai nominal tertinggi.</p>
            </div>
        </div>
    </template>
    <template id="payroll-component-rule-template">
        <div class="component-rule grid gap-2 rounded-lg border border-gray-200 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <label class="text-xs text-gray-600">Mulai pada berapa hari?
                <input type="number" data-field="count" min="1" max="365" required class="mt-1 w-full rounded-lg border-gray-300 text-sm text-gray-900">
            </label>
            <label class="text-xs text-gray-600">Nominal komponen pada ambang (Rp)
                <input type="number" data-field="amount" min="0" required class="mt-1 w-full rounded-lg border-gray-300 text-sm text-gray-900">
            </label>
            <button type="button" class="remove-component-rule rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
        </div>
    </template>

    <script>
        (() => {
            const detailButtons = Array.from(document.querySelectorAll('[data-payroll-detail]'));
            const detailPanels = Array.from(document.querySelectorAll('.payroll-detail-panel'));
            const showDetailPanel = (panelId) => {
                detailPanels.forEach((panel) => { panel.hidden = panel.id !== panelId; });
                detailButtons.forEach((button) => {
                    button.setAttribute('aria-expanded', String(button.dataset.payrollDetail === panelId));
                });
            };
            detailButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const isOpen = button.getAttribute('aria-expanded') === 'true';
                    showDetailPanel(isOpen ? '' : button.dataset.payrollDetail);
                });
            });

            const form = document.querySelector('form[action]');
            form.addEventListener('invalid', (event) => {
                const panel = event.target.closest('.payroll-detail-panel');
                if (panel) {
                    panel.hidden = false;
                    detailButtons.forEach((button) => {
                        const buttonPanel = document.getElementById(button.dataset.payrollDetail);
                        button.setAttribute('aria-expanded', String(!buttonPanel.hidden));
                    });
                    const componentDetails = event.target.closest('.payroll-component-details');
                    if (componentDetails) {
                        componentDetails.hidden = false;
                        componentDetails.previousElementSibling.querySelector('.toggle-component-details')
                            .setAttribute('aria-expanded', 'true');
                    }
                }
            }, true);

            const list = document.getElementById('payroll-components');
            const template = document.getElementById('payroll-component-template');
            const ruleTemplate = document.getElementById('payroll-component-rule-template');
            const empty = document.getElementById('no-payroll-components');
            const existingIndices = Array.from(list.querySelectorAll('[name^="components["]'))
                .map((field) => field.name.match(/^components\[(\d+)\]/))
                .filter(Boolean)
                .map((match) => Number(match[1]));
            let nextIndex = existingIndices.length ? Math.max(...existingIndices) + 1 : 0;
            const updateEmpty = () => { empty.hidden = list.children.length > 0; };
            const syncComponentRules = (component) => {
                const metric = component.querySelector('.component-attendance-metric')?.value
                    || component.querySelector('[name$="[attendance_metric]"]')?.value
                    || 'fixed';
                component.querySelectorAll('.component-rule-panel').forEach((panel) => {
                    const active = metric === 'both' || metric === panel.dataset.ruleMetric;
                    panel.hidden = !active;
                    panel.querySelectorAll('input').forEach((input) => { input.disabled = !active; });
                    panel.querySelector('.add-component-rule').disabled = !active;
                });
                const help = component.querySelector('.component-both-help');
                if (help) help.hidden = metric !== 'both';
            };
            const syncAllComponentRules = () => {
                list.querySelectorAll('.payroll-component').forEach(syncComponentRules);
            };
            syncAllComponentRules();
            list.addEventListener('change', (event) => {
                if (event.target.matches('.component-attendance-metric')) {
                    syncComponentRules(event.target.closest('.payroll-component'));
                }
            });

            document.getElementById('add-payroll-component').addEventListener('click', () => {
                const row = template.content.firstElementChild.cloneNode(true);
                const key = `custom_${Date.now()}_${nextIndex}`;
                row.querySelectorAll('[data-field]').forEach((field) => {
                    const name = field.dataset.field;
                    field.name = `components[${nextIndex}][${name}]`;
                    if (name === 'key') field.value = key;
                    if (name === 'amount') field.value = '0';
                });
                list.appendChild(row);
                nextIndex += 1;
                syncComponentRules(row);
                updateEmpty();
            });

            list.addEventListener('click', (event) => {
                const toggle = event.target.closest('.toggle-component-details');
                if (toggle) {
                    const details = toggle.closest('.payroll-component').querySelector('.payroll-component-details');
                    details.hidden = !details.hidden;
                    toggle.setAttribute('aria-expanded', String(!details.hidden));
                    return;
                }
                const addRuleButton = event.target.closest('.add-component-rule');
                if (addRuleButton) {
                    const component = event.target.closest('.payroll-component');
                    const keyField = component.querySelector('[name$="[key]"]');
                    const componentIndex = keyField.name.match(/^components\[(\d+)\]/)?.[1];
                    if (componentIndex === undefined) return;

                    const metric = addRuleButton.dataset.ruleMetric;
                    const ruleName = metric === 'late' ? 'late_rules' : 'absence_rules';
                    const ruleList = addRuleButton.closest('.component-rule-panel').querySelector('.component-rules');
                    const countInputs = Array.from(ruleList.querySelectorAll('input[name$="[count]"]'));
                    const ruleIndices = countInputs
                        .map((field) => field.name.match(/\[(\d+)\]\[count\]$/))
                        .filter(Boolean)
                        .map((match) => Number(match[1]));
                    const nextRuleIndex = ruleIndices.length ? Math.max(...ruleIndices) + 1 : 0;
                    const nextCount = Math.max(0, ...countInputs.map((field) => Number(field.value) || 0)) + 1;
                    const row = ruleTemplate.content.firstElementChild.cloneNode(true);
                    row.querySelectorAll('[data-field]').forEach((field) => {
                        const name = field.dataset.field;
                        field.name = `components[${componentIndex}][${ruleName}][${nextRuleIndex}][${name}]`;
                        field.value = name === 'count' ? String(nextCount) : '0';
                    });
                    ruleList.appendChild(row);
                    return;
                }
                if (event.target.closest('.remove-component-rule')) {
                    event.target.closest('.component-rule').remove();
                    return;
                }
                if (event.target.closest('.remove-payroll-component')) {
                    event.target.closest('.payroll-component').remove();
                    updateEmpty();
                }
            });
        })();
    </script>
</x-app-layout>
