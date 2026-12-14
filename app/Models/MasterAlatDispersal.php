<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterAlatDispersal extends Model
{
    /**
     * @var list<string>
     */
    public const KATEGORI = ['Akustik', 'Piroteknik', 'Optik', 'Fisik', 'Lainnya'];

    protected $table = 'master_alat_dispersal';

    protected $fillable = [
        'nama_alat',
        'kategori',
        'satuan',
        'stok_tersedia',
        'kelola_stok',
        'stok_minimum',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok_tersedia' => 'integer',
            'kelola_stok' => 'boolean',
            'stok_minimum' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @param  Builder<MasterAlatDispersal>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function perluRestok(): bool
    {
        return $this->kelola_stok && $this->stok_tersedia < $this->stok_minimum;
    }

    public function tindakanPengusiran(): HasMany
    {
        return $this->hasMany(TindakanPengusiran::class, 'alat_id');
    }
}
