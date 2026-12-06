<?php

namespace App\Http\Requests\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nsm')) {
            $this->merge([
                'nsm' => $this->filled('nsm') ? preg_replace('/\s+/', '', (string) $this->input('nsm')) : null,
            ]);
        }

        if ($this->has('admin_username')) {
            $this->merge([
                'admin_username' => Str::lower(trim((string) $this->input('admin_username'))),
            ]);
        }

        if ($this->filled('admin_email')) {
            $this->merge([
                'admin_email' => Str::lower(trim((string) $this->input('admin_email'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_sekolah' => ['required', 'string', 'max:200'],
            'nsm' => ['nullable', 'digits:12', Rule::unique('school_profiles', 'nsm')],
            'npsn' => ['required', 'string', 'max:32', Rule::unique('school_profiles', 'npsn')],
            'jenjang' => ['required', Rule::in(['RA', 'MI', 'MTs', 'MA', 'MAK'])],
            'akreditasi' => ['nullable', Rule::in(['A', 'B', 'C', 'Belum Terakreditasi'])],
            'status_madrasah' => ['nullable', Rule::in(['Negeri', 'Swasta'])],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'timezone' => ['required', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:50', Rule::unique('users', 'username')],
            'admin_email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'npsn.required' => 'NPSN wajib diisi.',
            'npsn.unique' => 'NPSN sudah terdaftar.',
            'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
            'timezone.required' => 'Zona waktu wajib dipilih.',
            'admin_name.required' => 'Nama lengkap admin wajib diisi.',
            'admin_username.required' => 'Username admin wajib diisi.',
            'admin_username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'admin_username.min' => 'Username minimal 3 karakter.',
            'admin_username.unique' => 'Username sudah digunakan.',
            'admin_password.required' => 'Kata sandi wajib diisi.',
            'admin_password.min' => 'Kata sandi minimal 8 karakter.',
            'admin_password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'logo.image' => 'Logo harus berupa gambar (PNG/JPG/WebP).',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }
}
