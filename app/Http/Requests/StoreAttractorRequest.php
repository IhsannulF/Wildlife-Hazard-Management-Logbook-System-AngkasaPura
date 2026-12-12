<?php

namespace App\Http\Requests;

use App\Models\Attractor;
use App\Support\GridCode;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah/ubah attractor. Tanggal yang diisi berlaku untuk periode terakhir; periode sebelumnya tidak berubah.
 */
class StoreAttractorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $input = $this->input('cakupan_grid');
        $grids = preg_split('/[\s,;]+/', is_string($input) ? $input : '', -1, PREG_SPLIT_NO_EMPTY);

        $this->merge([
            'cakupan_grid' => array_values(array_unique(array_map(fn (string $grid): string => (string) GridCode::normalize($grid), $grids))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $today = now(config('whms_risk.zona_waktu'))->toDateString();
        $previousEnd = $this->route('attractor')?->periode()->latest('id')->skip(1)->first()?->nonaktif_sejak?->toDateString();

        return [
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', Rule::in(array_keys(Attractor::JENIS))],
            'cakupan_grid' => ['required', 'array', 'max:60'],
            'cakupan_grid.*' => ['string', function (string $attribute, mixed $value, Closure $fail): void {
                if (! GridCode::isValid($value)) {
                    $fail("Kode grid \"{$value}\" tidak ada di gridmap (A–L × 1–29).");
                }
            }],
            'aktif_sejak' => ['required', 'date', 'before_or_equal:'.$today, ...($previousEnd ? ['after_or_equal:'.$previousEnd] : [])],
            'nonaktif_sejak' => ['nullable', 'date', 'after_or_equal:aktif_sejak', 'before_or_equal:'.$today],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'file'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama attractor wajib diisi.',
            'jenis.required' => 'Jenis attractor wajib dipilih.',
            'cakupan_grid.required' => 'Isi minimal satu grid.',
            'cakupan_grid.max' => 'Maksimal 60 grid per attractor.',
            'aktif_sejak.required' => 'Tanggal mulai aktif wajib diisi.',
            'aktif_sejak.before_or_equal' => 'Tanggal mulai aktif tidak boleh di masa depan.',
            'aktif_sejak.after_or_equal' => 'Tanggal mulai aktif bertabrakan dengan periode sebelumnya.',
            'nonaktif_sejak.after_or_equal' => 'Tanggal nonaktif tidak boleh sebelum tanggal mulai aktif.',
            'nonaktif_sejak.before_or_equal' => 'Tanggal nonaktif tidak boleh di masa depan.',
        ];
    }
}
