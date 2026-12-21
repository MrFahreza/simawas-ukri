<?php

namespace Database\Factories;

use App\Models\Kelompok;
use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mahasiswa>
 */
class MahasiswaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kelompok_id' => Kelompok::firstOrCreate(['nama' => 'KIP-K'])->id,
            'npm' => fake()->unique()->numerify('##########'),
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'semester' => fake()->numberBetween(1, 8),
        ];
    }
}
