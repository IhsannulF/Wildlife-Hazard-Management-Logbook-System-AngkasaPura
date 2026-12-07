<?php

namespace App\Models;

use Database\Factories\TitikPengamatanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Titik pengamatan P1–P9 (PRD v2.1 FR-3.1): grid pos pengamatan dan grid yang dipantau dari titik itu.
 *
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property string $grid
 * @property string|null $fokus
 * @property list<string> $cakupan_grid
 * @property int $urutan
 * @property bool $aktif
 * @property bool $terkonfirmasi
 */
class TitikPengamatan extends Model
{
    /** @use HasFactory<TitikPengamatanFactory> */
    use HasFactory;

    protected $table = 'titik_pengamatan';

    protected $fillable = [
        'kode',
        'nama',
        'grid',
        'fokus',
        'cakupan_grid',
        'urutan',
        'aktif',
        'terkonfirmasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cakupan_grid' => 'array',
            'urutan' => 'integer',
            'aktif' => 'boolean',
            'terkonfirmasi' => 'boolean',
        ];
    }

    /**
     * @param  Builder<TitikPengamatan>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'titik_pengamatan_id');
    }

    public function covers(string $grid): bool
    {
        return in_array($grid, $this->cakupan_grid ?? [], true);
    }
}
