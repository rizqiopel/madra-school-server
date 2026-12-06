<?php

namespace Database\Factories;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'nip' => fake()->unique()->numerify('198#########00####'),
            'nuptk' => fake()->unique()->numerify('################'),
            'nama' => fake()->name(),
            'telepon' => fake()->numerify('08##########'),
            'foto_path' => null,
            'status' => 'aktif',
        ];
    }
}
