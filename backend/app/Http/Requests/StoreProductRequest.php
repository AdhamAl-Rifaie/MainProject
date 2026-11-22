<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'image' => 'nullable|string',
        ];

        $rules['pharmacy_id'] = $this->user()?->role === User::ROLE_DEVELOPER
            ? 'required|integer|exists:pharmacies,id'
            : 'prohibited';

        return $rules;
    }
}
