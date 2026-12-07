<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Peluang bird strike per (slot 30 menit, grid) dari perhitungan terakhir (PRD v2.1 F2).
 *
 * @property Carbon $dihitung_pada
 * @property Carbon $waktu_acuan
 * @property Carbon $slot_mulai
 * @property string $grid
 * @property string $runway
 * @property float $logit
 * @property float $peluang
 * @property string $kategori
 * @property array<string, float> $variabel
 * @property array<string, float> $kontribusi
 * @property string $sumber_cuaca
 */
class PrediksiRisikoSlot extends Model
{
    public $timestamps = false;

    protected $table = 'prediksi_risiko_slot';

    protected $fillable = [
        'dihitung_pada',
        'waktu_acuan',
        'slot_mulai',
        'grid',
        'runway',
        'logit',
        'peluang',
        'kategori',
        'variabel',
        'kontribusi',
        'sumber_cuaca',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dihitung_pada' => 'datetime',
            'waktu_acuan' => 'datetime',
            'slot_mulai' => 'datetime',
            'logit' => 'float',
            'peluang' => 'float',
            'variabel' => 'array',
            'kontribusi' => 'array',
        ];
    }
}
