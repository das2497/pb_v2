<?php

namespace App\Http\Controllers\OrderAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShopRequest;
use App\Http\Requests\UpdateShopRequest;
use App\Models\OrderTime;
use App\Models\Routes;
use App\Models\ShopRoute;
use App\Models\Shops;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ShopProcess extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $datetime = Carbon::parse($today);
        $date = $datetime->format('Y-m-d');

        // One route dropdown per order time, so a newly added order time
        // gets its own dropdown on the shop form without a code change.
        $order_times = OrderTime::orderBy('id')->get();
        $routes_by_time = Routes::all()->groupBy('time');

        $shops = null;

        if ($request->has('search') && $request->search != '') {
            $shops = Shops::join('rep_assign_shops', 'shops.id', '=', 'rep_assign_shops.shop_id')
                ->join('reps', 'reps.id', '=', 'rep_assign_shops.rep_id')
                ->where('shops.name', 'like', '%' . $request->search . '%')
                ->select('shops.*', 'reps.name as rep_name')
                ->paginate(10);
        } else {
            $shops = Shops::join('rep_assign_shops', 'shops.id', '=', 'rep_assign_shops.shop_id')
                ->join('reps', 'reps.id', '=', 'rep_assign_shops.rep_id')
                ->select('shops.*', 'reps.name as rep_name')
                ->paginate(10);
        }

        $shop_routes = ShopRoute::whereIn('shop_id', $shops->pluck('id'))
            ->get()
            ->groupBy('shop_id')
            ->map(fn ($rows) => $rows->pluck('route_id', 'order_time_id')->all());

        return view('order-admin.add-shop', [
            'order_times' => $order_times,
            'routes_by_time' => $routes_by_time,
            'shop_routes' => $shop_routes,
            // Route name by id, for the per-order-time route columns.
            'route_names' => $routes_by_time->flatten()->pluck('name', 'id')->all(),
            'shops' => $shops,
            'date' => $date
        ]);
    }

    public function store(Request $request)
    {
        $request->validate((new StoreShopRequest())->rules());

        // One transaction, so a failure part-way never leaves a shop login
        // (users row) behind without its shop.
        DB::transaction(function () use ($request) {
            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'role' => 'shop',
                'password' => Hash::make($request->password)
            ]);

            $shop = Shops::create([
                'name' => $request->name,
                'sinhala_name' => $request->name_sinhala,
                'branch_code' => $request->branch_code,
                'email' => $request->email,
                'contact' => $request->contact,
                'price_range' => $request->price_range,
                'order_time' => '',
                'type' => $request->type,
                // The legacy route columns are NOT NULL with no default;
                // 'none' is what syncRoutes() below writes for an order
                // time without a route, and it overwrites these anyway.
                'morning_route' => 'none',
                'evening_route' => 'none',
            ]);

            // Saves the routes and derives order_time from them.
            $shop->syncRoutes($request->input('routes', []));
        });

        return redirect('/order-admin/add-shop')->with('success', 'Successfully Added!');
    }

    public function update(Request $request, $id)
    {
        $request->validate((new UpdateShopRequest())->rules());

        $shop = Shops::findOrFail($id);
        $shop->branch_code = $request->branch_code;
        $shop->email = $request->email;
        $shop->price_range = $request->price_range;
        $shop->type = $request->type;
        $shop->syncRoutes($request->input('routes', []));

        $user = User::where('email', '=', $request->email)->first();

        if ($user) {
            // Update user with matching name and role as 'shop'
            User::where('name', '=', $request->name)
                ->where('role', '=', 'shop')
                ->update([
                    'email' => $request->email
                ]);
        } else {
            // Create a new user with role 'shop'. Password is random and
            // never communicated — the shop uses "Forgot password" to set
            // their own (previously every auto-created account shared one
            // hardcoded password hash committed in source).
            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'role' => 'shop',
                'password' => Hash::make(Str::random(40)),
            ]);
        }


        return redirect()->back()->with('success', 'Shop updated successfully ');
    }
    
        function delete($id)
    {       
        $shop = Shops::findOrFail($id);
        $user = User::where('email', '=', $shop->email)->first();

        if ($user) {
            $user->delete();
        }

        // Without this, the shop's rep_assign_shops row dangles on a
        // shop_id that no longer exists (found via manual QA, 2026-10-10 -
        // the real dev dataset already had 190 such orphaned rows from
        // shop/rep deletes never cleaning this table up).
        DB::table('rep_assign_shops')->where('shop_id', $shop->id)->delete();

        $shop->delete();

        return redirect()->back()->with('success', 'Shop deleted successfully');
    }
}
