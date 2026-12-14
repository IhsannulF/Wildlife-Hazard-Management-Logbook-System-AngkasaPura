<?php

namespace App\Models;

use Database\Factories\TiketKendalaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kendala pemakaian aplikasi yang dilaporkan pegawai dan ditangani admin.
 *
 * @property Carbon|null $selesai_pada
 */
class TiketKendala extends Model
{
    /** @use HasFactory<TiketKendalaFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const STATUS = [
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
    ];

    protected $table = 'tiket_kendala';

    protected $attributes = [
        'status' => 'baru',
    ];

    protected $fillable = [
        'user_id',
        'judul',
        'deskripsi',
        'status',
        'tanggapan',
        'selesai_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selesai_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
