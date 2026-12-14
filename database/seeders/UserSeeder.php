<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Lima akun dinas bawaan (password awal: juanda123). Akun yang sudah ada tidak ditimpa,
 * sehingga password yang telah diganti tetap aman saat seeder dijalankan ulang.
 */
class UserSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'juanda123';

    /**
     * @var list<array{username: string, namalengkap: string, jabatan: string, role: string}>
     */
    private const ACCOUNTS = [
        ['username' => 'admin', 'namalengkap' => 'Admin Utama', 'jabatan' => 'Administrator', 'role' => 'admin'],
        ['username' => 'amc', 'namalengkap' => 'Apron Movement Control (AMC)', 'jabatan' => 'Unit AMC', 'role' => 'pegawai'],
        ['username' => 'pk', 'namalengkap' => 'Airport Rescue & Fire Fighting (PK / ARFF)', 'jabatan' => 'Unit PK / ARFF', 'role' => 'pegawai'],
        ['username' => 'safety', 'namalengkap' => 'Safety Management System (SMS)', 'jabatan' => 'Unit Safety / SMS', 'role' => 'pegawai'],
        ['username' => 'security', 'namalengkap' => 'Airport Security (Avsec)', 'jabatan' => 'Unit Security / Avsec', 'role' => 'pegawai'],
    ];

    public function run(): void
    {
        $hashedPassword = Hash::make(self::DEFAULT_PASSWORD);

        foreach (self::ACCOUNTS as $account) {
            User::firstOrCreate(
                ['username' => $account['username']],
                [...$account, 'password' => $hashedPassword, 'wajib_ganti_password' => true, 'aktif' => 1],
            );
        }
    }
}
