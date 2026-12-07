<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTitikPengamatanRequest;
use App\Models\TitikPengamatan;
use Illuminate\Http\RedirectResponse;

/**
 * Admin menyesuaikan grid, cakupan, dan status titik pengamatan P1–P9 (PRD v2.1 FR-3.1).
 */
class TitikPengamatanController extends Controller
{
    public function update(UpdateTitikPengamatanRequest $request, TitikPengamatan $titikPengamatan): RedirectResponse
    {
        $attributes = $request->validated();

        // Grid pos pengamatan selalu termasuk cakupannya sendiri.
        $attributes['cakupan_grid'] = array_values(array_unique([$attributes['grid'], ...$attributes['cakupan_grid']]));

        $titikPengamatan->update($attributes);

        return redirect()
            ->route('admin.verifikasi.master-titik')
            ->with('success', "Titik {$titikPengamatan->kode} diperbarui.");
    }
}
