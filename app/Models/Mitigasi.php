<?php

namespace App\Models;

use Database\Factories\MitigasiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Catatan mitigasi habitat/lingkungan per grid atau titik pengamatan (PRD v2.1 FR-7.1).
 *
 * @property Carbon $tanggal
 * @property list<string> $cakupan_grid
 */
class Mitigasi extends Model
{
    /** @use HasFactory<MitigasiFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const JENIS = [
        'habitat' => 'Pengelolaan habitat',
        'pembersihan' => 'Pembersihan',
        'drainase' => 'Drainase / kolam',
        'perimeter' => 'Pagar / perimeter',
        'lainnya' => 'Lainnya',
    ];

    /**
     * @var array<string, string>
     */
    public const HASIL = [
        'selesai' => 'Selesai',
        'sebagian' => 'Sebagian',
        'belum_berhasil' => 'Belum berhasil',
    ];

    public const HASIL_SELESAI = 'selesai';

    protected $table = 'mitigasi';

    protected $fillable = [
        'tanggal',
        'titik_pengamatan_id',
        'cakupan_grid',
        'jenis',
        'petugas',
        'hasil',
        'keterangan',
        'foto_sebelum',
        'foto_sesudah',
        'laporan_id',
        'dicatat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'cakupan_grid' => 'array',
        ];
    }

    public function titikPengamatan(): BelongsTo
    {
        return $this->belongsTo(TitikPengamatan::class);
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /**
     * Sebutan lokasi: titik pengamatan bila dipilih, selain itu daftar grid.
     */
    public function lokasi(): string
    {
        return $this->titikPengamatan
            ? $this->titikPengamatan->kode.' · '.$this->titikPengamatan->nama
            : 'Grid '.implode(', ', $this->cakupan_grid);
    }
}
