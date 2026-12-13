<?php

namespace Database\Seeders;

use App\Models\Laporan;
use App\Services\Risk\WhmpRiskMatrixService;
use Illuminate\Database\Seeder;

/**
 * Nilai ulang laporan bermatriks lama dengan matriks WHMP. Berita Acara yang sudah divalidasi tidak diubah.
 */
class RiskScoreBackfillSeeder extends Seeder
{
    public function run(): void
    {
        $riskService = app(WhmpRiskMatrixService::class);

        Laporan::query()
            ->with('detailSatwa')
            ->whereNull('risk_matrix')
            ->whereNull('validated_at')
            ->lazyById()
            ->each(fn (Laporan $laporan): bool => $laporan->update(
                $riskService->reportAttributes($laporan->detailSatwa->pluck('nama_satwa')->all(), $laporan->tanggal)
            ));
    }
}
