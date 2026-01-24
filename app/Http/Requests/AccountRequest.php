<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request validation untuk Account
 * Validasi input nama dan balance account
 */
class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:25',    // Nama account max 25 karakter
            'balance' => 'required|integer',       // Balance harus integer
        ];
    }
}