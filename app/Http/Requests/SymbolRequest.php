<?php

namespace App\Http\Requests;

use App\Helpers\Rounding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request validation untuk Symbol
 * Validasi nama unique, contract size, dan rounding strategy
 */
class SymbolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $symbolId = $this->route('symbol');
        
        return [
            'name' => [
                'required',
                'string',
                'max:10',                                           // Max 10 karakter
                Rule::unique('symbols', 'name')->ignore($symbolId)  // Unique kecuali saat update
            ],
            'contract_size' => 'required|integer',                  // Contract size harus integer
            'rounding' => ['required', Rule::in(Rounding::values())], // Harus salah satu dari enum rounding
        ];
    }
}