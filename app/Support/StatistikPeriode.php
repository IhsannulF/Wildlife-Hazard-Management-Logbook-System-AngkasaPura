<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Periode yang dipilih di halaman Statistik; dipakai juga oleh PDF ringkasan pimpinan
 * agar keduanya menghitung rentang tanggal yang sama. `null` berarti tanpa batas (semua data).
 */
final readonly class StatistikPeriode
{
    public function __construct(public ?CarbonImmutable $from, public ?CarbonImmutable $to) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'time_filter' => ['nullable', 'in:month,quarter,12m,year,all,custom'],
            'dari' => ['nullable', 'date_format:Y-m'],
            'sampai' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /**
     * `custom` = rentang bulan pilihan pengguna (`dari`/`sampai` format Y-m), urutan terbalik ditukar.
     */
    public static function make(string $timeFilter, int $tahun, ?string $dari, ?string $sampai): self
    {
        $today = CarbonImmutable::now(config('whms_risk.zona_waktu'));

        if ($timeFilter === 'custom') {
            $start = CarbonImmutable::createFromFormat('!Y-m', $dari ?? $today->format('Y-m'), config('whms_risk.zona_waktu'));
            $end = CarbonImmutable::createFromFormat('!Y-m', $sampai ?? $dari ?? $today->format('Y-m'), config('whms_risk.zona_waktu'));
            if ($start->gt($end)) {
                [$start, $end] = [$end, $start];
            }

            return new self($start->startOfMonth(), $end->endOfMonth());
        }

        return match ($timeFilter) {
            'month' => new self($today->startOfMonth(), $today),
            'quarter' => new self($today->subMonths(3)->startOfDay(), $today),
            '12m' => new self($today->subYear()->addDay()->startOfDay(), $today),
            'year' => new self(CarbonImmutable::create($tahun)->startOfYear(), CarbonImmutable::create($tahun)->endOfYear()),
            default => new self(null, null),
        };
    }

    /**
     * Teks periode, mis. "Jan 2026 – Mar 2026 (3 bulan)".
     */
    public function label(): string
    {
        if ($this->from === null || $this->to === null) {
            return 'Semua data';
        }

        $months = ($this->to->year - $this->from->year) * 12 + $this->to->month - $this->from->month + 1;
        $format = fn (CarbonImmutable $date): string => $date->locale('id')->translatedFormat('M Y');
        $range = $months === 1 ? $format($this->from) : $format($this->from).' – '.$format($this->to);

        return sprintf('%s (%d bulan)', $range, $months);
    }
}
