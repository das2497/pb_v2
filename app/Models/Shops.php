<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Shops extends Model
{
    use HasFactory;
    protected $table = 'shops';

    protected $fillable = [
        'name',
        'sinhala_name',
        'branch_code',
        'email',
        'contact',
        'price_range',
        'order_time',
        'morning_route',
        'morning_route_id',
        'evening_route',
        'evening_route_id',
        'beverage_route',
        'beverage_route_id',
        'type',
    ];

    /**
     * Legacy columns still written on every save so the reports that read
     * them keep working until they move to shop_routes.
     */
    public const LEGACY_ROUTE_COLUMNS = [
        'Morning' => 'morning_route',
        'Evening' => 'evening_route',
        'Beverage' => 'beverage_route',
    ];

    public function allowedOrderTimes(): array
    {
        return self::parseOrderTimes($this->order_time);
    }

    /**
     * shops.order_time holds the order times a shop has a route for, as a
     * comma-separated list ("Morning,Evening"), kept in step with
     * shop_routes by syncRoutes(). 'All'/'Both' are legacy values from
     * before shop_routes and still mean every order time. An empty value
     * means no route at all, so no order time.
     */
    public static function parseOrderTimes(?string $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        if ($value === 'All' || $value === 'Both') {
            return OrderTime::orderBy('id')->pluck('name')->all();
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), fn ($time) => $time !== ''));
    }

    public function shopRoutes(): HasMany
    {
        return $this->hasMany(ShopRoute::class, 'shop_id');
    }

    /**
     * Route id per order time id, for the shop form.
     */
    public function routeIdsByOrderTime(): array
    {
        return $this->shopRoutes()->pluck('route_id', 'order_time_id')->all();
    }

    /**
     * Save the shop's route for every order time and derive order_time
     * from them. $routeIds is keyed by order_time id; an empty value
     * clears that order time. A route whose time is not that order time
     * is ignored.
     */
    public function syncRoutes(array $routeIds): void
    {
        $orderTimes = OrderTime::orderBy('id')->get();
        $routes = Routes::whereIn('id', array_filter($routeIds))->get()->keyBy('id');

        DB::transaction(function () use ($orderTimes, $routes, $routeIds) {
            $times = [];

            foreach ($orderTimes as $orderTime) {
                $route = $routes->get($routeIds[$orderTime->id] ?? null);
                if ($route && $route->time !== $orderTime->name) {
                    $route = null;
                }

                if ($route) {
                    ShopRoute::updateOrCreate(
                        ['shop_id' => $this->id, 'order_time_id' => $orderTime->id],
                        ['route_id' => $route->id]
                    );
                    $times[] = $orderTime->name;
                } else {
                    ShopRoute::where('shop_id', $this->id)->where('order_time_id', $orderTime->id)->delete();
                }

                $column = self::LEGACY_ROUTE_COLUMNS[$orderTime->name] ?? null;
                if ($column !== null) {
                    $this->{$column} = $route ? $route->name : 'none';
                    $this->{$column . '_id'} = $route?->id;
                }
            }

            $this->order_time = implode(',', $times);
            $this->save();
        });
    }

    /**
     * Recompute order_time from the shop_routes rows that are left, e.g.
     * after a route was deleted and its rows cascaded away.
     */
    public function refreshOrderTimeFromRoutes(): void
    {
        $this->order_time = $this->shopRoutes()
            ->join('order_times', 'order_times.id', '=', 'shop_routes.order_time_id')
            ->orderBy('order_times.id')
            ->pluck('order_times.name')
            ->implode(',');
        $this->save();
    }

    public function morningRoute(): BelongsTo
    {
        return $this->belongsTo(Routes::class, 'morning_route_id');
    }

    public function eveningRoute(): BelongsTo
    {
        return $this->belongsTo(Routes::class, 'evening_route_id');
    }

    public function beverageRoute(): BelongsTo
    {
        return $this->belongsTo(Routes::class, 'beverage_route_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Orders::class, 'shop_id');
    }

    /**
     * Via the typed, FK-constrained pivot columns added in Phase 1
     * (rep_id_int/shop_id_int) — not the legacy unconstrained string
     * columns, which the Phase 1 backfill found to be substantially stale.
     */
    public function reps(): BelongsToMany
    {
        return $this->belongsToMany(Rep::class, 'rep_assign_shops', 'shop_id_int', 'rep_id_int');
    }

    /**
     * Matched on `email`, not a FK — shops has no user_id column.
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'email', 'email');
    }
}
