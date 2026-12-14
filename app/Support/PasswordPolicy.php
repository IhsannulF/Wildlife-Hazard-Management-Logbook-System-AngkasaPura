<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * Satu sumber aturan kekuatan password untuk halaman ganti password dan manajemen user.
 */
class PasswordPolicy
{
    public const MIN_LENGTH = 8;

    /**
     * Bcrypt hanya memproses 72 byte pertama; password yang lebih panjang ditolak agar tidak terpotong diam-diam.
     */
    private const MAX_LENGTH = 72;

    public const DESCRIPTION = 'Minimal 8 karakter, berisi huruf besar, huruf kecil, dan angka.';

    public static function rule(): Password
    {
        return Password::min(self::MIN_LENGTH)->max(self::MAX_LENGTH)->mixedCase()->numbers();
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $attribute): array
    {
        return [
            "{$attribute}.min" => 'Password minimal '.self::MIN_LENGTH.' karakter.',
            "{$attribute}.max" => 'Password maksimal '.self::MAX_LENGTH.' karakter.',
            "{$attribute}.password.mixed" => 'Password harus berisi huruf besar dan huruf kecil.',
            "{$attribute}.password.numbers" => 'Password harus berisi angka.',
        ];
    }
}
