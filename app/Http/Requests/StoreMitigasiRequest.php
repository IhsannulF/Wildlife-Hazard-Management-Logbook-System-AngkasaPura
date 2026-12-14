<?php

namespace App\Http\Requests;

use App\Models\Mitigasi;
use App\Support\GridCode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMitigasiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('grid'))) {
            $this->merge(['grid' => GridCode::normalize($this->input('grid'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $today = now(config('whms_risk.zona_waktu'))->toDateString();
        $current = $this->route('mitigasi');

        return [
            'tanggal' => ['required', 'date', 'before_or_equal:'.$today],
            // Titik yang sudah dinonaktifkan tetap boleh dipertahankan saat mengubah catatan lama.
            'titik_pengamatan_id' => ['nullable', 'integer', 'prohibits:grid', Rule::exists('titik_pengamatan', 'id')->where(
                fn ($query) => $query->where('aktif', true)->orWhere('id', $current?->titik_pengamatan_id)
            )],
            'grid' => ['nullable', 'required_without:titik_pengamatan_id', 'string', 'regex:'.GridCode::REGEX],
            'jenis' => ['required', Rule::in(array_keys(Mitigasi::JENIS))],
            'petugas' => ['required', 'string', 'max:100'],
            'hasil' => ['required', Rule::in(array_keys(Mitigasi::HASIL))],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'no_laporan' => ['nullable', 'string', 'max:60', 'exists:laporan,no_laporan'],
            'foto_sebelum' => ['nullable', 'file'],
            'foto_sesudah' => ['nullable', 'file'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal mitigasi wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal mitigasi tidak boleh di masa depan.',
            'grid.required_without' => 'Isi grid atau pilih titik pengamatan.',
            'grid.regex' => 'Grid harus berformat A-1 sampai L-29.',
            'titik_pengamatan_id.prohibits' => 'Pilih salah satu saja: titik pengamatan atau grid.',
            'titik_pengamatan_id.exists' => 'Titik pengamatan tidak tersedia.',
            'jenis.required' => 'Jenis mitigasi wajib dipilih.',
            'petugas.required' => 'Nama petugas atau pelaksana wajib diisi.',
            'hasil.required' => 'Hasil mitigasi wajib dipilih.',
            'no_laporan.exists' => 'Nomor Berita Acara tidak ditemukan.',
        ];
    }
}
