<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request validation untuk ChunkSetting
 * Validasi relasi account & symbol, delay, dan volume
 */
class ChunkSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_id' => 'required|exists:accounts,id',  // Harus ada di tabel accounts
            'symbol_id' => 'required|exists:symbols,id',    // Harus ada di tabel symbols
            'delay' => 'required|integer',                  // Delay dalam detik
            'volume' => 'required|integer',                 // Volume maksimum per chunk
        ];
    }
}