<?php

namespace App\Http\Requests;

use App\Models\TiketKendala;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTiketKendalaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(TiketKendala::STATUS))],
            'tanggapan' => ['nullable', 'required_if:status,selesai', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak dikenal.',
            'tanggapan.required_if' => 'Isi tanggapan sebelum menandai tiket selesai.',
            'tanggapan.max' => 'Tanggapan maksimal 2000 karakter.',
        ];
    }
}
