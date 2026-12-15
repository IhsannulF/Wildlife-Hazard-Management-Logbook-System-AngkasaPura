<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisSatwa;
use App\Services\Risk\WhatIfSimulationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman simulasi What-If indeks risiko satwa (silabus SIE); hanya admin, tanpa menyimpan data.
 */
class SimulasiRisikoController extends Controller
{
    public function __invoke(Request $request, WhatIfSimulationService $simulation): View
    {
        $speciesNames = JenisSatwa::query()->orderBy('nama')->pluck('nama');

        $input = $request->validate([
            'satwa' => ['nullable', 'string', Rule::in($speciesNames->all())],
            'massa' => ['nullable', 'integer', Rule::in(array_keys(WhatIfSimulationService::MASS_OPTIONS))],
            'kawanan' => ['nullable', 'integer', Rule::in(array_keys(WhatIfSimulationService::FLOCK_OPTIONS))],
            'tunda_minggu' => ['nullable', 'integer', 'min:0', 'max:'.WhatIfSimulationService::maxDelayWeeks()],
        ], [
            'satwa.in' => 'Jenis satwa tidak ada di katalog.',
            'massa.in' => 'Nilai massa tubuh tidak dikenal.',
            'kawanan.in' => 'Nilai ukuran kawanan tidak dikenal.',
            'tunda_minggu.max' => 'Penundaan maksimal :max minggu.',
        ]);

        $scenario = [
            'satwa' => $input['satwa'] ?? $speciesNames->first(),
            'massa' => isset($input['massa']) ? (int) $input['massa'] : null,
            'kawanan' => isset($input['kawanan']) ? (int) $input['kawanan'] : null,
            'tunda_minggu' => (int) ($input['tunda_minggu'] ?? 0),
        ];

        return view('admin.simulasi-risiko.index', [
            'speciesNames' => $speciesNames,
            'input' => $scenario,
            'hasil' => $scenario['satwa'] === null
                ? null
                : $simulation->simulate($scenario['satwa'], $scenario['massa'], $scenario['kawanan'], $scenario['tunda_minggu']),
        ]);
    }
}
