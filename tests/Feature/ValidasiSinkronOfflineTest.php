<?php

namespace Tests\Feature;

use App\Models\FormField;
use App\Models\IdentifikasiSatwaAi;
use App\Models\Laporan;
use App\Models\MasterAlatDispersal;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Isian teks draf offline diperiksa seperti form web, tanpa menolak draf lama karena pengaturan admin berubah.
 */
class ValidasiSinkronOfflineTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakValid(): array
    {
        return [
            'nama petugas terlalu panjang' => [['nama_petugas' => str_repeat('a', 101)], 'Isian nama petugas maksimal 100 karakter.'],
            'cuaca terlalu panjang' => [['kondisi_cuaca' => str_repeat('a', 51)], 'Isian kondisi cuaca maksimal 50 karakter.'],
            'teks berupa array' => [['tindak_lanjut' => ['x']], 'Isian tindak lanjut harus berupa teks.'],
            'tanggal kosong' => [['tanggal' => null], 'Isian tanggal wajib ada.'],
            'tanggal palsu' => [['tanggal' => 'bukan-tanggal'], 'Isian tanggal bukan tanggal yang valid.'],
            'jam palsu' => [['jam' => '25:99'], 'Format isian jam tidak valid.'],
            'tanda tangan berupa url' => [['tanda_tangan' => 'https://contoh.test/lacak.png'], 'Format tanda tangan tidak valid.'],
            'satwa berupa teks' => [['satwa' => 'burung'], 'Format isian satwa tidak valid.'],
            'jumlah bukan bilangan' => [['satwa' => [['nama' => 'Kuntul', 'lokasi' => [['grid' => 'K-10', 'jumlah' => 'banyak']]]]], 'Isian jumlah satwa harus berupa bilangan bulat.'],
            'jumlah berlebihan' => [['satwa' => [['nama' => 'Kuntul', 'lokasi' => [['grid' => 'K-10', 'jumlah' => 100001]]]]], 'Nilai jumlah satwa maksimal 100000.'],
            'nama satwa terlalu panjang pada indeks bertitik' => [['satwa' => ['a.b' => ['nama' => str_repeat('a', 101), 'lokasi' => [['grid' => 'K-10', 'jumlah' => 1]]]]], 'Isian satwa.a.b.nama maksimal 100 karakter.'],
            'perilaku di luar daftar' => [['satwa' => [['nama' => 'Kuntul', 'lokasi' => [['grid' => 'K-10', 'jumlah' => 1, 'perilaku' => 'menari']]]]], 'Pilihan perilaku satwa tidak valid.'],
            'gps di luar rentang' => [['gps_lat' => '120'], 'Nilai gps lat di luar rentang yang diizinkan.'],
            'tanpa satwa dan foto' => [['satwa' => []], 'Laporan harus berisi minimal satu satwa atau satu foto.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('isianTidakValid')]
    public function test_isian_tidak_valid_ditolak_dengan_422_dan_pesan_jelas(array $overrides, string $message): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $this->draf($overrides))
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', $message);

        $this->assertDatabaseMissing('laporan', ['user_id' => $pegawai->id]);
    }

    public function test_offline_sync_id_tidak_valid_ditolak_dengan_422(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);

        foreach ([['array'], str_repeat('x', 65)] as $syncId) {
            $this->actingAs($pegawai)
                ->postJson(route('laporan.syncOffline'), [...$this->draf(), 'offline_sync_id' => $syncId])
                ->assertUnprocessable();
        }

        $this->assertDatabaseMissing('laporan', ['user_id' => $pegawai->id]);
    }

    public function test_nama_latin_dan_sumber_ai_dari_draf_browser_tersimpan(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $draf = $this->draf();
        unset($draf['payload']['satwa']);
        $draf['payload'] += [
            'satwa[0][nama]' => 'Burung Kuntul',
            'satwa[0][nama_latin]' => 'Egretta garzetta',
            'satwa[0][sumber_identifikasi]' => 'ai',
            'satwa[0][lokasi][0][jumlah]' => '2',
            'satwa[0][lokasi][0][grid]' => 'K-10',
        ];

        $this->actingAs($pegawai)->postJson(route('laporan.syncOffline'), $draf)->assertOk();

        $this->assertDatabaseHas('detail_satwa', [
            'laporan_id' => Laporan::where('user_id', $pegawai->id)->sole()->id,
            'nama_latin' => 'Egretta garzetta',
            'sumber_identifikasi' => 'ai',
        ]);
    }

    public function test_draf_milik_akun_lain_ditolak_dan_pemiliknya_tetap_dapat_mengirim(): void
    {
        $pembuat = User::factory()->create(['role' => 'pegawai']);
        $petugasLain = User::factory()->create(['role' => 'pegawai']);
        $draf = [...$this->draf(), 'owner_id' => (string) $pembuat->id];

        $this->actingAs($petugasLain)->postJson(route('laporan.syncOffline'), $draf)->assertConflict();
        $this->assertDatabaseMissing('laporan', ['offline_sync_id' => $draf['offline_sync_id']]);

        $this->actingAs($pembuat)->postJson(route('laporan.syncOffline'), $draf)->assertOk();
        $this->assertDatabaseHas('laporan', ['offline_sync_id' => $draf['offline_sync_id'], 'user_id' => $pembuat->id]);
    }

    public function test_riwayat_ai_terhubung_ke_laporan_hanya_bila_milik_petugas(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $milikSendiri = IdentifikasiSatwaAi::factory()->create(['user_id' => $pegawai->id, 'laporan_id' => null]);
        $milikLain = IdentifikasiSatwaAi::factory()->create(['user_id' => User::factory()->create()->id, 'laporan_id' => null]);

        foreach ([$milikSendiri, $milikLain] as $riwayat) {
            $this->actingAs($pegawai)
                ->postJson(route('laporan.syncOffline'), $this->draf(['ai_identifikasi_id' => (string) $riwayat->id]))
                ->assertOk();
        }

        $this->assertSame($pegawai->id, $milikSendiri->fresh()->laporan?->user_id);
        $this->assertNull($milikLain->fresh()->laporan_id);
    }

    public function test_draf_lama_tetap_diterima_setelah_admin_mengubah_pengaturan(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $alat = MasterAlatDispersal::create(['nama_alat' => 'Alat Uji', 'kategori' => 'Akustik', 'satuan' => 'kali', 'stok_tersedia' => 1, 'aktif' => false]);
        $nama = 'uji_pilihan_'.uniqid();
        $field = FormField::create(['nama_field' => $nama, 'tipe' => 'dropdown', 'label' => 'Uji Pilihan', 'wajib' => true, 'aktif' => true]);
        $field->syncOptionsFromText("Baru 1\nBaru 2");
        FormField::create(['nama_field' => 'uji_wajib_'.uniqid(), 'tipe' => 'text', 'label' => 'Isian Wajib Baru', 'wajib' => true, 'aktif' => true]);

        $this->actingAs($pegawai)
            ->postJson(route('laporan.syncOffline'), $this->draf(['pengusiran_alat_id' => (string) $alat->id, $nama => 'Pilihan Lama']))
            ->assertOk();

        $laporan = Laporan::where('user_id', $pegawai->id)->sole();
        $this->assertSame('Pilihan Lama', $laporan->extra_data[$nama]);
        $this->assertDatabaseMissing('tindakan_pengusiran', ['laporan_id' => $laporan->id]);
    }

    public function test_form_web_menolak_teks_melebihi_kolom_tanpa_error_server(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $payload = $this->draf(['nama_petugas' => str_repeat('a', 101)])['payload'];

        $this->actingAs($pegawai)
            ->post(route('laporan.store'), $payload)
            ->assertSessionHasErrors('nama_petugas');

        $this->assertDatabaseMissing('laporan', ['user_id' => $pegawai->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{offline_sync_id: string, payload: array<string, mixed>}
     */
    private function draf(array $overrides = []): array
    {
        return [
            'offline_sync_id' => 'uji-validasi-'.uniqid(),
            'payload' => array_merge([
                'tanggal' => '2026-12-12',
                'jam' => '06:15',
                'nama_petugas' => 'Petugas AMC Lapangan',
                'unit_kerja' => 'Apron Movement Control (AMC)',
                'area_inspeksi' => 'Runway',
                'grid_lokasi' => 'K-10',
                'kondisi_cuaca' => 'Cerah',
                'tanda_tangan' => 'data:image/png;base64,sample_signature_data_for_test_1234567890',
                'kondisi_apron' => 'Kering',
                'tindak_lanjut' => 'Telah ditangani',
                'detail_pengusiran' => 'Sirene patroli',
                'satwa' => [['nama' => 'Burung Kuntul', 'lokasi' => [['grid' => 'K-10', 'jumlah' => 6]]]],
            ], $overrides),
        ];
    }
}
