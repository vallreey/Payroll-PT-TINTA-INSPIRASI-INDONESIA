<?php

namespace App\Http\Requests;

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
        $subOptions = config("payroll.leave.sub_jenis.{$jenis}", []);

        return [
            'jenis' => ['required', 'in:izin,cuti,sakit'],
            'sub_jenis' => [$jenis === 'cuti' ? 'required' : 'nullable', 'string', Rule::in($subOptions)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'dokumen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('payroll.leave.document_max_kb', 4096)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Pilih jenis pengajuan.',
            'jenis.in' => 'Jenis pengajuan tidak dikenal.',
            'sub_jenis.required' => 'Pilih jenis cuti.',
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
