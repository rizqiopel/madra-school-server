<?php

namespace App\Http\Requests\Master;

use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'jurusan' => $this->filled('jurusan') ? trim((string) $this->input('jurusan')) : null,
            'wali_kelas_id' => $this->filled('wali_kelas_id') ? (int) $this->input('wali_kelas_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var SchoolClass|null $schoolClass */
        $schoolClass = $this->route('school_class');

        return [
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'nama' => [
                'required',
                'string',
                'max:64',
                Rule::unique('classes', 'nama')
                    ->where('academic_period_id', $this->input('academic_period_id'))
                    ->ignore($schoolClass?->id),
            ],
            'tingkat' => ['required', 'string', 'max:16'],
            'jurusan' => ['nullable', 'string', 'max:64'],
            'wali_kelas_id' => ['nullable', 'integer', 'exists:teachers,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_period_id.required' => 'Periode akademik wajib dipilih.',
            'nama.required' => 'Nama kelas wajib diisi (contoh: X-IPA-1).',
            'nama.unique' => 'Nama kelas sudah ada pada periode akademik ini.',
            'tingkat.required' => 'Tingkat kelas wajib diisi.',
        ];
    }
}
