<?php

namespace App\Services\Ai;

use App\Services\Risk\BirdstrikeProbabilityService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Narasi ringkas peluang bird strike (PRD v2.1 FR-2.7). Gemini hanya merangkum angka yang sudah dihitung
 * rumus logistik; angka peluang tidak pernah berasal dari Gemini. Bila Gemini gagal, narasi disusun dari
 * template deterministik sehingga panel tetap berguna.
 *
 * @phpstan-type Narrative array{teks: string, sumber: 'gemini'|'template'}
 */
class PeluangNarrativeService
{
    public const SOURCE_GEMINI = 'gemini';

    public const SOURCE_TEMPLATE = 'template';

    private const CACHE_MINUTES = 15;

    private const TOP_GRID_COUNT = 5;

    public function __construct(private GeminiClient $client) {}

    /**
     * @param  array{waktu_acuan: string, dihitung_pada: string, slot: list<string>, baris: list<array<string, mixed>>}  $result  keluaran BirdstrikeProbabilityService::latest()
     * @return array{teks: string, sumber: string}
     */
    public function narrate(array $result): array
    {
        return Cache::remember(
            'peluang-narasi:'.md5($result['dihitung_pada'].'|'.$result['waktu_acuan']),
            now()->addMinutes(self::CACHE_MINUTES),
            fn (): array => $this->generate($this->summarize($result)),
        );
    }

    /**
     * Ringkasan numerik yang dikirim ke Gemini: hanya data bandara, tanpa data pribadi petugas.
     *
     * @param  array{slot: list<string>, baris: list<array<string, mixed>>}  $result
     * @return array<string, mixed>
     */
    public function summarize(array $result): array
    {
        $rows = collect($result['baris']);
        $currentSlot = $result['slot'][0];
        $current = $rows->where('slot_mulai', $currentSlot);

        $topGrids = $current->sortByDesc('peluang')->take(self::TOP_GRID_COUNT)->map(fn (array $row): array => [
            'grid' => $row['grid'],
            'runway' => $row['runway'],
            'peluang' => $row['peluang'],
            'kategori' => $row['kategori'],
            'faktor_utama' => $this->dominantFactors($row['kontribusi'] ?? []),
        ])->values()->all();

        return [
            'slot_sekarang' => substr($currentSlot, 11, 5),
            'jumlah_grid_per_kategori' => $current->countBy('kategori')->all(),
            'grid_teratas' => $topGrids,
            'puncak_per_runway_per_slot' => $this->runwayPeaks($rows, $result['slot']),
            'aksi_per_kategori' => BirdstrikeProbabilityService::CATEGORY_ACTIONS,
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array{teks: string, sumber: string}
     */
    private function generate(array $summary): array
    {
        if (empty(config('services.gemini.key'))) {
            return $this->templateNarrative($summary);
        }

        try {
            $response = $this->client->generate(
                model: (string) config('services.gemini.model_prediction'),
                contents: [[
                    'role' => 'user',
                    'parts' => [['text' => "Ringkasan peluang bird strike terhitung:\n".json_encode($summary, JSON_UNESCAPED_UNICODE)]],
                ]],
                systemInstruction: ['parts' => [['text' => $this->systemPrompt()]]],
                responseSchema: [
                    'type' => 'object',
                    'required' => ['narasi'],
                    'properties' => ['narasi' => ['type' => 'string', 'description' => 'Narasi 2–4 kalimat Bahasa Indonesia']],
                ],
                temperature: 0.2,
                timeout: (int) config('services.gemini.timeout_prediction', 45),
            );

            $text = trim((string) ($response['data']['narasi'] ?? ''));
            if ($text === '') {
                return $this->templateNarrative($summary);
            }

            return ['teks' => $text, 'sumber' => self::SOURCE_GEMINI];
        } catch (Throwable $exception) {
            Log::channel('ai')->warning('Narasi peluang Gemini gagal, memakai template', ['pesan' => $exception->getMessage()]);

            return $this->templateNarrative($summary);
        }
    }

    private function systemPrompt(): string
    {
        return 'Kamu analis Wildlife Hazard Management Bandara Juanda. Tulis narasi 2–4 kalimat Bahasa Indonesia untuk petugas '
            .'lapangan dari ringkasan peluang bird strike yang diberikan. Sebut grid dan runway prioritas, faktor yang paling '
            .'berpengaruh, dan aksi sesuai kategori. Pakai hanya angka dan nama grid yang ada di ringkasan; jangan menambah angka, '
            .'jangan mengubah kategori, dan jangan memberi prediksi baru.';
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array{teks: string, sumber: string}
     */
    private function templateNarrative(array $summary): array
    {
        $top = $summary['grid_teratas'][0] ?? null;
        $counts = $summary['jumlah_grid_per_kategori'];
        $high = (int) ($counts[BirdstrikeProbabilityService::CATEGORY_HIGH] ?? 0);
        $medium = (int) ($counts[BirdstrikeProbabilityService::CATEGORY_MEDIUM] ?? 0);

        if ($top === null) {
            return ['teks' => 'Belum ada data peluang untuk diringkas.', 'sumber' => self::SOURCE_TEMPLATE];
        }

        $label = BirdstrikeProbabilityService::CATEGORY_LABELS[$top['kategori']];
        $factors = $top['faktor_utama'] === [] ? 'belum ada faktor dominan' : implode(', ', $top['faktor_utama']);
        $text = sprintf(
            'Slot %s WIB: %d grid berkategori Tinggi dan %d Sedang. Prioritas pertama Grid %s dekat RWY %s (peluang %s, %s) dengan faktor utama %s. %s',
            $summary['slot_sekarang'],
            $high,
            $medium,
            $top['grid'],
            $top['runway'],
            number_format((float) $top['peluang'], 2, ',', '.'),
            $label,
            $factors,
            BirdstrikeProbabilityService::CATEGORY_ACTIONS[$top['kategori']],
        );

        return ['teks' => $text, 'sumber' => self::SOURCE_TEMPLATE];
    }

    /**
     * Dua faktor non-konstanta dengan kontribusi β·x terbesar yang positif.
     *
     * @param  array<string, float|int>  $contributions
     * @return list<string>
     */
    private function dominantFactors(array $contributions): array
    {
        unset($contributions['konstanta']);
        arsort($contributions);

        return collect($contributions)
            ->filter(fn ($value): bool => $value > 0)
            ->take(2)
            ->keys()
            ->map(fn (string $key): string => BirdstrikeProbabilityService::VARIABLE_LABELS[$key] ?? $key)
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  list<string>  $slots
     * @return array<string, list<array{slot: string, grid: string, peluang: float}>>
     */
    private function runwayPeaks(Collection $rows, array $slots): array
    {
        $peaks = [];
        foreach (['10', '28'] as $runway) {
            $runwayRows = $rows->where('runway', $runway);
            $peaks['RWY '.$runway] = array_map(function (string $slot) use ($runwayRows): array {
                $peak = $runwayRows->where('slot_mulai', $slot)->sortByDesc('peluang')->first();

                return ['slot' => substr($slot, 11, 5), 'grid' => $peak['grid'] ?? '-', 'peluang' => (float) ($peak['peluang'] ?? 0)];
            }, $slots);
        }

        return $peaks;
    }
}
