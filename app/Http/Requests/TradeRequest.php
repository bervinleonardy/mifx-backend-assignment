<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request validation untuk Trade
 * Validasi account, symbol, dan lot untuk pembuatan trade
 */
class TradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_id' => 'required|exists:accounts,id',  // Account harus ada
            'symbol' => 'required|string',                  // Symbol trading (EURUSD, dll)
            'lot' => 'required|numeric',                    // Lot bisa positif (BUY) atau negatif (SELL)
        ];
    }
}