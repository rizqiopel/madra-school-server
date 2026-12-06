<?php

namespace App\Http\Requests\Master;

use App\Models\AcademicPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var AcademicPeriod|null $period */
        $period = $this->route('academic_period');

        return [
            'tahun_ajaran' => [
                'required',
                'string',
                'max:32',
                Rule::unique('academic_periods', 'tahun_ajaran')
                    ->where('semester', (string) $this->input('semester'))
                    ->ignore($period?->id),
            ],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi (contoh: 2026/2027).',
            'tahun_ajaran.unique' => 'Kombinasi tahun ajaran dan semester tersebut sudah ada.',
            'semester.required' => 'Semester wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
