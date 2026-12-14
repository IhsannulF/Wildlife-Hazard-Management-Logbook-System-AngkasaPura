<?php

namespace App\Services\Stok;

use App\Models\MasterAlatDispersal;
use App\Models\MutasiStok;
use App\Models\TindakanPengusiran;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya jalur perubahan stok, agar angka stok selalu cocok dengan kartu stok.
 */
class StokService
{
    /**
     * Kurangi stok untuk tindakan yang sudah terjadi. Stok boleh menjadi minus (selisih), tidak pernah ditolak.
     */
    public function catatPemakaian(TindakanPengusiran $tindakan): void
    {
        DB::transaction(function () use ($tindakan): void {
            $alat = $this->lock($tindakan->alat_id);

            if ($alat->kelola_stok) {
                $this->simpan($alat, MutasiStok::KELUAR, -$tindakan->jumlah_digunakan, $tindakan->user_id, 'Pengusiran di grid '.$tindakan->grid, $tindakan->id);
            }
        });
    }

    /**
     * Samakan stok dengan hasil hitung fisik. Mengembalikan null bila angkanya sudah sama.
     */
    public function sesuaikan(int $alatId, int $stokFisik, int $userId, string $keterangan): ?MutasiStok
    {
        return DB::transaction(function () use ($alatId, $stokFisik, $userId, $keterangan): ?MutasiStok {
            $alat = $this->lock($alatId);
            $selisih = $stokFisik - $alat->stok_tersedia;

            if ($selisih === 0) {
                return null;
            }

            return $this->simpan($alat, MutasiStok::PENYESUAIAN, $selisih, $userId, $keterangan);
        });
    }

    private function lock(int $alatId): MasterAlatDispersal
    {
        return MasterAlatDispersal::query()->lockForUpdate()->findOrFail($alatId);
    }

    private function simpan(MasterAlatDispersal $alat, string $jenis, int $jumlah, ?int $userId, string $keterangan, ?int $tindakanId = null): MutasiStok
    {
        $alat->update(['stok_tersedia' => $alat->stok_tersedia + $jumlah]);

        return MutasiStok::create([
            'alat_id' => $alat->id,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'stok_sesudah' => $alat->stok_tersedia,
            'tindakan_pengusiran_id' => $tindakanId,
            'user_id' => $userId,
            'keterangan' => $keterangan,
        ]);
    }
}
