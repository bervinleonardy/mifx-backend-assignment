<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChunkSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_id' => 'required|exists:accounts,id',
            'symbol_id' => 'required|exists:symbols,id',
            'delay' => 'required|integer',
            'volume' => 'required|integer',
        ];
    }
}