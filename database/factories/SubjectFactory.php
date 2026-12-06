<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->bothify('MP-###')),
            'nama' => fake()->words(2, true),
            'kelompok' => fake()->randomElement(['Wajib', 'Pilihan', 'Muatan Lokal']),
            'kkm' => 75,
        ];
    }
}
