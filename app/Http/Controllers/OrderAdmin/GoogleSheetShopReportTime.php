<?php

namespace App\Http\Controllers\OrderAdmin;

use App\Http\Controllers\Controller;
use App\Models\Logs;
use App\Models\OrderTime;
use App\Models\Products;
use App\Services\GoogleSheetExportService;
use App\Services\GoogleSheetSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Shop report -> Google Sheet for any order time added in order_times
 * (other than Morning/Evening/Beverage, which keep their own
 * controllers). Same sheet layout as GoogleSheetController5 (beverage):
 *
 *  - shops come from shop_routes for this order time, grouped by route
 *    type then route, so each route gets its own total column;
 *  - product rows are limited to items available for this order time;
 *  - orders are read with time_period = this order time's name.
 *
 * Each order time has its own spreadsheet ID, set on the Google Sheets
 * Setup page (report type shop_report_time_{id}). Until it is set the
 * button reports the misconfiguration instead of writing anywhere.
 */
class GoogleSheetShopReportTime extends Controller
{
    public function updateGoogleSheet(OrderTime $orderTime)
    {
        if (in_array($orderTime->name, GoogleSheetSettings::FIXED_SHOP_REPORT_TIMES, true)) {
            return back()->with('error', $orderTime->name . ' shop report has no Google Sheet refresh here.');
        }

        try {
            $googleSheetService = new GoogleSheetExportService(GoogleSheetSettings::orderTimeReportType($orderTime));
        } catch (\RuntimeException $e) {
            return back()->with('error', $orderTime->name . ' shop report spreadsheet is not configured. Set it in Google Sheets Setup.');
        }

        $currentDate = now()->toDateString();

        $all_shops_grouped = DB::table('shop_routes')
            ->join('shops', 'shops.id', '=', 'shop_routes.shop_id')
            ->join('routes', 'routes.id', '=', 'shop_routes.route_id')
            ->where('shop_routes.order_time_id', $orderTime->id)
            ->whereIn('routes.type', ['Normal', 'Special', 'PBD'])
            ->select('shops.*', 'routes.name as route_name', 'routes.id as route_id', 'routes.type as route_type')
            ->orderBy('routes.id')
            ->get()
            ->groupBy('route_type')
            ->map(fn ($group) => $group->groupBy('route_id'));

        $normal_shops = $all_shops_grouped->get('Normal', collect());
        $special_shops = $all_shops_grouped->get('Special', collect());
        $pbd_shops = $all_shops_grouped->get('PBD', collect());

        $products = Products::forPeriod($orderTime->name)
            ->orderBy('item_number', 'asc')
            ->get();

        $ordersData = DB::table('orders')
            ->join('carts', 'orders.unique_id', '=', 'carts.order_number')
            ->where('orders.time_period', '=', $orderTime->name)
            ->where('orders.status', '=', 'Processing')
            ->whereDate('orders.created_at', $currentDate)
            ->select('orders.shop as shop_code', 'carts.item_number', 'carts.qty', 'carts.remarke')
            ->get()
            ->keyBy(fn ($item) => $item->shop_code . '_' . $item->item_number);

        $data = $this->buildRows($normal_shops, $special_shops, $pbd_shops, $products, $ordersData);

        $googleSheetService->updateRow('Sheet1!A1', $data);

        Logs::create([
            'type' => 'Refresh ' . $orderTime->name . ' Shop Report',
            'message' => 'Ordering admin refreshed ' . $orderTime->name . ' shop report',
            'user' => Auth::user()->name,
        ]);

        return back()->with('success', 'Successfully updated ' . $orderTime->name . ' shop report!');
    }

    /**
     * Header row plus one row per product, same columns as the beverage
     * sheet. Public so the layout can be checked without calling Google.
     */
    public function buildRows($normal_shops, $special_shops, $pbd_shops, $products, $ordersData): array
    {
        $data = [];

        // Header row
        $header = ['#', 'Item Code', 'Item'];
        foreach ([[$normal_shops, 'Normal Route Total'], [$special_shops, 'Special Route Total'], [$pbd_shops, 'PBD Route Total']] as [$group, $label]) {
            foreach ($group as $shops) {
                foreach ($shops as $shop) {
                    $header[] = $shop->sinhala_name . ' (' . $shop->name . ')';
                    $header[] = 'Remark';
                }
                $header[] = $shops->first()->route_name;
            }
            $header[] = $label;
        }
        $header[] = 'Final Total';
        $data[] = $header;

        // Product rows
        foreach ($products as $index => $product) {
            $row = [$index + 1, $product->item_number, $product->name_sinhala];
            $finalTotal = 0;

            foreach ([$normal_shops, $special_shops, $pbd_shops] as $group) {
                $groupTotal = 0;
                foreach ($group as $shops) {
                    $routeQty = 0;
                    foreach ($shops as $shop) {
                        $order = $ordersData->get($shop->branch_code . '_' . $product->item_number);

                        $qty = $order ? ($order->qty ?? 0) : 0;
                        $remark = $order ? ($order->remarke ?? '') : '';

                        $groupTotal += $qty;
                        $routeQty += $qty;
                        $row[] = $qty ?: '';
                        $row[] = $remark;
                    }
                    $row[] = $routeQty ?: '';
                }
                $row[] = $groupTotal ?: '';
                $finalTotal += $groupTotal;
            }

            $row[] = $finalTotal ?: '';
            $data[] = $row;
        }

        return $this->cleanForJson($data);
    }

    /**
     * Recursively clean array data for valid UTF-8 to prevent json_encode
     * failures - same guard GoogleSheetController3/4 apply.
     */
    private function cleanForJson($data)
    {
        return array_map(function ($item) {
            if (is_array($item)) {
                return $this->cleanForJson($item);
            } elseif (is_string($item)) {
                return mb_convert_encoding($item, 'UTF-8', 'UTF-8');
            } elseif ($item === null) {
                return '';
            }

            return $item;
        }, $data);
    }
}
