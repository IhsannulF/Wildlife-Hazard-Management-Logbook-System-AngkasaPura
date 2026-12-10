<?php

namespace Tests\Feature;

use App\Models\FormField;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Seeder data master: aman dijalankan ulang tanpa menimpa perubahan admin maupun menggandakan data.
 */
class DatabaseSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_membuat_ulang_field_form_yang_hilang_dengan_label_dan_pilihan_terkini(): void
    {
        FormField::where('nama_field', 'kondisi_cuaca')->delete();

        $this->seed(DatabaseSeeder::class);

        $field = FormField::where('nama_field', 'kondisi_cuaca')->sole();
        $this->assertSame('Kondisi Cuaca', $field->label);
        $this->assertSame(
            ['Cerah', 'Berawan', 'Hujan Ringan', 'Hujan Lebat', 'Berkabut'],
            $field->options()->orderBy('urutan')->pluck('nilai')->all(),
        );
    }

    public function test_seeder_membuat_akun_dinas_yang_hilang_dengan_password_bawaan(): void
    {
        User::where('username', 'security')->update(['username' => 'security-lama']);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check(UserSeeder::DEFAULT_PASSWORD, User::where('username', 'security')->sole()->password));
    }

    public function test_seeder_ulang_tidak_menimpa_perubahan_admin_maupun_menggandakan_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::where('username', 'admin')->update(['password' => Hash::make('rahasia-baru')]);
        FormField::where('nama_field', 'tindak_lanjut')->update(['label' => 'Label Ubahan Admin']);
        $jumlahSebelum = [User::count(), FormField::count(), FormField::withCount('options')->get()->sum('options_count')];

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check('rahasia-baru', User::where('username', 'admin')->sole()->password));
        $this->assertSame('Label Ubahan Admin', FormField::where('nama_field', 'tindak_lanjut')->value('label'));
        $this->assertSame($jumlahSebelum, [User::count(), FormField::count(), FormField::withCount('options')->get()->sum('options_count')]);
    }
}
