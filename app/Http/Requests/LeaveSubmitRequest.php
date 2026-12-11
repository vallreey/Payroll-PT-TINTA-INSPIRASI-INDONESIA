<?php

namespace App\Http\Requests;

use App\Models\LeaveSetting;
use App\Models\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pengajuan izin/cuti/sakit oleh karyawan. Aturan bisnis (kuota, tumpang tindih) ada di LeaveService. */
class LeaveSubmitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->employee !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $jenis = (string) $this->input('jenis');
        $type = LeaveType::query()->where('kode', $jenis)->where('aktif', true)->first();
        $categoryOptions = $type?->categories()->active()->pluck('nama')->all() ?? [];
        $categoryRequired = $type?->kategori_wajib ?? false;

        return [
            'jenis' => ['required', 'string', 'max:50', Rule::exists('tbl_jenis_izin_cuti', 'kode')->where('aktif', true)],
            'sub_jenis' => [$categoryRequired ? 'required' : 'nullable', 'string', Rule::in($categoryOptions)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'dokumen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.LeaveSetting::current()->ukuran_dokumen_maks_kb],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Pilih jenis pengajuan.',
            'jenis.exists' => 'Jenis pengajuan tidak dikenal atau sudah dinonaktifkan.',
            'sub_jenis.required' => 'Pilih kategori pengajuan.',
            'sub_jenis.in' => 'Pilihan tidak valid untuk jenis pengajuan ini.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.min' => 'Alasan terlalu singkat.',
            'alasan.max' => 'Alasan maksimal 1000 karakter.',
            'dokumen.mimes' => 'Lampiran harus berformat JPG, PNG, atau PDF.',
            'dokumen.max' => 'Ukuran lampiran terlalu besar.',
            'dokumen.uploaded' => 'Lampiran gagal diunggah.',
        ];
    }
}
