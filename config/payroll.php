<?php

/**
 * Default awal aturan penggajian dan izin/cuti. Kebijakan izin/cuti dikelola di basis data setelah migrasi.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Hari libur nasional / cuti bersama
    |--------------------------------------------------------------------------
    | Daftar tanggal "YYYY-MM-DD". Hari ini TIDAK dihitung sebagai hari kerja untuk potongan absensi
    | dan untuk menghitung total hari izin/cuti. WAJIB diisi tiap tahun dari SKB 3 Menteri;
    | bila kosong, hari libur nasional tanpa absensi dianggap alpha dan gaji dipotong.
    */
    'holidays' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYROLL_HOLIDAYS', ''))))),

    /*
    |--------------------------------------------------------------------------
    | Komponen gaji
    |--------------------------------------------------------------------------
    | tunjangan_tetap : nominal tunjangan per bulan untuk semua karyawan (rupiah).
    | pph21_rate / bpjs_tk_rate / bpjs_kes_rate : persentase dari gaji pokok (bukan tarif resmi!).
    |   Bawaan 0 sehingga slip menampilkan 0 sampai tarif sesuai regulasi terbaru diisi.
    */
    'tunjangan_tetap' => (float) env('PAYROLL_TUNJANGAN_TETAP', 0),
    'pph21_rate' => (float) env('PAYROLL_PPH21_RATE', 0),
    'bpjs_tk_rate' => (float) env('PAYROLL_BPJS_TK_RATE', 0),
    'bpjs_kes_rate' => (float) env('PAYROLL_BPJS_KES_RATE', 0),

    // Jenis izin/cuti yang ikut memotong gaji seperti alpha. Bawaan: tidak ada (izin/cuti/sakit disetujui tidak dipotong).
    'deduct_leave_types' => array_values(array_filter(explode(',', (string) env('PAYROLL_DEDUCT_LEAVE_TYPES', '')))),

    // Jumlah baris per halaman pada tabel penggajian.
    'per_page' => 10,

    /*
    |--------------------------------------------------------------------------
    | Izin & Cuti
    |--------------------------------------------------------------------------
    | Nilai pada bagian leave menjadi nilai awal yang dimigrasikan ke database.
    */
    'leave' => [
        // Pilihan sub-jenis per jenis pengajuan.
        'sub_jenis' => [
            'cuti' => ['Cuti Tahunan', 'Cuti Menikah', 'Cuti Melahirkan', 'Cuti Duka'],
            'izin' => ['Izin Keperluan Pribadi', 'Izin Keperluan Keluarga', 'Izin Lainnya'],
            'sakit' => ['Sakit'],
        ],

        // Hanya sub-jenis ini yang memotong tbl_karyawan.sisa_cuti saat disetujui.
        'potong_kuota' => ['Cuti Tahunan'],

        // Pengajuan boleh berlaku surut paling jauh sekian hari ke belakang.
        'backdate_days' => (int) env('LEAVE_BACKDATE_DAYS', 7),

        // Rentang maksimal satu pengajuan (hari kalender).
        'max_span_days' => (int) env('LEAVE_MAX_SPAN_DAYS', 90),

        // Sakit lebih dari sekian hari kerja wajib melampirkan dokumen (surat dokter).
        'sick_document_after_days' => (int) env('LEAVE_SICK_DOC_AFTER_DAYS', 1),

        // Lampiran: batas ukuran (KB).
        'document_max_kb' => (int) env('LEAVE_DOCUMENT_MAX_KB', 4096),

        'per_page' => 10,
    ],
];
