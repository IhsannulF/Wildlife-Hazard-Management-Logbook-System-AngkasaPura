<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTiketKendalaRequest;
use App\Models\TiketKendala;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pegawai melaporkan kendala aplikasi dan memantau tiketnya sendiri.
 */
class TiketKendalaController extends Controller
{
    public function index(Request $request): View
    {
        $tiketList = TiketKendala::query()
            ->whereBelongsTo($request->user())
            ->orderByDesc('id')
            ->paginate(10);

        return view('user.kendala', compact('tiketList'));
    }

    public function store(StoreTiketKendalaRequest $request): RedirectResponse
    {
        TiketKendala::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('kendala.index')->with('sukses', 'Kendala berhasil dilaporkan. Admin akan menanggapinya di halaman ini.');
    }
}
