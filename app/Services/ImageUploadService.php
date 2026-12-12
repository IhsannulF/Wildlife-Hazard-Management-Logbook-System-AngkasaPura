<?php

namespace App\Services;

use finfo;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Satu pintu pemeriksaan gambar unggahan, dipakai form laporan, sinkronisasi offline, dan unggahan admin.
 * Nama, ekstensi, dan MIME kiriman klien tidak dipercaya: jenis gambar ditentukan dari isi berkas.
 */
class ImageUploadService
{
    public const MAX_KILOBYTES = 10240;

    public const MAX_FILES = 10;

    /**
     * Batas piksel agar gambar kecil berdimensi raksasa tidak menghabiskan memori saat PDF dibuat.
     */
    private const MAX_PIXELS = 52_000_000;

    /**
     * @var list<string>
     */
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * MIME hasil pembacaan isi berkas => ekstensi yang dipakai saat disimpan.
     *
     * @var array<string, string>
     */
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Ekstensi aktif yang ditolak di posisi mana pun dalam nama berkas, mis. "foto.php.jpg".
     */
    private const DANGEROUS_EXTENSION_PATTERN = '/\.\s*(?:php\d*|phps|phtml?|pht|phar|inc|shtml?|cgi|pl|py|rb|sh|aspx?|ashx|jspx?|cfm|htaccess|htpasswd|user\.ini|x?html?|svgz?|xml|m?js|exe|bat|cmd|dll|msi|ps1|vbs|hta|jar|war)(?=\W|$)/i';

    /**
     * Periksa seluruh berkas pada request, apa pun nama isiannya, sebelum ada data yang disimpan.
     *
     * @throws ValidationException
     */
    public function validateRequestFiles(Request $request, int $maxKilobytes = self::MAX_KILOBYTES): void
    {
        $files = Arr::dot($request->allFiles());

        if (count($files) > self::MAX_FILES) {
            throw ValidationException::withMessages([array_key_first($files) => $this->tooManyFilesMessage()]);
        }

        $errors = [];
        foreach ($files as $field => $file) {
            $error = $this->uploadedFileError($file, $maxKilobytes);
            if ($error !== null) {
                $errors[$field] = $error;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Baca foto base64 dari draf offline dengan pemeriksaan yang sama seperti unggahan biasa.
     *
     * @return list<array{field_name: string, binary: string}>
     *
     * @throws ValidationException
     */
    public function decodeOfflinePhotos(mixed $photos): array
    {
        if (! is_array($photos)) {
            return [];
        }

        if (count($photos) > self::MAX_FILES) {
            throw ValidationException::withMessages(['photos' => $this->tooManyFilesMessage()]);
        }

        $decoded = [];
        foreach (array_values($photos) as $index => $photo) {
            $data = is_array($photo) ? ($photo['data'] ?? '') : null;
            if ($data === '') {
                continue;
            }

            $name = is_array($photo) ? ($photo['name'] ?? 'photo.jpg') : null;
            $binary = is_string($data) ? $this->decodeBase64($data) : null;
            $error = is_string($name) && $binary !== null
                ? $this->nameError($name) ?? $this->contentError($binary, self::MAX_KILOBYTES)
                : 'Data foto tidak valid atau rusak.';

            if ($error !== null) {
                throw ValidationException::withMessages(["photos.{$index}" => $error]);
            }

            $fieldName = $photo['field_name'] ?? '';
            $decoded[] = [
                'field_name' => is_string($fieldName) ? $fieldName : '',
                'binary' => $binary,
            ];
        }

        return $decoded;
    }

    /**
     * Nama berkas acak buatan sistem dengan ekstensi sesuai isi gambar.
     *
     * @throws InvalidArgumentException bila isi berkas bukan gambar yang diizinkan
     */
    public function generateFilename(string $binary, string $prefix): string
    {
        $extension = $this->detectExtension($binary);
        if ($extension === null) {
            throw new InvalidArgumentException('Isi berkas bukan gambar yang diizinkan.');
        }

        return $prefix.'_'.Str::random(40).'.'.$extension;
    }

    private function uploadedFileError(UploadedFile $file, int $maxKilobytes): ?string
    {
        if (! $file->isValid()) {
            return 'Foto gagal diunggah. Silakan coba lagi.';
        }

        if ($file->getSize() > $maxKilobytes * 1024) {
            return $this->tooLargeMessage($maxKilobytes);
        }

        $nameError = $this->nameError($file->getClientOriginalName());
        if ($nameError !== null) {
            return $nameError;
        }

        // Antivirus server dapat mengunci berkas sementara yang dicurigai, sehingga isinya tidak terbaca.
        $binary = @file_get_contents($file->getPathname());

        return $binary === false
            ? 'Foto tidak dapat dibaca oleh server. Silakan gunakan foto lain.'
            : $this->contentError($binary, $maxKilobytes);
    }

    private function nameError(string $name): ?string
    {
        if (preg_match(self::DANGEROUS_EXTENSION_PATTERN, $name) === 1) {
            return 'Nama berkas foto mengandung ekstensi yang tidak diizinkan.';
        }

        if (! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
            return 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
        }

        return null;
    }

    private function contentError(string $binary, int $maxKilobytes): ?string
    {
        if (strlen($binary) > $maxKilobytes * 1024) {
            return $this->tooLargeMessage($maxKilobytes);
        }

        if ($this->detectExtension($binary) === null) {
            return 'Isi berkas bukan gambar JPG, PNG, atau WEBP yang valid.';
        }

        [$width, $height] = getimagesizefromstring($binary);

        return $width * $height > self::MAX_PIXELS ? 'Dimensi foto terlalu besar.' : null;
    }

    /**
     * Ekstensi dari isi berkas; null bila MIME tidak diizinkan atau header gambarnya tidak cocok.
     */
    private function detectExtension(string $binary): ?string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($binary);
        $image = @getimagesizefromstring($binary);

        if ($image === false || $image['mime'] !== $mime || $image[0] < 1 || $image[1] < 1) {
            return null;
        }

        return self::MIME_EXTENSIONS[$mime] ?? null;
    }

    private function decodeBase64(string $data): ?string
    {
        if (str_contains($data, ';base64,')) {
            $data = Str::after($data, ';base64,');
        }

        $binary = base64_decode($data, true);

        return $binary === false ? null : $binary;
    }

    private function tooLargeMessage(int $maxKilobytes): string
    {
        return 'Ukuran foto maksimal '.intdiv($maxKilobytes, 1024).' MB.';
    }

    private function tooManyFilesMessage(): string
    {
        return 'Maksimal '.self::MAX_FILES.' foto per laporan.';
    }
}
