<?php

namespace App\Http\Requests;

/**
 * The shop form's route dropdowns: one per order time, posted as
 * routes[<order_time id>] = <route id>, empty for none. A shop's order
 * times follow from the routes it has, so at least one route is needed
 * or the shop could never order.
 */
class ShopRoutesRules
{
    public static function rules(): array
    {
        return [
            'routes' => ['required', 'array', function ($attribute, $value, $fail) {
                if (!array_filter((array) $value)) {
                    $fail('Select a route for at least one order time.');
                }
            }],
            'routes.*' => 'nullable|integer|exists:routes,id',
        ];
    }
}
