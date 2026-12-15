<x-app-layout title="Dokumen Karyawan">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Dokumen Karyawan</h1>
            <p class="mt-1 text-sm text-gray-500">Atur label, status aktif, dan ukuran maksimum dokumen. Jenis khusus dapat ditambahkan atau dihapus; dokumen lama tetap tersimpan.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @if (session('success'))
            <div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        <form action="{{ route('settings.employee-documents.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div id="document-type-list" class="space-y-3">
                @foreach ($documents as $key => $setting)
                    <div class="grid items-end gap-3 rounded-lg border border-gray-200 p-4 sm:grid-cols-[minmax(0,1fr)_140px_auto]" data-document-row data-key="{{ $key }}">
                        <div>
                            <label for="document_{{ $key }}_label" class="mb-1 block text-xs text-gray-500">Nama dokumen</label>
                            <input id="document_{{ $key }}_label" type="text" name="documents[{{ $key }}][label]" value="{{ old('documents.'.$key.'.label', $setting['label']) }}" maxlength="80" @readonly($key === 'ktp') class="h-10 w-full rounded-lg border-gray-300 text-sm">
                            @error('documents.'.$key.'.label')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="document_{{ $key }}_max_mb" class="mb-1 block text-xs text-gray-500">Maksimal (MB)</label>
                            <input id="document_{{ $key }}_max_mb" type="number" name="documents[{{ $key }}][max_mb]" min="1" max="50" value="{{ old('documents.'.$key.'.max_mb', $setting['max_mb']) }}" class="h-10 w-full rounded-lg border-gray-300 text-sm">
                            @error('documents.'.$key.'.max_mb')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex items-center justify-between gap-3 sm:pb-2">
                            <label class="flex items-center gap-2 text-sm font-medium text-gray-800">
                                <input type="checkbox" name="documents[{{ $key }}][enabled]" value="1" @checked(old('documents.'.$key.'.enabled', $setting['enabled'])) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                Aktif
                            </label>
                            @unless (array_key_exists($key, \App\Support\EmployeeDocumentTypes::DEFAULTS))
                                <button type="button" data-remove-document class="text-xs font-medium text-red-600 hover:underline">Hapus</button>
                            @endunless
                        </div>
                    </div>
                @endforeach
            </div>

            @error('documents')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            @error('documents.ktp')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            <button type="button" id="add-document-type" class="mt-4 rounded-lg border border-blue-200 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">Tambah jenis dokumen</button>

            <div class="mt-7 flex justify-end gap-3">
                <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const list = document.getElementById('document-type-list');
            const defaults = @json(array_keys(\App\Support\EmployeeDocumentTypes::DEFAULTS));
            const slugify = (value) => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9_-]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 40);

            const addRow = () => {
                const label = window.prompt('Nama jenis dokumen baru:');
                if (!label || !label.trim()) return;

                const base = slugify(label.trim()).slice(0, 31) || 'dokumen';
                let key = `doc_${base}`;
                let suffix = 2;
                while (list.querySelector(`[data-key="${key}"]`) || defaults.includes(key)) key = `doc_${base.slice(0, 28)}_${suffix++}`;

                const row = document.createElement('div');
                row.className = 'grid items-end gap-3 rounded-lg border border-gray-200 p-4 sm:grid-cols-[minmax(0,1fr)_140px_auto]';
                row.dataset.documentRow = '';
                row.dataset.key = key;
                row.innerHTML = `
                    <div>
                        <label class="mb-1 block text-xs text-gray-500">Nama dokumen</label>
                        <input type="text" name="documents[${key}][label]" maxlength="80" required class="h-10 w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-gray-500">Maksimal (MB)</label>
                        <input type="number" name="documents[${key}][max_mb]" min="1" max="50" value="4" required class="h-10 w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="flex items-center justify-between gap-3 sm:pb-2">
                        <label class="flex items-center gap-2 text-sm font-medium text-gray-800">
                            <input type="checkbox" name="documents[${key}][enabled]" value="1" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"> Aktif
                        </label>
                        <button type="button" data-remove-document class="text-xs font-medium text-red-600 hover:underline">Hapus</button>
                    </div>`;
                row.querySelector('input[type="text"]').value = label.trim();
                list.appendChild(row);
            };

            document.getElementById('add-document-type').addEventListener('click', addRow);
            list.addEventListener('click', (event) => {
                const button = event.target.closest('[data-remove-document]');
                if (button) button.closest('[data-document-row]').remove();
            });
        })();
    </script>
</x-app-layout>
