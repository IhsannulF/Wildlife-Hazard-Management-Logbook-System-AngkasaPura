<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMitigasiRequest;
use App\Models\Laporan;
use App\Models\Mitigasi;
use App\Models\TitikPengamatan;
use App\Services\ImageUploadService;
use App\Services\Risk\MitigationService;
use App\Support\GridCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu mitigasi (PRD v2.1 F7); hanya admin.
 */
class MitigasiController extends Controller
{
    private const DISK = 'local';

    private const PHOTO_DIRECTORY = 'uploads/mitigasi';

    private const PHOTO_FIELDS = ['sebelum' => 'foto_sebelum', 'sesudah' => 'foto_sesudah'];

    public function __construct(private ImageUploadService $imageUpload) {}

    public function index(Request $request, MitigationService $mitigation): View
    {
        $filters = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'jenis' => ['nullable', Rule::in(array_keys(Mitigasi::JENIS))],
            'grid' => ['nullable', 'string', 'max:20'],
            'catat_grid' => ['nullable', 'string', 'max:20'],
        ]);

        $mitigationList = Mitigasi::query()
            ->with(['titikPengamatan:id,kode,nama', 'laporan:id,no_laporan', 'pencatat:id,username,namalengkap'])
            ->when($filters['dari'] ?? null, fn ($query, $from) => $query->whereDate('tanggal', '>=', $from))
            ->when($filters['sampai'] ?? null, fn ($query, $to) => $query->whereDate('tanggal', '<=', $to))
            ->when($filters['jenis'] ?? null, fn ($query, $type) => $query->where('jenis', $type))
            ->when($filters['grid'] ?? null, fn ($query, $grid) => $query->whereJsonContains('cakupan_grid', GridCode::normalize($grid)))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $prefill = $filters['catat_grid'] ?? null;

        return view('admin.mitigasi.index', [
            'mitigationList' => $mitigationList,
            'effectiveness' => $mitigation->effectiveness($mitigationList->getCollection()),
            'filters' => $filters,
            'points' => TitikPengamatan::query()->orderBy('urutan')->get(['id', 'kode', 'nama', 'aktif']),
            'prefillGrid' => GridCode::isValid($prefill) ? GridCode::normalize($prefill) : null,
        ]);
    }

    public function store(StoreMitigasiRequest $request): RedirectResponse
    {
        $this->imageUpload->validateRequestFiles($request);

        Mitigasi::create([
            ...$this->attributes($request),
            ...$this->storePhotos($request),
            'dicatat_oleh' => $request->user()->id,
        ]);

        return redirect()->route('admin.mitigasi.index')->with('success', 'Mitigasi berhasil dicatat.');
    }

    public function update(StoreMitigasiRequest $request, Mitigasi $mitigasi): RedirectResponse
    {
        $this->imageUpload->validateRequestFiles($request);

        $photos = $this->storePhotos($request);
        $replaced = array_filter(array_map(fn (string $column): ?string => $mitigasi->getAttribute($column), array_keys($photos)));
        $mitigasi->update([...$this->attributes($request, $mitigasi), ...$photos]);
        Storage::disk(self::DISK)->delete($replaced);

        return redirect()->route('admin.mitigasi.index')->with('success', 'Mitigasi berhasil diperbarui.');
    }

    public function destroy(Mitigasi $mitigasi): RedirectResponse
    {
        $photos = array_filter([$mitigasi->foto_sebelum, $mitigasi->foto_sesudah]);
        $mitigasi->delete();
        Storage::disk(self::DISK)->delete($photos);

        return redirect()->route('admin.mitigasi.index')->with('success', 'Mitigasi berhasil dihapus.');
    }

    public function photo(Mitigasi $mitigasi, string $sisi): StreamedResponse
    {
        $path = $mitigasi->getAttribute(self::PHOTO_FIELDS[$sisi]);
        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Cakupan grid disimpan sebagai salinan agar riwayat tidak berubah saat titik pengamatan diubah.
     *
     * @return array<string, mixed>
     */
    private function attributes(StoreMitigasiRequest $request, ?Mitigasi $current = null): array
    {
        $data = $request->validated();
        $pointId = isset($data['titik_pengamatan_id']) ? (int) $data['titik_pengamatan_id'] : null;

        $grids = match (true) {
            $pointId === null => [$data['grid']],
            $current?->titik_pengamatan_id === $pointId => $current->cakupan_grid,
            default => array_values(TitikPengamatan::findOrFail($pointId)->cakupan_grid),
        };

        return [
            'tanggal' => $data['tanggal'],
            'titik_pengamatan_id' => $pointId,
            'cakupan_grid' => $grids,
            'jenis' => $data['jenis'],
            'petugas' => $data['petugas'],
            'hasil' => $data['hasil'],
            'keterangan' => $data['keterangan'] ?? null,
            'laporan_id' => isset($data['no_laporan']) ? Laporan::where('no_laporan', $data['no_laporan'])->value('id') : null,
        ];
    }

    /**
     * @return array<string, string> kolom => path, hanya untuk foto yang diunggah
     */
    private function storePhotos(StoreMitigasiRequest $request): array
    {
        $stored = [];
        foreach (self::PHOTO_FIELDS as $column) {
            $file = $request->file($column);
            if ($file) {
                $filename = $this->imageUpload->generateFilename($file->getContent(), $column);
                $file->storeAs(self::PHOTO_DIRECTORY, $filename, self::DISK);
                $stored[$column] = self::PHOTO_DIRECTORY.'/'.$filename;
            }
        }

        return $stored;
    }
}
