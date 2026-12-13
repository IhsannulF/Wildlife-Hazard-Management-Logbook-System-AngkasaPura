<?php

namespace App\Models;

use App\Support\RiskLevel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property \Illuminate\Support\Carbon|null $tanggal
 * @property \Illuminate\Support\Carbon|null $validated_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Laporan extends Model
{
    use HasFactory;

    protected $table = 'laporan';

    protected $fillable = [
        'user_id',
        'no_laporan',
        'nama_petugas',
        'tanggal',
        'jam',
        'kondisi_cuaca',
        'cuaca_suhu_c',
        'cuaca_kelembapan_persen',
        'cuaca_angin_kmh',
        'cuaca_kode',
        'unit_kerja',
        'area_inspeksi',
        'tanda_tangan',
        'grid_lokasi',
        'titik_pengamatan_id',
        'gps_lat',
        'gps_lng',
        'risk_score',
        'risk_level',
        'risk_matrix',
        'risk_detail',
        'ciri_ukuran',
        'kondisi_apron',
        'aktivitas_satwa',
        'tindak_lanjut',
        'detail_pengusiran',
        'status',
        'validated_by',
        'validated_at',
        'validator_signature',
        'extra_data',
        'offline_sync_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'validated_at' => 'datetime',
            'risk_score' => 'integer',
            'risk_detail' => 'array',
            'cuaca_suhu_c' => 'float',
            'cuaca_angin_kmh' => 'float',
            'gps_lat' => 'float',
            'gps_lng' => 'float',
            'extra_data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Laporan $laporan): void {
            if (empty($laporan->no_laporan)) {
                $tanggalStr = null;
                if (! empty($laporan->tanggal)) {
                    $tanggalStr = $laporan->tanggal instanceof Carbon
                        ? $laporan->tanggal->format('Y-m-d')
                        : (string) $laporan->tanggal;
                }

                $generatedNo = static::generateNoLaporan(
                    $laporan->unit_kerja ?? 'AMC',
                    $tanggalStr,
                    $laporan->id
                );

                $laporan->forceFill(['no_laporan' => $generatedNo])->saveQuietly();
            }
        });
    }

    public static function generateNoLaporan(string $unitKerja, ?string $tanggal = null, ?int $id = null): string
    {
        $unit = strtoupper(trim($unitKerja ?: 'AMC'));
        $unitCode = 'AMC';
        if (str_contains($unit, 'RESCUE') || str_contains($unit, 'ARFF') || str_contains($unit, 'PK')) {
            $unitCode = 'ARFF';
        } elseif (str_contains($unit, 'SEC') || str_contains($unit, 'AVSEC')) {
            $unitCode = 'AVSEC';
        } elseif (str_contains($unit, 'SMS') || str_contains($unit, 'SAFETY')) {
            $unitCode = 'SMS';
        } elseif (str_contains($unit, 'APRON') || str_contains($unit, 'AMC')) {
            $unitCode = 'AMC';
        }

        $date = ! empty($tanggal) ? Carbon::parse($tanggal) : Carbon::now();
        $bulan = $date->format('m');
        $tahun = $date->format('Y');

        if (! $id) {
            $lastId = (int) (static::max('id') ?? 0) + 1;
        } else {
            $lastId = $id;
        }

        return sprintf('BA-WHMS/%s/%s/%s/%04d', $unitCode, $bulan, $tahun, $lastId);
    }

    /**
     * Jam pengamatan (WIB); laporan lama tanpa jam memakai waktu input yang dikonversi dari UTC.
     */
    public function observationTime(string $format = 'H:i'): ?string
    {
        if (! empty($this->jam)) {
            return Carbon::parse($this->jam)->format($format);
        }

        return $this->created_at?->copy()->timezone(config('whms_risk.zona_waktu'))->format($format);
    }

    /**
     * Urutan antrean verifikasi: belum ditangani, kelas risiko resmi, lokasi (runway dan jalur approach,
     * taxiway/apron, lalu area lain), jumlah ekor, skor, dan tanggal terbaru. Skor WHMP menilai spesies saja,
     * jadi lokasi dan jumlah ekor membedakan laporan di dalam kelas yang sama.
     */
    public function scopeOrderByHandlingPriority(Builder $query): void
    {
        $nearestZone = DetailSatwa::query()
            ->join('grid_cell', 'grid_cell.grid', '=', DB::raw("REPLACE(detail_satwa.grid, '-0', '-')"))
            ->whereColumn('detail_satwa.laporan_id', 'laporan.id')
            ->selectRaw("MIN(CASE WHEN grid_cell.zona = 'runway' OR grid_cell.di_approach = 1 THEN 1 WHEN grid_cell.zona IN ('taxiway', 'apron') THEN 2 ELSE 3 END)")
            ->toSql();

        $query
            ->orderByRaw("CASE WHEN status = 'belum' OR status IS NULL THEN 0 ELSE 1 END")
            ->orderByRaw(RiskLevel::prioritySql())
            ->orderByRaw("COALESCE(({$nearestZone}), CASE WHEN area_inspeksi LIKE '%runway%' THEN 1 ELSE 3 END)")
            ->orderByDesc(
                DetailSatwa::query()->selectRaw('COALESCE(SUM(jumlah), 0)')->whereColumn('detail_satwa.laporan_id', 'laporan.id')
            )
            ->orderByDesc('risk_score')
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    /**
     * Kelas dan skor risiko siap tampil, mis. "Moderate to High (17/25)".
     */
    public function riskText(): string
    {
        return sprintf('%s (%d/%d)', RiskLevel::label($this->risk_level), $this->risk_score ?: 1, RiskLevel::maxScore($this->risk_level));
    }

    /**
     * @return array{text: string, badge_class: string, matrix: string, high_priority: bool}
     */
    public function riskDisplay(): array
    {
        return [
            'text' => $this->riskText(),
            'badge_class' => RiskLevel::badgeClass($this->risk_level),
            'matrix' => RiskLevel::matrixName($this->risk_level),
            'high_priority' => RiskLevel::isHighPriority($this->risk_level),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function titikPengamatan(): BelongsTo
    {
        return $this->belongsTo(TitikPengamatan::class, 'titik_pengamatan_id');
    }

    /**
     * Tandai Berita Acara sebagai tervalidasi oleh Safety Manager / Admin
     * dan simpan snapshot spesimen tanda tangan pada saat pengesahan.
     */
    public function markAsValidated(User $validator, ?string $signature = null): void
    {
        $resolvedSignature = ! empty($signature)
            ? $signature
            : (! empty($validator->tanda_tangan) ? $validator->tanda_tangan : $this->validator_signature);

        $this->status = 'sudah';
        $this->validated_by = $validator->id;
        $this->validated_at = $this->validated_at ?? now();
        $this->validator_signature = $resolvedSignature;
    }

    /**
     * Kembalikan status Berita Acara ke belum ditangani dan bersihkan metadata validasi.
     */
    public function resetValidation(): void
    {
        $this->status = 'belum';
        $this->validated_by = null;
        $this->validated_at = null;
        $this->validator_signature = null;
    }

    public function detailSatwa(): HasMany
    {
        return $this->hasMany(DetailSatwa::class, 'laporan_id');
    }

    public function fotoLaporan(): HasMany
    {
        return $this->hasMany(FotoLaporan::class, 'laporan_id');
    }

    public function tanggapan(): HasMany
    {
        return $this->hasMany(Tanggapan::class, 'laporan_id')->latest();
    }

    public function tindakanPengusiran(): HasMany
    {
        return $this->hasMany(TindakanPengusiran::class, 'laporan_id');
    }

    public function getFotoExtraAttribute(): array
    {
        return $this->fotoLaporan()
            ->where('tipe', 'extra')
            ->pluck('nama_file')
            ->map(fn ($file) => 'storage/uploads/extra/'.$file)
            ->toArray();
    }
}
