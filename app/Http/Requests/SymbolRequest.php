<?php

namespace App\Http\Requests;

use App\Helpers\Rounding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
                'max:10',
                Rule::unique('symbols', 'name')->ignore($symbolId)
            ],
            'contract_size' => 'required|integer',
            'rounding' => ['required', Rule::in(Rounding::values())],
        ];
    }
}