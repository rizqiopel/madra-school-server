<?php

namespace App\Http\Requests\Master;

use App\Models\SchoolProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nsm' => $this->filled('nsm') ? preg_replace('/\s+/', '', (string) $this->input('nsm')) : null,
            'npsn' => trim((string) $this->input('npsn')),
            'headmaster_teacher_id' => $this->filled('headmaster_teacher_id') ? (int) $this->input('headmaster_teacher_id') : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currentId = SchoolProfile::current()?->id;

        return [
            'nama_sekolah' => ['required', 'string', 'max:200'],
            'nsm' => ['nullable', 'digits:12', Rule::unique('school_profiles', 'nsm')->ignore($currentId)],
            'npsn' => ['required', 'string', 'max:32', Rule::unique('school_profiles', 'npsn')->ignore($currentId)],
            'jenjang' => ['required', Rule::in(['RA', 'MI', 'MTs', 'MA', 'MAK'])],
            'akreditasi' => ['nullable', Rule::in(['A', 'B', 'C', 'Belum Terakreditasi'])],
            'status_madrasah' => ['required', Rule::in(['Negeri', 'Swasta'])],
            'nama_kepala_madrasah' => ['nullable', 'string', 'max:150'],
            'headmaster_teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:150'],
            'timezone' => ['required', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_sekolah.required' => 'Nama madrasah / sekolah wajib diisi.',
            'nsm.digits' => 'NSM harus terdiri dari tepat 12 digit angka.',
            'nsm.unique' => 'NSM sudah terdaftar.',
            'npsn.required' => 'NPSN wajib diisi.',
            'logo.image' => 'Logo harus berupa file gambar (PNG/JPG/WebP).',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }
}
