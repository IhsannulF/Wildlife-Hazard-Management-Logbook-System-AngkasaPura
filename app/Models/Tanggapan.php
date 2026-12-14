<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tanggapan extends Model
{
    use HasFactory;

    protected $table = 'tanggapan';

    protected $fillable = [
        'laporan_id',
        'user_id',
        'kategori_tanggapan',
        'isi',
    ];

    /**
     * Waktu tanggapan dikirim dalam WIB, misalnya "13 Des 2026, 09:15 WIB".
     */
    public function sentAtText(): string
    {
        return $this->created_at
            ? $this->created_at->copy()->timezone(config('whms_risk.zona_waktu'))->translatedFormat('d M Y, H:i').' WIB'
            : '-';
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'laporan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
