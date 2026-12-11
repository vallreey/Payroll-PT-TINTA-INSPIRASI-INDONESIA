<section class="rounded-2xl bg-white p-5 shadow-card sm:p-6" aria-labelledby="type-{{ $type->id_jenis }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="type-{{ $type->id_jenis }}" class="text-base font-semibold text-gray-900">{{ $type->nama }}</h2>
            <p class="mt-1 text-xs text-gray-500">Kode: {{ $type->kode }} · {{ $type->aktif ? 'Aktif' : 'Nonaktif' }}</p>
        </div>
        @if ($type->requests_count === 0)
            <form method="POST" action="{{ route('settings.leaves.types.destroy', $type) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">Hapus jenis</button>
            </form>
        @else
            <p class="text-xs text-gray-500">Sudah digunakan; nonaktifkan untuk menyimpan riwayat.</p>
        @endif
    </div>

    <form method="POST" action="{{ route('settings.leaves.types.update', $type) }}" class="mt-4 flex flex-wrap items-end gap-4 border-b border-gray-100 pb-5">
        @csrf
        @method('PATCH')
        <x-field name="nama" label="Nama jenis" :id="'leave-type-name-'.$type->id_jenis" required class="min-w-52 flex-1">
            <input id="leave-type-name-{{ $type->id_jenis }}" name="nama" type="text" maxlength="100" value="{{ $type->nama }}" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
        </x-field>
        <label class="flex h-11 items-center gap-2 text-sm text-gray-700">
            <input type="hidden" name="kategori_wajib" value="0">
            <input type="checkbox" name="kategori_wajib" value="1" @checked($type->kategori_wajib) class="rounded border-gray-300 text-blue-600">
            Kategori wajib
        </label>
        <label class="flex h-11 items-center gap-2 text-sm text-gray-700">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" @checked($type->aktif) class="rounded border-gray-300 text-blue-600">
            Aktif
        </label>
        <button type="submit" class="h-11 rounded-lg border border-gray-300 px-4 text-sm text-gray-700 hover:bg-gray-50">Simpan jenis</button>
    </form>

    <form method="POST" action="{{ route('settings.leaves.categories.batch', $type) }}" class="mt-5">
        @csrf
        @method('PUT')
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h3 class="text-sm font-medium text-gray-900">Kategori</h3>
            <p class="text-xs text-gray-500">Ubah beberapa kategori sekaligus, lalu simpan sekali.</p>
        </div>

        <div class="mt-3 space-y-3">
            @forelse ($type->categories as $category)
                <div class="grid gap-3 rounded-xl border border-gray-100 p-3 sm:grid-cols-2 lg:grid-cols-5">
                    <x-field :name="'categories.'.$category->id_kategori.'.nama'" label="Nama kategori" :id="'leave-category-name-'.$category->id_kategori" required>
                        <input id="leave-category-name-{{ $category->id_kategori }}" name="categories[{{ $category->id_kategori }}][nama]" type="text" maxlength="100" value="{{ old('categories.'.$category->id_kategori.'.nama', $category->nama) }}" required class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm">
                    </x-field>
                    <x-field :name="'categories.'.$category->id_kategori.'.wajib_dokumen_setelah_hari'" label="Wajib lampiran di atas (hari kerja)" :id="'leave-category-doc-limit-'.$category->id_kategori">
                        <input id="leave-category-doc-limit-{{ $category->id_kategori }}" name="categories[{{ $category->id_kategori }}][wajib_dokumen_setelah_hari]" type="number" min="0" max="365" value="{{ old('categories.'.$category->id_kategori.'.wajib_dokumen_setelah_hari', $category->wajib_dokumen_setelah_hari) }}" class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm" placeholder="Tidak wajib">
                    </x-field>
                    <label class="flex h-10 items-center gap-2 text-xs text-gray-700">
                        <input type="hidden" name="categories[{{ $category->id_kategori }}][potong_kuota]" value="0">
                        <input type="checkbox" name="categories[{{ $category->id_kategori }}][potong_kuota]" value="1" @checked(old('categories.'.$category->id_kategori.'.potong_kuota', $category->potong_kuota)) class="rounded border-gray-300 text-blue-600">
                        Potong kuota cuti
                    </label>
                    <label class="flex h-10 items-center gap-2 text-xs text-gray-700">
                        <input type="hidden" name="categories[{{ $category->id_kategori }}][aktif]" value="0">
                        <input type="checkbox" name="categories[{{ $category->id_kategori }}][aktif]" value="1" @checked(old('categories.'.$category->id_kategori.'.aktif', $category->aktif)) class="rounded border-gray-300 text-blue-600">
                        Aktif
                    </label>
                </div>
            @empty
                <p class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-500">Belum ada kategori.</p>
            @endforelse
        </div>

        <div class="mt-5 grid gap-3 rounded-xl border border-dashed border-gray-300 p-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-field name="new_category.nama" label="Nama kategori baru" :id="'new-category-name-'.$type->id_jenis" class="lg:col-span-2">
                <input id="new-category-name-{{ $type->id_jenis }}" name="new_category[nama]" type="text" maxlength="100" value="{{ old('new_category.nama') }}" class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm" placeholder="Kosongkan jika tidak menambah kategori">
            </x-field>
            <x-field name="new_category.wajib_dokumen_setelah_hari" label="Wajib lampiran di atas (hari kerja)" :id="'new-category-doc-limit-'.$type->id_jenis">
                <input id="new-category-doc-limit-{{ $type->id_jenis }}" name="new_category[wajib_dokumen_setelah_hari]" type="number" min="0" max="365" value="{{ old('new_category.wajib_dokumen_setelah_hari') }}" class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm" placeholder="Tidak wajib">
            </x-field>
            <label class="flex h-10 items-center gap-2 text-xs text-gray-700">
                <input type="hidden" name="new_category[potong_kuota]" value="0">
                <input type="checkbox" name="new_category[potong_kuota]" value="1" @checked(old('new_category.potong_kuota')) class="rounded border-gray-300 text-blue-600">
                Potong kuota cuti
            </label>
        </div>

        <div class="mt-4 flex justify-end">
            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan semua kategori</button>
        </div>
    </form>
</section>
