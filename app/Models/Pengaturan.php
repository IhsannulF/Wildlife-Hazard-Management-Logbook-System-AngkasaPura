<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan kunci–nilai yang dapat diubah admin tanpa deploy (PRD v2.1 FR-1.4).
 */
class Pengaturan extends Model
{
    public const AMBANG_ZONASI = 'zonasi.ambang';

    /**
     * Hasil uji balik peluang per bulan (FR-2.8), kunci "peluang.uji_balik.YYYY-MM".
     */
    public const UJI_BALIK_PREFIX = 'peluang.uji_balik.';

    /**
     * Hasil uji balik bulan terbaru, atau null bila belum pernah dijalankan.
     *
     * @return array<string, mixed>|null
     */
    public static function latestBacktest(): ?array
    {
        return static::query()
            ->where('kunci', 'like', self::UJI_BALIK_PREFIX.'%')
            ->orderByDesc('kunci')
            ->first()?->nilai;
    }

    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'diubah_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai' => 'array',
        ];
    }

    /**
     * Nilai tersimpan, atau `$default` bila belum pernah diubah admin.
     */
    public static function value(string $key, mixed $default = null): mixed
    {
        return static::query()->where('kunci', $key)->first()?->nilai ?? $default;
    }
}
