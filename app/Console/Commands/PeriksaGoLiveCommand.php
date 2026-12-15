<?php

namespace App\Console\Commands;

use App\Models\CuacaSnapshot;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

/**
 * Memeriksa butir checklist go-live yang bisa dicek mesin (PRD Sistem Enterprise 3.6).
 * Hanya membaca; tidak mengubah data maupun konfigurasi.
 */
class PeriksaGoLiveCommand extends Command
{
    /** Jadwal weather:snapshot berjalan tiap 15 menit; beri toleransi satu kali lewat. */
    private const BATAS_SCHEDULER_MENIT = 30;

    private const BATAS_BACKUP_JAM = 24;

    protected $signature = 'golive:periksa';

    protected $description = 'Memeriksa kesiapan go-live: konfigurasi, migrasi, password bawaan, scheduler, dan backup';

    public function handle(Migrator $migrator): int
    {
        $hasil = [
            'Mode produksi' => $this->periksaModeProduksi(),
            'Migrasi database' => $this->periksaMigrasi($migrator),
            'Password bawaan' => $this->periksaPassword(),
            'Scheduler' => $this->periksaScheduler(),
            'Backup database' => $this->periksaBackup(),
        ];

        $this->table(
            ['Pemeriksaan', 'Hasil', 'Keterangan'],
            collect($hasil)->map(fn (array $cek, string $nama): array => [$nama, $cek[0] ? 'OK' : 'BELUM', $cek[1]])->values()->all(),
        );
        $this->line('Periksa manual: semua test lulus, pemulihan backup sudah dicoba, pengguna sudah dilatih, ada penanggung jawab tiket.');

        $jumlahBelum = collect($hasil)->reject(fn (array $cek): bool => $cek[0])->count();

        if ($jumlahBelum > 0) {
            $this->error("Belum siap: {$jumlahBelum} pemeriksaan perlu dibereskan.");

            return self::FAILURE;
        }

        $this->info('Semua pemeriksaan otomatis lolos.');

        return self::SUCCESS;
    }

    /**
     * @return array{bool, string}
     */
    private function periksaModeProduksi(): array
    {
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');

        return [$env === 'production' && ! $debug, "APP_ENV={$env}, APP_DEBUG=".($debug ? 'true' : 'false')];
    }

    /**
     * @return array{bool, string}
     */
    private function periksaMigrasi(Migrator $migrator): array
    {
        $berkas = array_keys($migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]));
        $tertunda = count(array_diff($berkas, $migrator->getRepository()->getRan()));

        return [$tertunda === 0, $tertunda === 0 ? 'Semua migrasi sudah dijalankan' : "{$tertunda} migrasi belum dijalankan"];
    }

    /**
     * @return array{bool, string}
     */
    private function periksaPassword(): array
    {
        $akun = User::query()
            ->where('aktif', true)
            ->orderBy('username')
            ->get(['id', 'username', 'password', 'wajib_ganti_password'])
            ->filter(fn (User $user): bool => $user->wajib_ganti_password || Hash::check(UserSeeder::DEFAULT_PASSWORD, $user->password))
            ->pluck('username');

        return [$akun->isEmpty(), $akun->isEmpty() ? 'Semua akun aktif sudah mengganti password' : 'Belum diganti: '.$akun->implode(', ')];
    }

    /**
     * Snapshot cuaca dipakai sebagai bukti karena hanya ditulis oleh tugas terjadwal.
     *
     * @return array{bool, string}
     */
    private function periksaScheduler(): array
    {
        $terakhir = CuacaSnapshot::query()->max('updated_at');

        if ($terakhir === null) {
            return [false, 'Belum ada snapshot cuaca'];
        }

        $waktu = Carbon::parse($terakhir);

        return [
            $waktu->greaterThanOrEqualTo(now()->subMinutes(self::BATAS_SCHEDULER_MENIT)),
            'Snapshot cuaca terakhir '.$this->formatWib($waktu),
        ];
    }

    /**
     * @return array{bool, string}
     */
    private function periksaBackup(): array
    {
        $terbaru = collect(File::glob(storage_path('app/backup/*.sql')))
            ->filter(fn (string $path): bool => File::size($path) > 0)
            ->map(fn (string $path): int => File::lastModified($path))
            ->max();

        if ($terbaru === null) {
            return [false, 'Tidak ada berkas .sql di storage/app/backup'];
        }

        $waktu = Carbon::createFromTimestamp($terbaru);

        return [
            $waktu->greaterThanOrEqualTo(now()->subHours(self::BATAS_BACKUP_JAM)),
            'Backup terakhir '.$this->formatWib($waktu),
        ];
    }

    private function formatWib(Carbon $waktu): string
    {
        return $waktu->copy()->timezone(config('whms_risk.zona_waktu'))->format('d/m/Y H:i').' WIB';
    }
}
