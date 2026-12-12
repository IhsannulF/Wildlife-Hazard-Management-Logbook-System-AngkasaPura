<?php

namespace Database\Factories;

use App\Models\Attractor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attractor>
 */
class AttractorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Attractor '.fake()->unique()->numberBetween(1000, 99999),
            'jenis' => fake()->randomElement(array_keys(Attractor::JENIS)),
            'cakupan_grid' => ['F-10'],
        ];
    }

    /**
     * Attractor dengan satu periode aktif; tanpa `$until` berarti masih aktif.
     */
    public function aktif(string $since, ?string $until = null): static
    {
        return $this->afterCreating(function (Attractor $attractor) use ($since, $until): void {
            $attractor->periode()->create(['aktif_sejak' => $since, 'nonaktif_sejak' => $until]);
        });
    }
}
