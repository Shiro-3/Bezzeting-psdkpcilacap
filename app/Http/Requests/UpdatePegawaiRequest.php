<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageUnitData() ?? false;
    }

    public function rules(): array
    {
        $pegawai = $this->route('pegawai');
        $pegawaiId = is_object($pegawai) ? $pegawai->id : $pegawai;

        return [
            'nip' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z\.\-]+$/', Rule::unique('pegawai', 'nip')->ignore($pegawaiId)],
            'nama_pegawai' => ['required', 'string', 'max:150'],
            'jenis_asn' => ['required', Rule::in(['PNS', 'PPPK'])],
            'status' => ['nullable', 'string', 'max:60'],
            'golongan' => ['nullable', 'string', 'max:30'],
            'pangkat' => ['nullable', 'string', 'max:100'],
            'tmt_pangkat_golongan' => ['nullable', 'date'],
            'jfu_jft' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:20'],
            'pendidikan' => ['nullable', 'string', 'max:50'],
            'jurusan_pendidikan' => ['nullable', 'string', 'max:150'],
            'diklat_pengawas_perikanan' => ['nullable', 'string', 'max:255'],
            'lhkpn' => ['nullable', 'string', 'max:100'],
            'polsus_nomor_sertifikat' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email_aktif' => ['nullable', 'email', 'max:150'],
            'email_kkp' => ['nullable', 'email', 'max:150'],
            'unit_kerja_id' => ['nullable', 'exists:unit_kerja,id'],
            'jabatan_id' => ['nullable', 'exists:jabatan,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'keterangan_penempatan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
