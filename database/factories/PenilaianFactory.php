<?php

namespace Database\Factories;

use App\Models\Mahasiswa;
use App\Models\Penilaian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penilaian>
 */
class PenilaianFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mahasiswa_id' => Mahasiswa::factory(),
            'jabatan_struktur' => fake()->numberBetween(0, 5),
            'keterlibatan_program_kerja' => fake()->numberBetween(0, 5),
            'penilaian_kinerja' => fake()->numberBetween(0, 5),
            'keikutsertaan_lomba' => fake()->numberBetween(0, 5),
            'keaktifan_organisasi' => fake()->randomFloat(2, 0, 5),
            'ipk' => fake()->randomFloat(2, 0, 4),
            'persentase_kehadiran' => fake()->randomFloat(2, 0, 1),
        ];
    }
}
