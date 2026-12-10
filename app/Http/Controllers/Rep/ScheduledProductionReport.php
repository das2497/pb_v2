<?php

namespace App\Http\Controllers\Rep;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ScheduledProductionReport extends Controller
{
    public function index(Request $request)
    {
        $from = $request->filled('from') ? $request->input('from') : now()->toDateString();
        $to = $request->filled('to') ? $request->input('to') : now()->addDays(6)->toDateString();

        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        $selectedTimePeriods = $this->normalizeArray($request->input('time_periods', []));

        $products = $this->productTotals($from, $to, $selectedTimePeriods);
        $totals = $this->rangeTotals($from, $to, $selectedTimePeriods);

        return view('rep.scheduled-production-report', [
            'products' => $products,
            'from' => $from,
            'to' => $to,
            'orderCount' => $totals->order_count ?? 0,
            'shopCount' => $totals->shop_count ?? 0,
            'orderTimes' => DB::table('order_times')->orderBy('id')->pluck('name'),
            'selectedTimePeriods' => $selectedTimePeriods,
        ]);
    }

    /**
     * Every product due across Scheduled orders whose order_date falls in
     * [$from, $to] (and whose time_period is in $timePeriods, when given),
     * one row per order and product, so each shop's order date / time and
     * quantity show separately instead of being summed together. Scoped to
     * shops assigned to the logged-in rep, same as Rep\FinalReport's route
     * maps.
     */
    private function productTotals(string $from, string $to, array $timePeriods)
    {
        $query = DB::table('orders')
            ->join('carts', 'orders.unique_id', '=', 'carts.order_number')
            ->join('products', 'products.item_number', '=', 'carts.item_number')
            ->join('shops', 'orders.shop', '=', 'shops.branch_code')
            ->join('rep_assign_shops', 'rep_assign_shops.shop_id', '=', 'shops.id')
            ->join('reps', 'reps.id', '=', 'rep_assign_shops.rep_id')
            ->where('reps.email', Auth::user()->email)
            ->where('orders.status', 'Scheduled')
            ->whereBetween('orders.order_date', [$from, $to]);

        if (!empty($timePeriods)) {
            $query->whereIn('orders.time_period', $timePeriods);
        }

        return $query
            ->select(
                'orders.unique_id',
                'orders.order_date',
                'orders.time_period',
                'orders.shop as branch_code',
                DB::raw('COALESCE(shops.name, orders.shop) as shop_name'),
                'carts.item_number',
                'products.name_english',
                'products.category',
                DB::raw('SUM(carts.qty) as total_qty')
            )
            ->groupBy(
                'orders.unique_id',
                'orders.order_date',
                'orders.time_period',
                'orders.shop',
                'shops.name',
                'carts.item_number',
                'products.name_english',
                'products.category'
            )
            ->orderBy('products.category')
            ->orderBy('products.name_english')
            ->orderBy('orders.order_date')
            ->orderBy('orders.time_period')
            ->orderBy('shop_name')
            ->get();
    }

    /**
     * How many distinct Scheduled orders / shops (within the rep's assigned
     * shops, and matching the selected time periods, when given) fall in
     * the range, for the summary cards above the product table.
     */
    private function rangeTotals(string $from, string $to, array $timePeriods)
    {
        $query = DB::table('orders')
            ->join('shops', 'orders.shop', '=', 'shops.branch_code')
            ->join('rep_assign_shops', 'rep_assign_shops.shop_id', '=', 'shops.id')
            ->join('reps', 'reps.id', '=', 'rep_assign_shops.rep_id')
            ->where('reps.email', Auth::user()->email)
            ->where('orders.status', 'Scheduled')
            ->whereBetween('orders.order_date', [$from, $to]);

        if (!empty($timePeriods)) {
            $query->whereIn('orders.time_period', $timePeriods);
        }

        return $query
            ->selectRaw('COUNT(DISTINCT orders.unique_id) as order_count, COUNT(DISTINCT orders.shop) as shop_count')
            ->first();
    }

    private function normalizeArray($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        return $value ? [$value] : [];
    }
}
