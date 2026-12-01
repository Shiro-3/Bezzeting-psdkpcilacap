<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PetaJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageKepegawaian() ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_organisasi_id' => ['required', 'exists:unit_organisasi,id'],
            'kedudukan_peta' => ['nullable', 'string', 'max:150'],
            'nama_jabatan' => ['required', 'string', 'max:180'],
            'kebutuhan' => ['required', 'integer', 'min:0', 'max:9999'],
            'jenis_jabatan' => ['nullable', 'string', 'max:60'],
            'eselon' => ['nullable', 'string', 'max:40'],
            'jabatan_fungsional' => ['nullable', 'string', 'max:150'],
            'jenjang' => ['nullable', 'string', 'max:80'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
