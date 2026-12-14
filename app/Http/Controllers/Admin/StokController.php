<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SesuaikanStokRequest;
use App\Models\MasterAlatDispersal;
use App\Models\MutasiStok;
use App\Services\Stok\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Kartu stok bahan pengusir habis pakai.
 */
class StokController extends Controller
{
    public function show(MasterAlatDispersal $alat): View
    {
        abort_unless($alat->kelola_stok, 404);

        $mutasiList = MutasiStok::query()
            ->where('alat_id', $alat->id)
            ->with('user:id,username,namalengkap')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.ai.pengusiran.kartu-stok', compact('alat', 'mutasiList'));
    }

    public function store(SesuaikanStokRequest $request, MasterAlatDispersal $alat, StokService $stok): RedirectResponse
    {
        abort_unless($alat->kelola_stok, 404);

        $mutasi = $stok->sesuaikan($alat->id, $request->integer('stok_fisik'), $request->user()->id, $request->string('keterangan')->toString());

        return redirect()->route('admin.ai.pengusiran.stok.show', $alat)->with(
            'success',
            $mutasi ? 'Stok berhasil disesuaikan.' : 'Stok sudah sama dengan hasil hitung, tidak ada perubahan.'
        );
    }
}
