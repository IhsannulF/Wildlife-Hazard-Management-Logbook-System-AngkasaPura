<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris kartu stok. Jumlah bertanda: positif menambah stok, negatif mengurangi.
 */
class MutasiStok extends Model
{
    public const KELUAR = 'keluar';

    public const PENYESUAIAN = 'penyesuaian';

    protected $table = 'mutasi_stok';

    protected $fillable = [
        'alat_id',
        'jenis',
        'jumlah',
        'stok_sesudah',
        'tindakan_pengusiran_id',
        'user_id',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'stok_sesudah' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
