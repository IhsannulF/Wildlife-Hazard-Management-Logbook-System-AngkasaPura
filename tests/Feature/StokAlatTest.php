<?php

namespace Tests\Feature;

use App\Models\MasterAlatDispersal;
use App\Models\TindakanPengusiran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StokAlatTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tombol_catat_pengusiran_mengurangi_stok_dan_mengisi_kartu_stok(): void
    {
        $pegawai = User::factory()->create();
        $alat = $this->createBahan(stok: 10);

        $this->actingAs($pegawai)->post(route('pengusiran.store'), [
            'alat_id' => $alat->id,
            'waktu' => now(config('whms_risk.zona_waktu'))->subMinute()->format('Y-m-d\TH:i'),
            'grid' => 'K-10',
            'jumlah_digunakan' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertSame(7, $alat->fresh()->stok_tersedia);
        $this->assertDatabaseHas('mutasi_stok', ['alat_id' => $alat->id, 'jenis' => 'keluar', 'jumlah' => -3, 'stok_sesudah' => 7, 'user_id' => $pegawai->id]);
    }

    public function test_sinkron_offline_mengurangi_stok_satu_kali_sesuai_jumlah(): void
    {
        $pegawai = User::factory()->create();
        $alat = $this->createBahan(stok: 10);
        $draft = [
            'offline_sync_id' => 'stok-offline-1',
            'payload' => [
                'tanggal' => '2026-12-01',
                'jam' => '07:15',
                'aktivitas_satwa' => 'Burung di tepi runway',
                'satwa' => [['nama' => 'Kuntul', 'lokasi' => [['jumlah' => 2, 'grid' => 'K-10']]]],
                'pengusiran_alat_id' => (string) $alat->id,
                'pengusiran_jumlah' => '4',
            ],
        ];

        $this->actingAs($pegawai)->postJson(route('laporan.syncOffline'), $draft)->assertOk();
        $this->actingAs($pegawai)->postJson(route('laporan.syncOffline'), $draft);

        $this->assertSame(6, $alat->fresh()->stok_tersedia);
    }

    public function test_alat_tanpa_kelola_stok_tidak_berubah(): void
    {
        $alat = $this->createBahan(stok: 5, kelola: false);

        TindakanPengusiran::factory()->create(['alat_id' => $alat->id, 'jumlah_digunakan' => 2]);

        $this->assertSame(5, $alat->fresh()->stok_tersedia);
        $this->assertDatabaseMissing('mutasi_stok', ['alat_id' => $alat->id]);
    }

    public function test_pemakaian_melebihi_stok_tetap_tercatat_sebagai_minus(): void
    {
        $alat = $this->createBahan(stok: 1);

        TindakanPengusiran::factory()->create(['alat_id' => $alat->id, 'jumlah_digunakan' => 3]);

        $this->assertSame(-2, $alat->fresh()->stok_tersedia);
    }

    public function test_admin_menyesuaikan_stok_dan_melihatnya_di_kartu_stok(): void
    {
        $admin = User::factory()->admin()->create();
        $alat = $this->createBahan(stok: 5);

        $this->actingAs($admin)->post(route('admin.ai.pengusiran.stok.store', $alat), [
            'stok_fisik' => 20,
            'keterangan' => 'Penerimaan barang uji',
        ])->assertRedirect(route('admin.ai.pengusiran.stok.show', $alat));

        $this->assertSame(20, $alat->fresh()->stok_tersedia);
        $this->assertDatabaseHas('mutasi_stok', ['alat_id' => $alat->id, 'jenis' => 'penyesuaian', 'jumlah' => 15, 'user_id' => $admin->id]);
        $this->actingAs($admin)->get(route('admin.ai.pengusiran.stok.show', $alat))->assertOk()->assertSee('Penerimaan barang uji');
    }

    public function test_penyesuaian_tanpa_alasan_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        $alat = $this->createBahan(stok: 5);

        $this->actingAs($admin)->post(route('admin.ai.pengusiran.stok.store', $alat), ['stok_fisik' => 9])
            ->assertSessionHasErrors('keterangan');

        $this->assertSame(5, $alat->fresh()->stok_tersedia);
    }

    public function test_pegawai_tidak_bisa_menyesuaikan_stok(): void
    {
        $pegawai = User::factory()->create();
        $alat = $this->createBahan(stok: 5);

        $this->actingAs($pegawai)->post(route('admin.ai.pengusiran.stok.store', $alat), ['stok_fisik' => 99, 'keterangan' => 'x'])
            ->assertRedirect(route('user.dashboard'));

        $this->assertSame(5, $alat->fresh()->stok_tersedia);
    }

    public function test_admin_menambah_bahan_dengan_stok_awal_tercatat_di_kartu_stok(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.ai.pengusiran.alat.store'), [
            'nama_alat' => 'Cartridge Baru Uji',
            'kategori' => 'Piroteknik',
            'satuan' => 'Butir',
            'kelola_stok' => '1',
            'stok_tersedia' => 50,
            'stok_minimum' => 10,
        ])->assertSessionHasNoErrors();

        $alat = MasterAlatDispersal::where('nama_alat', 'Cartridge Baru Uji')->firstOrFail();
        $this->assertSame([true, 50, 10], [$alat->kelola_stok, $alat->stok_tersedia, $alat->stok_minimum]);
        $this->assertDatabaseHas('mutasi_stok', ['alat_id' => $alat->id, 'jumlah' => 50, 'keterangan' => 'Stok awal']);
    }

    public function test_halaman_admin_memperingatkan_stok_di_bawah_minimum_dan_merekap_bulan_terpilih(): void
    {
        $admin = User::factory()->admin()->create();
        $alat = $this->createBahan(stok: 100);
        $alat->update(['stok_minimum' => 95]);
        TindakanPengusiran::factory()->create(['alat_id' => $alat->id, 'jumlah_digunakan' => 4, 'waktu' => '2026-11-03 08:00:00']);
        TindakanPengusiran::factory()->create(['alat_id' => $alat->id, 'jumlah_digunakan' => 5, 'waktu' => '2026-11-30 23:00:00']);
        TindakanPengusiran::factory()->create(['alat_id' => $alat->id, 'jumlah_digunakan' => 7, 'waktu' => '2026-12-01 00:30:00']);

        $response = $this->actingAs($admin)->get(route('admin.ai.pengusiran.index', ['bulan' => '2026-11']));

        $response->assertOk();
        $response->assertSee('Stok di bawah batas minimum');
        $this->assertSame(9, (int) $response->viewData('pemakaianBulanan')[$alat->id]);
    }

    private function createBahan(int $stok, bool $kelola = true): MasterAlatDispersal
    {
        return MasterAlatDispersal::create([
            'nama_alat' => 'Cartridge Uji Stok',
            'kategori' => 'Piroteknik',
            'satuan' => 'Butir',
            'stok_tersedia' => $stok,
            'kelola_stok' => $kelola,
        ]);
    }
}
