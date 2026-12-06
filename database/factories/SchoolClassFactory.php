<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    protected $model = SchoolClass::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tingkat = fake()->randomElement(['X', 'XI', 'XII']);
        $jurusan = fake()->randomElement(['IPA', 'IPS', 'Umum']);

        return [
            'academic_period_id' => AcademicPeriod::factory(),
            'nama' => "{$tingkat}-{$jurusan}-".fake()->unique()->numberBetween(1, 99),
            'tingkat' => $tingkat,
            'jurusan' => $jurusan,
            'wali_kelas_id' => null,
        ];
    }
}
