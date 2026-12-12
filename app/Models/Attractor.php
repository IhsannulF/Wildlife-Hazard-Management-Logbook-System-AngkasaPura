<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AttractorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Sumber daya tarik satwa di gridmap (PRD v2.1 FR-8.1).
 *
 * @property list<string> $cakupan_grid
 * @property AttractorPeriode|null $periodeTerakhir
 */
class Attractor extends Model
{
    /** @use HasFactory<AttractorFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const JENIS = [
        'wetland' => 'Lahan basah / kolam',
        'tambak' => 'Tambak',
        'rumput' => 'Padang rumput',
        'sawah' => 'Sawah',
        'sampah' => 'Tempat sampah',
        'pohon' => 'Pohon / semak',
    ];

    protected $table = 'attractor';

    protected $fillable = [
        'nama',
        'jenis',
        'cakupan_grid',
        'keterangan',
        'foto',
        'dicatat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cakupan_grid' => 'array',
        ];
    }

    public function periode(): HasMany
    {
        return $this->hasMany(AttractorPeriode::class);
    }

    public function periodeTerakhir(): HasOne
    {
        return $this->hasOne(AttractorPeriode::class)->latestOfMany();
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /**
     * Attractor yang aktif setidaknya satu hari dalam rentang tanggal (inklusif).
     *
     * @param  Builder<Attractor>  $query
     */
    public function scopeAktifAntara(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereHas('periode', fn (Builder $period) => $period
            ->whereDate('aktif_sejak', '<=', $to->toDateString())
            ->where(fn (Builder $end) => $end
                ->whereNull('nonaktif_sejak')
                ->orWhere(fn (Builder $closed) => $closed
                    ->whereDate('nonaktif_sejak', '>', $from->toDateString())
                    ->whereColumn('nonaktif_sejak', '>', 'aktif_sejak'))));
    }

    public function sedangAktif(): bool
    {
        return $this->periodeTerakhir !== null && $this->periodeTerakhir->nonaktif_sejak === null;
    }
}
