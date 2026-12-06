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
            'telepon' => $this->filled('telepon') ? trim((string) $this->input('telepon')) : null,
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
            'nama' => ['required', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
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
            'nama.required' => 'Nama guru wajib diisi.',
        ];
    }
}
