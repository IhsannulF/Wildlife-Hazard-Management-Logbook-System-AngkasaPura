<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menahan akun yang masih memakai password bawaan atau password buatan admin sampai pemiliknya menggantinya.
 */
class PastikanPasswordSudahDiganti
{
    /**
     * Rute yang tetap dapat dibuka: halaman profil, mengganti password, keluar, dan halaman luring PWA.
     *
     * @var list<string>
     */
    private const ALLOWED_ROUTES = ['profil.show', 'password.update', 'logout', 'offline'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->wajib_ganti_password || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Ganti password Anda terlebih dahulu sebelum melanjutkan.');
        }

        return redirect()->route('profil.show');
    }
}
