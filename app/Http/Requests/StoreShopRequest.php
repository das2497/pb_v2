<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShopRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required',
            'name_sinhala' => 'required',
            'branch_code' => 'required',
            'email' => 'required',
            'contact' => 'required',
            'price_range' => 'required',
            ...ShopRoutesRules::rules(),
            'type' => 'required',
            'password' => 'required',
        ];
    }
}
