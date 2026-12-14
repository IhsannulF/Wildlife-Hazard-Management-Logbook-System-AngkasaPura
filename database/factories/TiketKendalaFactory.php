<?php

namespace Database\Factories;

use App\Models\TiketKendala;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TiketKendala>
 */
class TiketKendalaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'judul' => fake()->sentence(4),
            'deskripsi' => fake()->paragraph(),
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn (): array => [
            'status' => 'selesai',
            'tanggapan' => 'Sudah diperbaiki.',
            'selesai_pada' => now(),
        ]);
    }
}
