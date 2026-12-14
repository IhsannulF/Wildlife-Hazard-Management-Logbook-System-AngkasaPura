<?php

namespace Database\Factories;

use App\Models\Mitigasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mitigasi>
 */
class MitigasiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => '2031-03-10',
            'cakupan_grid' => ['K-10'],
            'jenis' => fake()->randomElement(array_keys(Mitigasi::JENIS)),
            'petugas' => fake()->name(),
            'hasil' => Mitigasi::HASIL_SELESAI,
        ];
    }
}
