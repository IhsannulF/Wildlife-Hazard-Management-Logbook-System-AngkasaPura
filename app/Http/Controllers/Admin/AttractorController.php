<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttractorRequest;
use App\Models\Attractor;
use App\Services\ImageUploadService;
use App\Support\GridCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Master attractor (PRD v2.1 F8); hanya admin.
 */
class AttractorController extends Controller
{
    private const DISK = 'local';

    private const PHOTO_DIRECTORY = 'uploads/attractor';

    public function __construct(private ImageUploadService $imageUpload) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'jenis' => ['nullable', Rule::in(array_keys(Attractor::JENIS))],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'grid' => ['nullable', 'string', 'max:20'],
        ]);

        $attractors = Attractor::query()
            ->with(['periodeTerakhir', 'periode' => fn ($query) => $query->latest('id'), 'pencatat:id,username,namalengkap'])
            ->when($filters['jenis'] ?? null, fn ($query, $type) => $query->where('jenis', $type))
            ->when($filters['grid'] ?? null, fn ($query, $grid) => $query->whereJsonContains('cakupan_grid', GridCode::normalize($grid)))
            ->when($filters['status'] ?? null, fn ($query, $status) => $status === 'aktif'
                ? $query->whereHas('periode', fn ($period) => $period->whereNull('nonaktif_sejak'))
                : $query->whereDoesntHave('periode', fn ($period) => $period->whereNull('nonaktif_sejak')))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('admin.attractor.index', ['attractors' => $attractors, 'filters' => $filters]);
    }

    public function store(StoreAttractorRequest $request): RedirectResponse
    {
        $this->imageUpload->validateRequestFiles($request);

        $photo = $this->storePhoto($request);
        DB::transaction(function () use ($request, $photo): void {
            $attractor = Attractor::create([
                ...$request->safe()->only(['nama', 'jenis', 'cakupan_grid', 'keterangan']),
                'foto' => $photo,
                'dicatat_oleh' => $request->user()->id,
            ]);
            $attractor->periode()->create($request->safe()->only(['aktif_sejak', 'nonaktif_sejak']));
        });

        return redirect()->route('admin.attractor.index')->with('success', 'Attractor berhasil ditambahkan.');
    }

    public function update(StoreAttractorRequest $request, Attractor $attractor): RedirectResponse
    {
        $this->imageUpload->validateRequestFiles($request);

        $photo = $this->storePhoto($request);
        $replaced = $photo ? $attractor->foto : null;
        DB::transaction(function () use ($request, $attractor, $photo): void {
            $attractor->update([
                ...$request->safe()->only(['nama', 'jenis', 'cakupan_grid', 'keterangan']),
                ...($photo ? ['foto' => $photo] : []),
            ]);
            $attractor->periodeTerakhir->update([
                'aktif_sejak' => $request->validated('aktif_sejak'),
                'nonaktif_sejak' => $request->validated('nonaktif_sejak'),
            ]);
        });
        if ($replaced) {
            Storage::disk(self::DISK)->delete($replaced);
        }

        return redirect()->route('admin.attractor.index')->with('success', 'Attractor berhasil diperbarui.');
    }

    /**
     * Nonaktifkan mulai hari ini, atau buka periode aktif baru; periode lama tetap tersimpan sebagai riwayat.
     */
    public function toggle(Attractor $attractor): RedirectResponse
    {
        $today = now(config('whms_risk.zona_waktu'))->toDateString();

        $message = DB::transaction(function () use ($attractor, $today): string {
            // Kunci baris induk agar klik ganda tidak membuat dua periode aktif.
            Attractor::whereKey($attractor->id)->lockForUpdate()->first();
            $open = $attractor->periode()->whereNull('nonaktif_sejak')->first();

            if ($open) {
                $open->update(['nonaktif_sejak' => $today]);

                return 'Attractor dinonaktifkan mulai hari ini.';
            }

            $attractor->periode()->create(['aktif_sejak' => $today]);

            return 'Attractor diaktifkan kembali mulai hari ini.';
        });

        return back()->with('success', $message);
    }

    public function destroy(Attractor $attractor): RedirectResponse
    {
        $photo = $attractor->foto;
        $attractor->delete();
        if ($photo) {
            Storage::disk(self::DISK)->delete($photo);
        }

        return redirect()->route('admin.attractor.index')->with('success', 'Attractor berhasil dihapus.');
    }

    public function photo(Attractor $attractor): StreamedResponse
    {
        abort_unless($attractor->foto && Storage::disk(self::DISK)->exists($attractor->foto), 404);

        return Storage::disk(self::DISK)->response($attractor->foto, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function storePhoto(StoreAttractorRequest $request): ?string
    {
        $file = $request->file('foto');
        if (! $file) {
            return null;
        }

        $filename = $this->imageUpload->generateFilename($file->getContent(), 'attractor');
        $file->storeAs(self::PHOTO_DIRECTORY, $filename, self::DISK);

        return self::PHOTO_DIRECTORY.'/'.$filename;
    }
}
