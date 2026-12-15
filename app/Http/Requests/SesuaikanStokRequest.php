<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SesuaikanStokRequest extends FormRequest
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
            'stok_fisik' => ['required', 'integer', 'min:0', 'max:1000000'],
            'keterangan' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'stok_fisik' => 'stok hasil hitung',
            'keterangan' => 'alasan penyesuaian',
        ];
    }
}
