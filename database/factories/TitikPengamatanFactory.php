<?php

namespace Database\Factories;

use App\Models\TitikPengamatan;
use App\Support\GridCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TitikPengamatan>
 */
class TitikPengamatanFactory extends Factory
{
    protected $model = TitikPengamatan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grid = fake()->randomElement(['A', 'B', 'K', 'L']).'-'.fake()->numberBetween(2, 28);

        return [
            'kode' => 'PX'.fake()->unique()->numberBetween(10, 9999),
            'nama' => 'Titik Uji '.fake()->word(),
            'grid' => $grid,
            'fokus' => fake()->sentence(),
            'cakupan_grid' => GridCode::neighborhood($grid),
            'urutan' => 99,
            'aktif' => true,
            'terkonfirmasi' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['aktif' => false]);
    }
}
