<?php

namespace App\Http\Requests;

use App\Support\GridCode;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Admin menyesuaikan titik pengamatan P1–P9 setelah dikonfirmasi dengan aerodrome chart (PRD v2.1 FR-3.1).
 * Cakupan diisi daftar kode grid dipisah koma/spasi, mis. "F-4, G-4, G-5".
 */
class UpdateTitikPengamatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $coverage = preg_split('/[\s,;]+/', (string) $this->input('cakupan_grid', ''), -1, PREG_SPLIT_NO_EMPTY);

        $this->merge([
            'grid' => GridCode::normalize($this->input('grid')),
            'cakupan_grid' => array_values(array_unique(array_map(fn (string $grid): string => (string) GridCode::normalize($grid), $coverage))),
            'aktif' => $this->boolean('aktif'),
            'terkonfirmasi' => $this->boolean('terkonfirmasi'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $validGrid = function (string $attribute, mixed $value, Closure $fail): void {
            if (! GridCode::isValid(is_string($value) ? $value : null)) {
                $fail("Kode grid \"{$value}\" tidak ada di gridmap (A–L × 1–29).");
            }
        };

        return [
            'nama' => ['required', 'string', 'max:150'],
            'grid' => ['required', 'string', $validGrid],
            'fokus' => ['nullable', 'string', 'max:255'],
            'cakupan_grid' => ['required', 'array', 'min:1', 'max:60'],
            'cakupan_grid.*' => ['string', $validGrid],
            'aktif' => ['boolean'],
            'terkonfirmasi' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cakupan_grid.required' => 'Cakupan grid wajib diisi minimal satu grid.',
        ];
    }
}
