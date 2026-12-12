<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu rentang aktif attractor: mulai `aktif_sejak` sampai sehari sebelum `nonaktif_sejak` (null = masih aktif).
 *
 * @property Carbon $aktif_sejak
 * @property Carbon|null $nonaktif_sejak
 */
class AttractorPeriode extends Model
{
    protected $table = 'attractor_periode';

    protected $fillable = [
        'attractor_id',
        'aktif_sejak',
        'nonaktif_sejak',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif_sejak' => 'date',
            'nonaktif_sejak' => 'date',
        ];
    }

    public function attractor(): BelongsTo
    {
        return $this->belongsTo(Attractor::class);
    }
}
