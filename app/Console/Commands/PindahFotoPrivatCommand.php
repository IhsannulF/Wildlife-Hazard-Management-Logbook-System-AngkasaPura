<?php

namespace App\Console\Commands;

use App\Models\FotoLaporan;
use App\Models\JenisSatwa;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PindahFotoPrivatCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'foto:pindah-privat';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memindahkan foto bukti lama dari disk publik ke disk privat; aman dijalankan ulang';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(FotoLaporan::DISK);
        // Foto katalog satwa memang publik, jadi tidak ikut dipindah.
        $catalogPaths = JenisSatwa::query()->whereNotNull('foto_path')->pluck('foto_path')->all();
        $moved = 0;
        $failed = 0;

        foreach (['uploads/satwa', 'uploads/extra'] as $directory) {
            foreach ($public->allFiles($directory) as $path) {
                if (in_array($path, $catalogPaths, true)) {
                    continue;
                }

                $checksum = $public->checksum($path);
                if (! $private->exists($path)) {
                    $private->writeStream($path, $public->readStream($path));
                }

                // Berkas asal hanya dihapus setelah salinannya terbukti identik.
                if ($checksum === false || ! $private->exists($path) || $private->checksum($path) !== $checksum || ! $public->delete($path)) {
                    $this->error("Gagal memindahkan {$path}; berkas asal dibiarkan.");
                    $failed++;

                    continue;
                }

                $moved++;
            }
        }

        $this->info("{$moved} foto dipindahkan, {$failed} gagal.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
