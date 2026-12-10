<?php

namespace Tests\Feature\OrderAdmin;

use App\Models\Cart;
use App\Models\Orders;
use App\Models\Products;
use App\Models\Shops;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The report lists one row per scheduled order and product, with the shop's
 * name, order date and order time, instead of summing every shop together.
 */
class ScheduledProductionReportTest extends TestCase
{
    use RefreshDatabase;

    private function scheduleOrder(Shops $shop, Products $product, int $qty, string $date, string $period): void
    {
        $order = Orders::create([
            'unique_id' => uniqid('', true),
            'shop' => $shop->branch_code,
            'shop_id' => $shop->id,
            'total_price' => $qty * 10,
            'time_period' => $period,
            'status' => 'Scheduled',
            'order_date' => $date,
        ]);

        Cart::create([
            'item_number' => $product->item_number,
            'qty' => $qty,
            'price' => 10,
            'shop_bc_number' => $shop->branch_code,
            'order_number' => $order->unique_id,
        ]);
    }

    public function test_each_shops_order_is_its_own_row_with_shop_name_date_and_time(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'o_admin']));
        $product = Products::factory()->create();
        $shopA = Shops::factory()->create(['name' => 'Alpha Shop']);
        $shopB = Shops::factory()->create(['name' => 'Beta Shop']);

        $this->scheduleOrder($shopA, $product, 4, '2026-12-11', 'Morning');
        $this->scheduleOrder($shopB, $product, 3, '2026-12-12', 'Evening');

        $response = $this->get('/order-admin/scheduled-production-report?' . http_build_query([
            'from' => '2026-12-10',
            'to' => '2026-12-16',
        ]));

        $response->assertOk();
        $response->assertSeeInOrder(['Quantity', 'Shop', 'Order Date', 'Order Time']);
        $response->assertDontSee('Scheduled Orders</th>', false);
        $response->assertSeeInOrder(['Alpha Shop', '2026-12-11', 'Morning']);
        $response->assertSeeInOrder(['Beta Shop', '2026-12-12', 'Evening']);

        $rows = $response->viewData('products');
        $this->assertCount(2, $rows);
        $this->assertEqualsCanonicalizing([4, 3], $rows->pluck('total_qty')->map(fn ($q) => (int) $q)->all());
    }
}
