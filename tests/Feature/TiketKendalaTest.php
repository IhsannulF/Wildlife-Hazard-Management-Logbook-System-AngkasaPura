<?php

namespace Tests\Feature;

use App\Models\TiketKendala;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TiketKendalaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pegawai_membuat_tiket_atas_namanya_dengan_status_baru(): void
    {
        $pegawai = User::factory()->create();

        $this->actingAs($pegawai)->post(route('kendala.store'), [
            'judul' => 'Foto gagal diunggah',
            'deskripsi' => 'Muncul pesan galat saat memilih foto.',
            'status' => 'selesai',
            'user_id' => User::factory()->create()->id,
        ])->assertRedirect(route('kendala.index'))->assertSessionHas('sukses');

        $this->assertDatabaseHas('tiket_kendala', ['judul' => 'Foto gagal diunggah', 'user_id' => $pegawai->id, 'status' => 'baru']);
    }

    public function test_tiket_kosong_ditolak_dengan_pesan_yang_jelas(): void
    {
        $this->actingAs(User::factory()->create())->post(route('kendala.store'), [])
            ->assertSessionHasErrors(['judul' => 'Judul kendala wajib diisi.', 'deskripsi' => 'Penjelasan kendala wajib diisi.']);
    }

    public function test_pegawai_hanya_melihat_tiketnya_sendiri_beserta_tanggapan(): void
    {
        $pegawai = User::factory()->create();
        TiketKendala::factory()->selesai()->for($pegawai)->create(['judul' => 'Tiket milik saya', 'tanggapan' => 'Silakan coba lagi.']);
        TiketKendala::factory()->create(['judul' => 'Tiket pegawai lain']);

        $this->actingAs($pegawai)->get(route('kendala.index'))
            ->assertOk()
            ->assertSee('Tiket milik saya')
            ->assertSee('Silakan coba lagi.')
            ->assertDontSee('Tiket pegawai lain');
    }

    public function test_admin_menyelesaikan_tiket_lalu_membukanya_kembali(): void
    {
        $admin = User::factory()->admin()->create();
        $tiket = TiketKendala::factory()->create();

        $this->actingAs($admin)->put(route('admin.kendala.update', $tiket), ['status' => 'selesai', 'tanggapan' => 'Sudah diperbaiki.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('selesai', $tiket->refresh()->status);
        $this->assertNotNull($tiket->selesai_pada);

        $this->actingAs($admin)->put(route('admin.kendala.update', $tiket), ['status' => 'diproses', 'tanggapan' => 'Dicek ulang.']);

        $this->assertSame('diproses', $tiket->refresh()->status);
        $this->assertNull($tiket->selesai_pada);
    }

    public function test_tiket_tidak_bisa_diselesaikan_tanpa_tanggapan(): void
    {
        $tiket = TiketKendala::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.kendala.update', $tiket), ['status' => 'selesai'])
            ->assertSessionHasErrors(['tanggapan' => 'Isi tanggapan sebelum menandai tiket selesai.']);

        $this->assertSame('baru', $tiket->fresh()->status);
    }

    public function test_pegawai_tidak_bisa_mengubah_status_tiket(): void
    {
        $pegawai = User::factory()->create();
        $tiket = TiketKendala::factory()->for($pegawai)->create();

        $this->actingAs($pegawai)->put(route('admin.kendala.update', $tiket), ['status' => 'selesai', 'tanggapan' => 'x'])
            ->assertRedirect(route('user.dashboard'));

        $this->assertSame('baru', $tiket->fresh()->status);
    }

    public function test_admin_memfilter_tiket_berdasarkan_status(): void
    {
        TiketKendala::factory()->create(['judul' => 'Tiket masih baru']);
        TiketKendala::factory()->selesai()->create(['judul' => 'Tiket sudah beres']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.kendala.index', ['status' => 'selesai']))
            ->assertOk()
            ->assertSee('Tiket sudah beres')
            ->assertDontSee('Tiket masih baru');
    }
}
