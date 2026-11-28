<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Penolakan izin/cuti wajib disertai alasan (desain: "Masukkan alasan penolakan Anda"). */
class LeaveRejectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isApprover() ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['catatan' => ['required', 'string', 'min:3', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
            'catatan.min' => 'Alasan penolakan terlalu singkat.',
            'catatan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }
}
