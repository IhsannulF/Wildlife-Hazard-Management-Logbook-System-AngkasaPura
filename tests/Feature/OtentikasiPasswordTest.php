<?php

namespace Tests\Feature;

use App\Http\Middleware\PastikanPasswordSudahDiganti;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OtentikasiPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD_LAMA = 'PasswordLama1';

    private const PASSWORD_BARU = 'PasswordBaru2';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware(PastikanPasswordSudahDiganti::class);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_profil(): void
    {
        $this->get(route('profil.show'))->assertRedirect(route('login'));
    }

    public function test_pengguna_dapat_mengganti_password_dan_kewajibannya_selesai(): void
    {
        $user = $this->buatPegawai(wajibGanti: true);

        $this->actingAs($user)
            ->put(route('password.update'), $this->isian())
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('sukses');

        $user->refresh();
        $this->assertTrue(Hash::check(self::PASSWORD_BARU, $user->password));
        $this->assertFalse($user->wajib_ganti_password);
        $this->get(route('user.dashboard'))->assertOk();
    }

    public function test_password_lama_yang_salah_ditolak(): void
    {
        $user = $this->buatPegawai();

        $this->actingAs($user)
            ->put(route('password.update'), $this->isian(['password_lama' => 'SalahSekali9']))
            ->assertSessionHasErrors(['password_lama' => 'Password lama tidak sesuai.']);

        $this->assertTrue(Hash::check(self::PASSWORD_LAMA, $user->fresh()->password));
    }

    #[TestWith(['Abc1234', 'Password minimal 8 karakter.'])]
    #[TestWith(['hurufkecil1', 'Password harus berisi huruf besar dan huruf kecil.'])]
    #[TestWith(['TanpaAngka', 'Password harus berisi angka.'])]
    #[TestWith([self::PASSWORD_LAMA, 'Password baru harus berbeda dari password lama.'])]
    public function test_password_baru_yang_tidak_memenuhi_aturan_ditolak(string $passwordBaru, string $pesan): void
    {
        $user = $this->buatPegawai();

        $this->actingAs($user)
            ->put(route('password.update'), $this->isian([
                'password_baru' => $passwordBaru,
                'password_baru_confirmation' => $passwordBaru,
            ]))
            ->assertSessionHasErrors(['password_baru' => $pesan]);

        $this->assertTrue(Hash::check(self::PASSWORD_LAMA, $user->fresh()->password));
    }

    public function test_konfirmasi_password_yang_berbeda_ditolak(): void
    {
        $this->actingAs($this->buatPegawai())
            ->put(route('password.update'), $this->isian(['password_baru_confirmation' => 'Berbeda123']))
            ->assertSessionHasErrors(['password_baru' => 'Konfirmasi password baru tidak cocok.']);
    }

    public function test_akun_berpassword_awal_ditahan_di_halaman_profil_setelah_login(): void
    {
        $user = $this->buatPegawai(wajibGanti: true);

        $this->post(route('login'), ['username' => $user->username, 'password' => self::PASSWORD_LAMA]);

        $this->assertAuthenticatedAs($user);
        $this->get(route('user.dashboard'))->assertRedirect(route('profil.show'));
        $this->get(route('profil.show'))->assertOk()->assertSee('Akun Anda masih memakai password awal.');
        $this->getJson(route('user.dashboard'))->assertForbidden();
    }

    public function test_akun_berpassword_awal_tetap_dapat_logout(): void
    {
        $this->actingAs($this->buatPegawai(wajibGanti: true))->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_sesi_di_perangkat_lain_berakhir_setelah_password_berubah(): void
    {
        $user = $this->buatPegawai();
        $this->post(route('login'), ['username' => $user->username, 'password' => self::PASSWORD_LAMA]);
        $this->get(route('user.dashboard'))->assertOk();

        User::findOrFail($user->id)->update(['password' => self::PASSWORD_BARU]);
        $this->app['auth']->forgetGuards();

        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
    }

    public function test_username_yang_hanya_sebagian_tidak_dapat_dipakai_login(): void
    {
        $user = $this->buatPegawai();

        $this->post(route('login'), [
            'username' => Str::beforeLast($user->username, '.'),
            'password' => self::PASSWORD_LAMA,
        ])->assertSessionHasErrors(['username' => 'Username atau password salah.']);

        $this->assertGuest();
    }

    public function test_login_ditahan_setelah_lima_kali_gagal_meski_password_benar(): void
    {
        $this->freezeTime();
        $user = $this->buatPegawai();
        for ($percobaan = 0; $percobaan < 5; $percobaan++) {
            $this->post(route('login'), ['username' => $user->username, 'password' => 'salah']);
        }

        $this->post(route('login'), ['username' => $user->username, 'password' => self::PASSWORD_LAMA])
            ->assertSessionHasErrors(['username' => 'Terlalu banyak percobaan login gagal. Silakan coba lagi dalam 60 detik.']);

        $this->assertGuest();
    }

    public function test_user_buatan_admin_wajib_mengganti_password_awal(): void
    {
        $username = 'petugas.'.Str::lower(Str::random(12));

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.manajemen.users.store'), [
                'namalengkap' => 'Petugas Baru',
                'username' => $username,
                'password' => 'Awal12345',
                'role' => 'pegawai',
            ])
            ->assertSessionHas('sukses');

        $this->assertTrue(User::where('username', $username)->sole()->wajib_ganti_password);
    }

    public function test_admin_tidak_dapat_memberi_password_lemah(): void
    {
        $user = $this->buatPegawai();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.manajemen.users.update', $user->id), $this->isianUser($user, 'lemah'))
            ->assertSessionHasErrors(['password' => 'Password minimal 8 karakter.']);

        $this->assertTrue(Hash::check(self::PASSWORD_LAMA, $user->fresh()->password));
    }

    public function test_reset_password_oleh_admin_mewajibkan_penggantian_hanya_untuk_akun_orang_lain(): void
    {
        $admin = User::factory()->admin()->create();
        $pegawai = $this->buatPegawai();

        $this->actingAs($admin)->post(route('admin.manajemen.users.update', $pegawai->id), $this->isianUser($pegawai, 'Reset12345'));
        $this->actingAs($admin)->post(route('admin.manajemen.users.update', $admin->id), $this->isianUser($admin, 'Sendiri12345'));

        $this->assertTrue($pegawai->fresh()->wajib_ganti_password);
        $this->assertFalse($admin->fresh()->wajib_ganti_password);
    }

    private function buatPegawai(bool $wajibGanti = false): User
    {
        return User::factory()->create([
            'username' => 'uji.'.Str::lower(Str::random(12)).'.akhir',
            'password' => Hash::make(self::PASSWORD_LAMA),
            'wajib_ganti_password' => $wajibGanti,
        ]);
    }

    /**
     * @param  array<string, string>  $ubahan
     * @return array<string, string>
     */
    private function isian(array $ubahan = []): array
    {
        return [
            'password_lama' => self::PASSWORD_LAMA,
            'password_baru' => self::PASSWORD_BARU,
            'password_baru_confirmation' => self::PASSWORD_BARU,
            ...$ubahan,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function isianUser(User $user, string $password): array
    {
        return [
            'namalengkap' => $user->namalengkap,
            'username' => $user->username,
            'password' => $password,
            'role' => $user->role,
        ];
    }
}
