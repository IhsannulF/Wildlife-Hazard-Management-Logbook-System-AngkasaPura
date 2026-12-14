<?php

use App\Support\AirportGridGeometry;
use App\Support\GridCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Titik threshold yang dulu diletakkan menurut runway kolom 5–25: kode => [grid lama, grid terkalibrasi].
     */
    private const THRESHOLD_POINTS = [
        'P1' => ['G-5', 'G-8'],
        'P4' => ['G-25', 'G-22'],
    ];

    /**
     * Kalibrasi gridmap (sel 200 m, runway kolom 8–22): hitung ulang atribut sel dan pindahkan P1/P4
     * ke threshold sebenarnya. Cakupan lama dipertahankan karena kini berada di kerucut approach.
     * Titik yang sudah diubah atau dikonfirmasi admin dibiarkan.
     */
    public function up(): void
    {
        foreach (AirportGridGeometry::cells() as $cell) {
            DB::table('grid_cell')
                ->where('grid', $cell['grid'])
                ->where('terkalibrasi', false)
                ->update([...$cell, 'updated_at' => now()]);
        }

        foreach (self::THRESHOLD_POINTS as $code => [$from, $to]) {
            $this->movePoint($code, $from, $to, [...GridCode::neighborhood($from), ...GridCode::neighborhood($to)]);
        }
    }

    /**
     * Atribut sel mengikuti config, jadi setelah config dikembalikan jalankan `php artisan grid:sinkron-geometri`.
     */
    public function down(): void
    {
        foreach (self::THRESHOLD_POINTS as $code => [$from, $to]) {
            $this->movePoint($code, $to, $from, GridCode::neighborhood($from));
        }
    }

    /**
     * @param  list<string>  $coverage
     */
    private function movePoint(string $code, string $from, string $to, array $coverage): void
    {
        DB::table('titik_pengamatan')
            ->where('kode', $code)
            ->where('grid', $from)
            ->where('terkonfirmasi', false)
            ->whereJsonContains('cakupan_grid', GridCode::neighborhood($from))
            ->update([
                'grid' => $to,
                'cakupan_grid' => json_encode($coverage),
                'updated_at' => now(),
            ]);
    }
};
