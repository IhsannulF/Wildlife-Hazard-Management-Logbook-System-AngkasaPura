<?php

namespace Tests\Feature;

use App\Models\CuacaSnapshot;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PeriksaGoLiveTest extends TestCase
{
    use DatabaseTransactions;

    private string $storageSementara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storageSementara = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golive-'.uniqid();
        File::ensureDirectoryExists($this->storageSementara.'/app/backup');
        File::put($this->storageSementara.'/app/backup/cadangan.sql', 'isi');
        $this->app->useStoragePath($this->storageSementara);

        config(['app.env' => 'production', 'app.debug' => false]);
        User::query()->update(['aktif' => false]);
        User::factory()->create(['username' => 'petugas_siap', 'password' => 'RahasiaBaru1', 'aktif' => true]);
        CuacaSnapshot::query()->delete();
        CuacaSnapshot::create(['waktu' => now(), 'sumber' => 'uji']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storageSementara);

        parent::tearDown();
    }

    public function test_lolos_bila_semua_pemeriksaan_terpenuhi(): void
    {
        $this->artisan('golive:periksa')
            ->expectsOutputToContain('Semua pemeriksaan otomatis lolos.')
            ->assertSuccessful();
    }

    public function test_gagal_bila_mode_debug_masih_aktif(): void
    {
        config(['app.debug' => true]);

        $this->assertSatuPemeriksaanGagal('APP_DEBUG=true');
    }

    public function test_gagal_bila_akun_aktif_masih_memakai_password_bawaan(): void
    {
        User::factory()->create(['username' => 'petugas_lama', 'password' => UserSeeder::DEFAULT_PASSWORD, 'aktif' => true]);

        $this->assertSatuPemeriksaanGagal('Belum diganti: petugas_lama');
    }

    public function test_gagal_bila_scheduler_berhenti(): void
    {
        CuacaSnapshot::query()->update(['updated_at' => now()->subHour()]);

        $this->assertSatuPemeriksaanGagal('Snapshot cuaca terakhir');
    }

    public function test_gagal_bila_backup_sudah_lama(): void
    {
        touch($this->storageSementara.'/app/backup/cadangan.sql', now()->subDays(2)->getTimestamp());

        $this->assertSatuPemeriksaanGagal('Backup terakhir');
    }

    private function assertSatuPemeriksaanGagal(string $keterangan): void
    {
        $this->artisan('golive:periksa')
            ->expectsOutputToContain($keterangan)
            ->expectsOutputToContain('Belum siap: 1 pemeriksaan')
            ->assertFailed();
    }
}
