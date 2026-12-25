<?php

namespace Tests\Feature\OrderAdmin;

use App\Models\OrderTime;
use App\Models\Routes;
use App\Models\ShopRoute;
use App\Models\Shops;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A shop's routes live in shop_routes, one per order time, and its order
 * times follow from them (the shop form has no Order Time choice any
 * more). The legacy morning/evening/beverage route columns are still
 * written so the reports that read them keep working.
 */
class ShopRoutesTest extends TestCase
{
    use RefreshDatabase;

    private OrderTime $morning;
    private OrderTime $evening;
    private OrderTime $beverage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'o_admin']));
        $this->morning = OrderTime::where('name', 'Morning')->firstOrFail();
        $this->evening = OrderTime::where('name', 'Evening')->firstOrFail();
        $this->beverage = OrderTime::create(['name' => 'Beverage']);
    }

    private function shopPayload(array $routes): array
    {
        return [
            'name' => 'Test Shop',
            'name_sinhala' => 'ටෙස්ට්',
            'branch_code' => 'BC-77',
            'email' => 'shop77@example.com',
            'contact' => '0771234567',
            'price_range' => 'Unit Price',
            'routes' => $routes,
            'type' => 'Outlet',
            'password' => 'secret123',
        ];
    }

    public function test_store_saves_routes_and_derives_order_times(): void
    {
        $morningRoute = Routes::factory()->create(['time' => 'Morning']);
        $beverageRoute = Routes::factory()->create(['time' => 'Beverage']);

        $this->post('/order-admin/add-shop', $this->shopPayload([
            $this->morning->id => $morningRoute->id,
            $this->evening->id => '',
            $this->beverage->id => $beverageRoute->id,
        ]))->assertSessionHas('success');

        $shop = Shops::where('branch_code', 'BC-77')->firstOrFail();

        $this->assertSame('Morning,Beverage', $shop->order_time);
        $this->assertSame(['Morning', 'Beverage'], $shop->allowedOrderTimes());
        $this->assertSame(2, ShopRoute::where('shop_id', $shop->id)->count());

        // Legacy columns, still read by the reports.
        $this->assertSame($morningRoute->name, $shop->morning_route);
        $this->assertSame($morningRoute->id, $shop->morning_route_id);
        $this->assertSame('none', $shop->evening_route);
        $this->assertNull($shop->evening_route_id);
        $this->assertSame($beverageRoute->name, $shop->beverage_route);
    }

    public function test_a_new_order_time_works_without_a_legacy_column(): void
    {
        $chips = OrderTime::create(['name' => 'Chips']);
        $chipsRoute = Routes::factory()->create(['time' => 'Chips']);

        $this->post('/order-admin/add-shop', $this->shopPayload([
            $chips->id => $chipsRoute->id,
        ]))->assertSessionHas('success');

        $shop = Shops::where('branch_code', 'BC-77')->firstOrFail();
        $this->assertSame(['Chips'], $shop->allowedOrderTimes());
        $this->assertDatabaseHas('shop_routes', ['shop_id' => $shop->id, 'order_time_id' => $chips->id, 'route_id' => $chipsRoute->id]);
    }

    public function test_store_needs_at_least_one_route(): void
    {
        $this->post('/order-admin/add-shop', $this->shopPayload([
            $this->morning->id => '',
            $this->evening->id => '',
        ]))->assertSessionHasErrors('routes');

        $this->assertDatabaseMissing('shops', ['branch_code' => 'BC-77']);
    }

    public function test_a_route_of_another_time_is_ignored(): void
    {
        $eveningRoute = Routes::factory()->create(['time' => 'Evening']);
        $morningRoute = Routes::factory()->create(['time' => 'Morning']);

        $this->post('/order-admin/add-shop', $this->shopPayload([
            $this->morning->id => $eveningRoute->id,
            $this->evening->id => $morningRoute->id,
        ]))->assertSessionHas('success');

        $shop = Shops::where('branch_code', 'BC-77')->firstOrFail();
        $this->assertSame('', $shop->order_time);
        $this->assertSame([], $shop->allowedOrderTimes());
    }

    public function test_update_replaces_routes_and_order_times(): void
    {
        $morningRoute = Routes::factory()->create(['time' => 'Morning']);
        $eveningRoute = Routes::factory()->create(['time' => 'Evening']);
        $shop = Shops::factory()->create(['order_time' => 'All']);
        $shop->syncRoutes([$this->morning->id => $morningRoute->id, $this->evening->id => $eveningRoute->id]);

        $this->put("/shops/{$shop->id}", [
            'branch_code' => $shop->branch_code,
            'email' => $shop->email,
            'price_range' => 'Unit Price',
            'routes' => [$this->morning->id => '', $this->evening->id => $eveningRoute->id],
            'type' => 'Outlet',
            'name' => $shop->name,
        ])->assertSessionHas('success');

        $shop->refresh();
        $this->assertSame(['Evening'], $shop->allowedOrderTimes());
        $this->assertSame('none', $shop->morning_route);
        $this->assertDatabaseMissing('shop_routes', ['shop_id' => $shop->id, 'order_time_id' => $this->morning->id]);
    }

    public function test_legacy_order_time_values_still_parse(): void
    {
        $all = OrderTime::orderBy('id')->pluck('name')->all();

        $this->assertSame($all, Shops::parseOrderTimes('All'));
        $this->assertSame($all, Shops::parseOrderTimes('Both'));
        $this->assertSame(['Evening'], Shops::parseOrderTimes('Evening'));
        $this->assertSame(['Morning', 'Evening'], Shops::parseOrderTimes('Morning, Evening'));
        $this->assertSame([], Shops::parseOrderTimes(''));
    }

    public function test_deleting_a_route_removes_that_order_time_from_its_shops(): void
    {
        $morningRoute = Routes::factory()->create(['time' => 'Morning']);
        $eveningRoute = Routes::factory()->create(['time' => 'Evening']);
        $shop = Shops::factory()->create();
        $shop->syncRoutes([$this->morning->id => $morningRoute->id, $this->evening->id => $eveningRoute->id]);

        $this->post("/order-admin/delete-route/{$eveningRoute->id}");

        $this->assertDatabaseMissing('routes', ['id' => $eveningRoute->id]);
        $this->assertSame(['Morning'], $shop->fresh()->allowedOrderTimes());
    }

    public function test_shop_list_has_a_route_column_per_order_time(): void
    {
        $chips = OrderTime::create(['name' => 'Chips']);
        $chipsRoute = Routes::factory()->create(['time' => 'Chips', 'name' => 'Chips Route A']);
        $shop = Shops::factory()->create();
        $shop->syncRoutes([$chips->id => $chipsRoute->id]);
        $rep = \App\Models\Rep::factory()->create();
        $this->post('/order-admin/rep-assign', ['rep_id' => $rep->id, 'shop_id' => $shop->id]);

        $this->get('/order-admin/add-shop')
            ->assertOk()
            ->assertSeeInOrder(['Morning Route', 'Evening Route', 'Beverage Route', 'Chips Route', 'Order Time'])
            ->assertSee('Chips Route A');

        // Once an order time is removed, its column goes with it.
        $this->beverage->delete();
        $this->get('/order-admin/add-shop')->assertOk()->assertDontSee('Beverage Route');
    }

    public function test_route_time_cannot_change_while_shops_use_it(): void
    {
        $route = Routes::factory()->create(['time' => 'Morning']);
        $shop = Shops::factory()->create();
        $shop->syncRoutes([$this->morning->id => $route->id]);

        $this->put("/order-admin/update-route/{$route->id}", [
            'index' => $route->index,
            'name' => $route->name,
            'type' => $route->type,
            'time' => 'Evening',
        ])->assertSessionHas('error');

        $this->assertSame('Morning', $route->fresh()->time);
    }
}
