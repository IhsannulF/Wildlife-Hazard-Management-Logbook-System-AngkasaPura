<?php

namespace Tests;

use App\Http\Middleware\PastikanPasswordSudahDiganti;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Banyak test memakai akun dinas dari database pengembangan yang mungkin masih berpassword bawaan.
     * Kewajiban ganti password diuji khusus di OtentikasiPasswordTest.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(PastikanPasswordSudahDiganti::class);
    }

    /**
     * Sesi test bertahan antar-request, sehingga berganti akun perlu melupakan hash password akun sebelumnya.
     * Di aplikasi, login selalu memakai sesi baru.
     */
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        $this->app['session']->forget('password_hash_web');

        return parent::actingAs($user, $guard);
    }
}
