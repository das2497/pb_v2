<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One route per shop per order time. Replaces the fixed
     * morning_route / evening_route / beverage_route columns, which only
     * fit three order times: order_times is dynamic, so a shop needs a
     * route slot for every order time an admin adds.
     *
     * Step 1 of the move: the legacy columns stay and are still written on
     * every shop save, so the reports that read them keep working until
     * they are switched to this table one by one.
     *
     * A shop's order times now follow its routes (no separate "Order
     * Time" choice on the shop form): shops.order_time is recomputed here
     * as the comma-separated list of order times the shop has a route
     * for. Shops with no route that matches by name and time keep their
     * order_time untouched, so they can still order as before.
     */
    public function up(): void
    {
        Schema::create('shop_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('order_time_id')->constrained('order_times')->cascadeOnDelete();
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['shop_id', 'order_time_id']);
        });

        $legacyColumns = [
            'Morning' => 'morning_route',
            'Evening' => 'evening_route',
            'Beverage' => 'beverage_route',
        ];

        foreach ($legacyColumns as $time => $column) {
            if (!Schema::hasColumn('shops', $column)) {
                continue;
            }

            DB::statement("
                INSERT INTO shop_routes (shop_id, order_time_id, route_id, created_at, updated_at)
                SELECT s.id, ot.id, r.id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                FROM shops s
                JOIN order_times ot ON ot.name = ?
                JOIN routes r ON r.name = s.$column AND r.time = ot.name
            ", [$time]);
        }

        $orderTimeIds = DB::table('order_times')->orderBy('id')->pluck('id')->all();
        $shopTimes = DB::table('shop_routes')
            ->join('order_times', 'order_times.id', '=', 'shop_routes.order_time_id')
            ->select('shop_routes.shop_id', 'order_times.id as time_id', 'order_times.name as time_name')
            ->get()
            ->groupBy('shop_id');

        foreach ($shopTimes as $shopId => $rows) {
            $names = $rows->sortBy(fn ($row) => array_search($row->time_id, $orderTimeIds, true))
                ->pluck('time_name')
                ->implode(',');

            DB::table('shops')->where('id', $shopId)->update(['order_time' => $names]);
        }
    }

    /**
     * shops.order_time is left as the comma list: the legacy 'All' value
     * cannot be told apart from an explicit list after the fact.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_routes');
    }
};
