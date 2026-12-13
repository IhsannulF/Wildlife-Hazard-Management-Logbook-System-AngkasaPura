<?php

namespace App\Http\Controllers;

use App\Models\FotoLaporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FotoBuktiController extends Controller
{
    /**
     * Tampilkan foto bukti dari disk privat: admin untuk semua laporan, pegawai hanya laporannya sendiri.
     * Foto milik petugas lain dibalas 404 agar keberadaannya tidak terungkap.
     */
    public function __invoke(Request $request, string $tipe, string $namaFile): StreamedResponse
    {
        $user = $request->user();

        $foto = FotoLaporan::query()
            ->where('nama_file', $namaFile)
            ->where('tipe', $tipe)
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->whereHas(
                'laporan',
                fn (Builder $laporan) => $laporan->where('user_id', $user->id)
            ))
            ->firstOrFail();

        $path = 'uploads/'.$foto->tipe.'/'.$foto->nama_file;
        $disk = Storage::disk(FotoLaporan::DISK);
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
