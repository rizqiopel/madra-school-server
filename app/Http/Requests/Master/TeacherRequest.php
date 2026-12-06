<?php

namespace App\Http\Requests\Master;

use App\Models\Teacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nip' => $this->filled('nip') ? trim((string) $this->input('nip')) : null,
            'nuptk' => $this->filled('nuptk') ? trim((string) $this->input('nuptk')) : null,
            'nik' => $this->filled('nik') ? preg_replace('/\D+/', '', (string) $this->input('nik')) : null,
            'jenis_kelamin' => $this->filled('jenis_kelamin') ? (string) $this->input('jenis_kelamin') : null,
            'tempat_lahir' => $this->filled('tempat_lahir') ? trim((string) $this->input('tempat_lahir')) : null,
            'tanggal_lahir' => $this->filled('tanggal_lahir') ? (string) $this->input('tanggal_lahir') : null,
            'tanggal_mulai_tugas' => $this->filled('tanggal_mulai_tugas') ? (string) $this->input('tanggal_mulai_tugas') : null,
            'telepon' => $this->filled('telepon') ? trim((string) $this->input('telepon')) : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'jenis_kepegawaian' => $this->filled('jenis_kepegawaian') ? trim((string) $this->input('jenis_kepegawaian')) : null,
            'kategori_gtk' => $this->filled('kategori_gtk') ? trim((string) $this->input('kategori_gtk')) : 'guru',
            'jabatan' => $this->filled('jabatan') ? trim((string) $this->input('jabatan')) : null,
            'pendidikan' => $this->filled('pendidikan') ? trim((string) $this->input('pendidikan')) : null,
            'alamat' => $this->filled('alamat') ? trim((string) $this->input('alamat')) : null,
            'tanggal_keluar' => $this->filled('tanggal_keluar') ? (string) $this->input('tanggal_keluar') : null,
            'keterangan_keluar' => $this->filled('keterangan_keluar') ? trim((string) $this->input('keterangan_keluar')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Teacher|null $teacher */
        $teacher = $this->route('teacher');

        return [
            'nip' => ['nullable', 'string', 'max:32', Rule::unique('teachers', 'nip')->ignore($teacher?->id)],
            'nuptk' => ['nullable', 'string', 'max:32', Rule::unique('teachers', 'nuptk')->ignore($teacher?->id)],
            'nik' => ['nullable', 'digits:16', Rule::unique('teachers', 'nik')->ignore($teacher?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'tanggal_mulai_tugas' => ['nullable', 'date', 'before_or_equal:today'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:150'],
            'jenis_kepegawaian' => ['nullable', 'string', 'max:50'],
            'kategori_gtk' => ['required', Rule::in(['guru', 'tenaga_kependidikan'])],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'pendidikan' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['aktif', 'pensiun', 'mutasi', 'nonaktif'])],
            'tanggal_keluar' => ['nullable', 'date'],
            'keterangan_keluar' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nip.unique' => 'NIP sudah terdaftar.',
            'nuptk.unique' => 'NUPTK sudah terdaftar.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'nama.required' => 'Nama guru/pegawai wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'tanggal_mulai_tugas.before_or_equal' => 'Tanggal mulai tugas tidak boleh di masa depan.',
        ];
    }
}
