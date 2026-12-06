<?php

namespace App\Http\Requests\Master;

use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kode')) {
            $this->merge([
                'kode' => strtoupper(trim((string) $this->input('kode'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Subject|null $subject */
        $subject = $this->route('subject');

        return [
            'kode' => ['required', 'string', 'max:32', Rule::unique('subjects', 'kode')->ignore($subject?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'kelompok' => ['nullable', 'string', 'max:64'],
            'kkm' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode mata pelajaran wajib diisi.',
            'kode.unique' => 'Kode mata pelajaran sudah digunakan.',
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
            'kkm.required' => 'KKM wajib diisi.',
            'kkm.min' => 'KKM minimal 0.',
            'kkm.max' => 'KKM maksimal 100.',
        ];
    }
}
