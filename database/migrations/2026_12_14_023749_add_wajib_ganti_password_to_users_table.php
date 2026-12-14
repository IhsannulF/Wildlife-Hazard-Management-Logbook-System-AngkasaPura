<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Password bawaan seeder saat migrasi ini ditulis; sengaja tidak merujuk konstanta agar migrasi tetap.
     */
    private const DEFAULT_PASSWORD = 'juanda123';

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('wajib_ganti_password')->default(false)->after('password');
        });

        $userIds = DB::table('users')
            ->get(['id', 'password'])
            ->filter(fn (object $user): bool => Hash::check(self::DEFAULT_PASSWORD, $user->password))
            ->pluck('id');

        DB::table('users')->whereIn('id', $userIds)->update(['wajib_ganti_password' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('wajib_ganti_password');
        });
    }
};
