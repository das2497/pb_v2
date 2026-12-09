<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The route a shop goes out on for one order time.
 */
class ShopRoute extends Model
{
    protected $table = 'shop_routes';

    protected $fillable = ['shop_id', 'order_time_id', 'route_id'];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shops::class, 'shop_id');
    }

    public function orderTime(): BelongsTo
    {
        return $this->belongsTo(OrderTime::class, 'order_time_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Routes::class, 'route_id');
    }
}
