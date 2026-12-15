<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTiketKendalaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPegawai() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul kendala wajib diisi.',
            'judul.max' => 'Judul kendala maksimal 150 karakter.',
            'deskripsi.required' => 'Penjelasan kendala wajib diisi.',
            'deskripsi.max' => 'Penjelasan kendala maksimal 2000 karakter.',
        ];
    }
}
