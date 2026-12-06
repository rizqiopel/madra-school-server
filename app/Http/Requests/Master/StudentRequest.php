<?php

namespace App\Http\Requests\Master;

use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nisn' => trim((string) $this->input('nisn')),
            'nism' => $this->filled('nism') ? preg_replace('/\s+/', '', (string) $this->input('nism')) : null,
            'nik' => $this->filled('nik') ? preg_replace('/\s+/', '', (string) $this->input('nik')) : null,
            'tempat_lahir' => $this->filled('tempat_lahir') ? trim((string) $this->input('tempat_lahir')) : null,
            'tanggal_lahir' => $this->filled('tanggal_lahir') ? (string) $this->input('tanggal_lahir') : null,
            'agama' => $this->filled('agama') ? trim((string) $this->input('agama')) : 'Islam',
            'alamat' => $this->filled('alamat') ? trim((string) $this->input('alamat')) : null,
            'telepon' => $this->filled('telepon') ? trim((string) $this->input('telepon')) : null,
            'tanggal_masuk' => $this->filled('tanggal_masuk') ? (string) $this->input('tanggal_masuk') : null,
            'status_masuk' => $this->filled('status_masuk') ? trim((string) $this->input('status_masuk')) : 'Baru',
            'status' => $this->input('status') === 'pindah' ? 'mutasi' : $this->input('status'),
            'tanggal_keluar' => $this->filled('tanggal_keluar') ? (string) $this->input('tanggal_keluar') : null,
            'keterangan_keluar' => $this->filled('keterangan_keluar') ? trim((string) $this->input('keterangan_keluar')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Student|null $student */
        $student = $this->route('student');

        return [
            'nisn' => ['required', 'string', 'max:32', Rule::unique('students', 'nisn')->ignore($student?->id)],
            'nism' => ['nullable', 'digits:18', Rule::unique('students', 'nism')->ignore($student?->id)],
            'nik' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'agama' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'tanggal_masuk' => ['nullable', 'date'],
            'status_masuk' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'mutasi', 'nonaktif'])],
            'tanggal_keluar' => ['nullable', 'date'],
            'keterangan_keluar' => ['nullable', 'string', 'max:255'],
            'auto_generate_nism' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nisn.required' => 'NISN wajib diisi.',
            'nisn.unique' => 'NISN sudah terdaftar.',
            'nism.digits' => 'NISM harus terdiri dari tepat 18 digit angka (12 NSM + 2 tahun masuk + 4 nomor urut).',
            'nism.unique' => 'NISM sudah terdaftar pada siswa lain.',
            'nama.required' => 'Nama siswa wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
        ];
    }
}
