<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTiketKendalaRequest;
use App\Models\TiketKendala;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin menanggapi tiket kendala dari pegawai.
 */
class TiketKendalaController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(TiketKendala::STATUS))],
        ]);

        $tiketList = TiketKendala::query()
            ->with('user:id,username,namalengkap')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByRaw("CASE status WHEN 'baru' THEN 0 WHEN 'diproses' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $jumlahPerStatus = TiketKendala::query()
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->pluck('total', 'status');

        return view('admin.kendala.index', compact('tiketList', 'filters', 'jumlahPerStatus'));
    }

    public function update(UpdateTiketKendalaRequest $request, TiketKendala $tiket): RedirectResponse
    {
        $tiket->update([
            ...$request->safe()->only(['status', 'tanggapan']),
            // Waktu selesai pertama dipertahankan; dikosongkan bila tiket dibuka kembali.
            'selesai_pada' => $request->input('status') === 'selesai' ? ($tiket->selesai_pada ?? now()) : null,
        ]);

        return back()->with('sukses', "Tiket #{$tiket->id} berhasil diperbarui.");
    }
}
