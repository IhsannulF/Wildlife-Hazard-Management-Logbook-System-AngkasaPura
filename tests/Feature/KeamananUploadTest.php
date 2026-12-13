<?php

namespace Tests\Feature;

use App\Models\FormField;
use App\Models\FotoLaporan;
use App\Models\JenisSatwa;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Semua jalur unggah foto hanya menerima gambar asli dan menyimpannya dengan nama & ekstensi buatan sistem.
 */
class KeamananUploadTest extends TestCase
{
    use DatabaseTransactions;

    private const PHP_CODE = '<?php echo "uji unggah"; ?>';

    private ?string $temporaryPublicPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        if ($this->temporaryPublicPath !== null) {
            File::deleteDirectory($this->temporaryPublicPath);
        }

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function gambarDiizinkan(): array
    {
        return [
            'jpg' => ['bukti_inspeksi_20261212_061430.jpg', 'jpg'],
            'jpeg huruf besar' => ['IMG_0001.JPEG', 'jpg'],
            'png' => ['foto.png', 'png'],
            'webp' => ['foto.webp', 'webp'],
            'nama bertitik' => ['foto.apron.2026.jpg', 'jpg'],
        ];
    }

    /**
     * Isi berkas berupa gambar sah, jadi yang diuji murni penolakan berdasarkan nama.
     *
     * @return array<string, array{string}>
     */
    public static function namaBerbahaya(): array
    {
        return [
            'php' => ['shell.php'],
            'php huruf campuran' => ['shell.PhP'],
            'php5' => ['shell.php5'],
            'phtml' => ['shell.phtml'],
            'phar' => ['shell.phar'],
            'pht' => ['shell.pht'],
            'html' => ['halaman.html'],
            'svg' => ['gambar.svg'],
            'htaccess' => ['.htaccess'],
            'double extension php.jpg' => ['foto.php.jpg'],
            'double extension jpg.php' => ['foto.jpg.php'],
            'double extension phtml.png' => ['foto.phtml.png'],
            'titik koma' => ['foto.php;.jpg'],
            'spasi di akhir' => ['foto.php .jpg'],
            'tanpa ekstensi' => ['foto'],
        ];
    }

    #[DataProvider('gambarDiizinkan')]
    public function test_form_menyimpan_gambar_sah_dengan_nama_buatan_sistem(string $name, string $extension): void
    {
        $pegawai = $this->pegawai();

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $this->formPayload($this->gambar($name)))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.berita-acara'));

