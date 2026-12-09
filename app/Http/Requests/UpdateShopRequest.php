<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShopRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'branch_code' => 'required|string|max:255',
            'email' => 'required|email',
            'price_range' => 'required|string|max:255',
            ...ShopRoutesRules::rules(),
            'type' => 'required|string|max:255',
        ];
    }
}