        $this->assertStoredName($this->fotoMilik($pegawai), 'satwa', $extension, $name);
    }

    #[DataProvider('gambarDiizinkan')]
    public function test_sinkron_offline_menyimpan_gambar_sah_dengan_nama_buatan_sistem(string $name, string $extension): void
    {
        $pegawai = $this->pegawai();

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $this->offlinePayload($name, $this->gambar($name)->getContent()))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertStoredName($this->fotoMilik($pegawai), 'satwa', $extension, $name);
    }

    #[DataProvider('namaBerbahaya')]
    public function test_form_menolak_nama_berbahaya_tanpa_menyimpan_laporan(string $name): void
    {
        $pegawai = $this->pegawai();
        $file = UploadedFile::fake()->createWithContent($name, $this->gambar('asli.jpg')->getContent());

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $this->formPayload($file))
            ->assertSessionHasErrors('satwa.0.foto');

        $this->assertNothingStored($pegawai);
    }

    #[DataProvider('namaBerbahaya')]
    public function test_sinkron_offline_menolak_nama_berbahaya_dengan_422(string $name): void
    {
        $pegawai = $this->pegawai();

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $this->offlinePayload($name, $this->gambar('asli.jpg')->getContent()))
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertNothingStored($pegawai);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function isiPalsu(): array
    {
        return [
            'kode php polos' => [self::PHP_CODE],
            'magic byte jpeg lalu php' => ["\xFF\xD8\xFF\xE0\x00\x10JFIF\x00".self::PHP_CODE],
            'magic byte png lalu php' => ["\x89PNG\r\n\x1a\n".self::PHP_CODE],
            'gif' => [base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')],
        ];
    }

    #[DataProvider('isiPalsu')]
    public function test_form_menolak_isi_palsu_walau_nama_dan_mime_mengaku_jpeg(string $content): void
    {
        $pegawai = $this->pegawai();
        $file = UploadedFile::fake()->createWithContent('foto.jpg', $content)->mimeType('image/jpeg');

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $this->formPayload($file))
            ->assertSessionHasErrors(['satwa.0.foto' => 'Isi berkas bukan gambar JPG, PNG, atau WEBP yang valid.']);

        $this->assertNothingStored($pegawai);
    }

    #[DataProvider('isiPalsu')]
    public function test_sinkron_offline_menolak_isi_palsu_walau_mime_mengaku_jpeg(string $content): void
    {
        $pegawai = $this->pegawai();

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $this->offlinePayload('foto.jpg', $content))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Isi berkas bukan gambar JPG, PNG, atau WEBP yang valid.');

        $this->assertNothingStored($pegawai);
    }

    public function test_ekstensi_simpanan_mengikuti_isi_bukan_nama_kiriman(): void
    {
        $pegawai = $this->pegawai();
        $png = UploadedFile::fake()->createWithContent('foto.jpg', $this->gambar('asli.png')->getContent());

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $this->formPayload($png))
            ->assertSessionHasNoErrors();

        $this->assertStringEndsWith('.png', $this->fotoMilik($pegawai)->nama_file);
    }

    public function test_form_menolak_foto_lainnya_berbahaya(): void
    {
        $pegawai = $this->pegawai();
        $payload = $this->formPayload($this->gambar('foto.jpg'));
        $payload['foto_lainnya'] = [
            $this->gambar('aman.jpg'),
            UploadedFile::fake()->createWithContent('shell.php', self::PHP_CODE),
        ];

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $payload)
            ->assertSessionHasErrors('foto_lainnya.1');

        $this->assertNothingStored($pegawai);
    }

    public function test_form_menolak_berkas_berbahaya_dengan_indeks_bertitik(): void
    {
        $pegawai = $this->pegawai();
        $payload = $this->formPayload($this->gambar('foto.jpg'));
        $payload['satwa'] = [
            'a.b' => ['nama' => 'Burung Kuntul', 'lokasi' => [['grid' => 'K-10', 'jumlah' => 1]]],
            'a' => ['b' => ['foto' => UploadedFile::fake()->createWithContent('shell.php', self::PHP_CODE)]],
        ];

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $payload)
            ->assertSessionHasErrors('satwa.a.b.foto');

        $this->assertNothingStored($pegawai);
    }

    public function test_sinkron_offline_multipart_menolak_foto_lainnya_berbahaya(): void
    {
        $pegawai = $this->pegawai();
        $payload = $this->offlinePayload('foto.jpg', $this->gambar('foto.jpg')->getContent());
        $payload['foto_lainnya'] = [UploadedFile::fake()->createWithContent('shell.phtml', self::PHP_CODE)];

        $this->actingAs($pegawai)
            ->post(route('laporan.syncOffline'), $payload)
            ->assertUnprocessable();

        $this->assertNothingStored($pegawai);
    }

    public function test_sinkron_offline_tidak_memakai_indeks_kiriman_sebagai_path(): void
    {
        $pegawai = $this->pegawai();
        $payload = $this->offlinePayload('foto.jpg', $this->gambar('foto.jpg')->getContent());
        $payload['photos'] = ['/../../../keluar' => $payload['photos'][0]];

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $payload)
            ->assertOk();

        $this->assertStoredName($this->fotoMilik($pegawai), 'satwa', 'jpg', 'keluar');
    }

    public function test_sinkron_offline_menolak_base64_rusak(): void
    {
        $pegawai = $this->pegawai();
        $payload = $this->offlinePayload('foto.jpg', 'x');
        $payload['photos'][0]['data'] = 'data:image/jpeg;base64,@@bukan-base64@@';

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Data foto tidak valid atau rusak.');

        $this->assertNothingStored($pegawai);
    }

    public function test_draf_yang_ditolak_bisa_dikirim_ulang_setelah_foto_diperbaiki(): void
    {
        $pegawai = $this->pegawai();
        $payload = $this->offlinePayload('foto.php', self::PHP_CODE);
        $this->actingAs($pegawai)->postJson(route('laporan.syncOffline'), $payload)->assertUnprocessable();

        $perbaikan = $this->offlinePayload('foto.jpg', $this->gambar('foto.jpg')->getContent());
        $perbaikan['offline_sync_id'] = $payload['offline_sync_id'];
        $this->postJson(route('laporan.syncOffline'), $perbaikan)->assertOk()->assertJsonMissingPath('already_synced');
        $this->postJson(route('laporan.syncOffline'), $perbaikan)->assertOk()->assertJsonPath('already_synced', true);

        $this->assertSame(1, Laporan::where('user_id', $pegawai->id)->count());
        $this->assertStoredName($this->fotoMilik($pegawai), 'satwa', 'jpg', 'foto.jpg');
    }

    public function test_foto_melebihi_10_mb_ditolak_di_kedua_jalur(): void
    {
        $pegawai = $this->pegawai();
        $content = $this->gambar('foto.jpg')->getContent().str_repeat('0', 10 * 1024 * 1024);

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $this->formPayload(UploadedFile::fake()->createWithContent('foto.jpg', $content)))
            ->assertSessionHasErrors(['satwa.0.foto' => 'Ukuran foto maksimal 10 MB.']);
        $this->postJson(route('laporan.syncOffline'), $this->offlinePayload('foto.jpg', $content))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ukuran foto maksimal 10 MB.');

        $this->assertNothingStored($pegawai);
    }

    public function test_lebih_dari_10_foto_ditolak_di_kedua_jalur(): void
    {
        $pegawai = $this->pegawai();
        $form = $this->formPayload($this->gambar('foto.jpg'));
        $form['foto_lainnya'] = array_map(fn (int $i): UploadedFile => $this->gambar("foto{$i}.jpg"), range(1, 10));
        $offline = $this->offlinePayload('foto.jpg', $this->gambar('foto.jpg')->getContent());
        $offline['photos'] = array_fill(0, 11, $offline['photos'][0]);

        $this->actingAs($pegawai)->post(route('laporan.store'), $form)->assertSessionHasErrors();
        $this->postJson(route('laporan.syncOffline'), $offline)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Maksimal 10 foto per laporan.');

        $this->assertNothingStored($pegawai);
    }

    public function test_dimensi_gambar_berlebihan_ditolak(): void
    {
        $pegawai = $this->pegawai();
        // Header PNG sah berukuran 30.000 × 30.000 piksel tanpa data gambar.
        $chunk = 'IHDR'.pack('NNCCCCC', 30000, 30000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$chunk.pack('N', crc32($chunk));

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $this->offlinePayload('besar.png', $png))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Dimensi foto terlalu besar.');

        $this->assertNothingStored($pegawai);
    }

    public function test_berkas_sementara_yang_tidak_terbaca_ditolak_tanpa_error_server(): void
    {
        $pegawai = $this->pegawai();
        $file = new class(__FILE__, 'foto.jpg', null, null, true) extends UploadedFile
        {
            public function getPathname(): string
            {
                return parent::getPathname().'.terkunci';
            }

            public function getSize(): int
            {
                return 100;
            }

            public function isValid(): bool
            {
                return true;
            }
        };

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $this->formPayload($file))
            ->assertSessionHasErrors(['satwa.0.foto' => 'Foto tidak dapat dibaca oleh server. Silakan gunakan foto lain.']);

        $this->assertNothingStored($pegawai);
    }

    public function test_gridmap_admin_menolak_php_dan_menerima_gambar(): void
    {
        $images = $this->useTemporaryPublicPath();
        $field = FormField::create(['nama_field' => 'uji_gridmap_'.uniqid(), 'tipe' => 'grid', 'label' => 'Uji Gridmap', 'aktif' => false]);
        $admin = User::factory()->admin()->create();
        $payload = ['label' => 'Uji Gridmap', 'tipe' => 'grid'];

        $this->actingAs($admin)
            ->post(route('admin.manajemen.fields.update', $field->id), [...$payload, 'gridmap' => UploadedFile::fake()->createWithContent('shell.php', self::PHP_CODE)])
            ->assertSessionHasErrors('gridmap');
        $this->assertNull($field->refresh()->gridmap_path);
        $this->assertSame([], File::files($images));

        $this->post(route('admin.manajemen.fields.update', $field->id), [...$payload, 'gridmap' => $this->gambar('peta.png')])
            ->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('/^gridmap_[A-Za-z0-9]{40}\.png$/', $field->refresh()->gridmap_path);
        $this->assertFileExists($images.'/'.$field->gridmap_path);
    }

    public function test_katalog_satwa_menolak_ekstensi_aktif_berisi_gambar_dan_menerima_gambar(): void
    {
        $images = $this->useTemporaryPublicPath();
        $admin = User::factory()->admin()->create();
        $nama = 'Satwa Uji '.uniqid();
        $html = UploadedFile::fake()->createWithContent('foto.html', $this->gambar('asli.jpg')->getContent());

        $this->actingAs($admin)
            ->post(route('admin.manajemen.satwa.store'), ['nama' => $nama, 'foto' => $html])
            ->assertSessionHasErrors('foto');
        $this->assertDatabaseMissing('jenis_satwa', ['nama' => $nama]);

        $this->post(route('admin.manajemen.satwa.store'), ['nama' => $nama, 'foto' => $this->gambar('foto.jpg')])
            ->assertSessionHasNoErrors();
        $satwa = JenisSatwa::where('nama', $nama)->sole();
        $fotoAwal = $satwa->foto_path;
        $this->assertMatchesRegularExpression('/^satwa_[A-Za-z0-9]{40}\.jpg$/', $fotoAwal);

        $this->post(route('admin.manajemen.satwa.update', $satwa->id), ['nama' => $nama, 'foto' => $html])
            ->assertSessionHasErrors('foto');
        $this->assertSame($fotoAwal, $satwa->refresh()->foto_path);

        $this->post(route('admin.manajemen.satwa.update', $satwa->id), ['nama' => $nama, 'foto' => $this->gambar('baru.webp')])
            ->assertSessionHasNoErrors();
        $this->assertFileExists($images.'/'.$satwa->refresh()->foto_path);
        $this->assertStringEndsWith('.webp', $satwa->foto_path);
    }

    private function pegawai(): User
    {
        return User::factory()->create(['role' => 'pegawai']);
    }

    private function gambar(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 30);
    }

    private function fotoMilik(User $pegawai): FotoLaporan
    {
        return FotoLaporan::whereIn('laporan_id', Laporan::where('user_id', $pegawai->id)->select('id'))->sole();
    }

    private function assertStoredName(FotoLaporan $foto, string $folder, string $extension, string $originalName): void
    {
        $this->assertMatchesRegularExpression('/^[a-z]+(_\d+)+_[A-Za-z0-9]{40}\.'.$extension.'$/', $foto->nama_file);
        $this->assertStringNotContainsString(pathinfo($originalName, PATHINFO_FILENAME), $foto->nama_file);
        $this->assertSame(["uploads/{$folder}/{$foto->nama_file}"], Storage::disk('local')->allFiles());
    }

    private function assertNothingStored(User $pegawai): void
    {
        $this->assertDatabaseMissing('laporan', ['user_id' => $pegawai->id]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * Unggahan admin ditulis ke public/images; alihkan agar test tidak menyentuh folder aslinya.
     */
    private function useTemporaryPublicPath(): string
    {
        $this->temporaryPublicPath = storage_path('framework/testing/public_'.uniqid());
        File::ensureDirectoryExists($this->temporaryPublicPath.'/images');
        $this->app->usePublicPath($this->temporaryPublicPath);

        return $this->temporaryPublicPath.'/images';
    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(UploadedFile $foto): array
    {
        return [
            ...$this->isianLaporan(),
            'satwa' => [[
                'nama' => 'Burung Kuntul',
                'foto' => $foto,
                'lokasi' => [['grid' => 'K-10', 'jumlah' => 6]],
            ]],
        ];
    }

    /**
     * Bentuk yang sama dengan draf IndexedDB: kunci form datar dan foto base64.
     *
     * @return array<string, mixed>
     */
    private function offlinePayload(string $name, string $content): array
    {
        return [
            'offline_sync_id' => 'uji-upload-'.uniqid(),
            'payload' => [
                ...$this->isianLaporan(),
                'satwa[0][nama]' => 'Burung Kuntul',
                'satwa[0][lokasi][0][grid]' => 'K-10',
                'satwa[0][lokasi][0][jumlah]' => '6',
            ],
            'photos' => [[
                'field_name' => 'satwa[0][foto]',
                'name' => $name,
                'type' => 'image/jpeg',
                'data' => 'data:image/jpeg;base64,'.base64_encode($content),
            ]],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function isianLaporan(): array
    {
        return [
            'tanggal' => '2026-12-12',
            'jam' => '06:15',
            'nama_petugas' => 'Petugas AMC Lapangan',
            'unit_kerja' => 'Apron Movement Control (AMC)',
            'area_inspeksi' => 'Runway',
            'grid_lokasi' => 'K-10',
            'kondisi_cuaca' => 'Cerah',
            'tanda_tangan' => 'data:image/png;base64,sample_signature_data_for_test_1234567890',
            'ciri_ukuran' => 'Burung putih berkelompok',
            'kondisi_apron' => 'Kering',
            'aktivitas_satwa' => 'Mencari makan',
            'tindak_lanjut' => 'Telah ditangani',
            'detail_pengusiran' => 'Sirene patroli',
        ];
    }
}
