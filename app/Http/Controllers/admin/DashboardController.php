<?php

namespace App\Http\Controllers\admin;

use App\Models\VendorModel;
use App\Models\ProductModel;
use App\Models\OrderModel;
use App\Models\OrderProductsModel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor\PackageOrder;
use App\Models\Vendor\VendorPackage;
use App\Models\Vendor\YachtOrder;
use App\Models\Vendor\Yatch;
use Illuminate\Support\Facades\DB;
use SebastianBergmann\CodeCoverage\Report\Html\Dashboard;

class DashboardController extends Controller
{
    private function getFirstLastDate($date)
    {
        $datefrom = date("Y-m", strtotime($date)) . "-01";
        $dateto = date("Y-m-t", strtotime($date));

        return [$datefrom, $dateto];
    }

    /**
     * Display the dashboard.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function dashboard()
    {
        if (!get_user_permission('dashboard', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "Dashboard";


        $counts = DB::table('users')
            ->selectRaw("
            COUNT(CASE WHEN user_type_id = 3 THEN 1 END) AS total_vendors,
            COUNT(CASE WHEN user_type_id = 3 AND active = 1 THEN 1 END) AS active_vendors,
            COUNT(CASE WHEN user_type_id = 2 THEN 1 END) AS total_customers,
            (SELECT COUNT(*) FROM yatches) AS total_yatchs,
            (SELECT COUNT(*) FROM vendor_packages) AS total_packages,
            (SELECT COUNT(*) FROM bookings where booking_type='yatch') AS total_yacht_orders,
            (SELECT COUNT(*) FROM bookings where booking_type='pacakge') AS total_package_orders,
            (SELECT COUNT(*) FROM facilities) AS total_facilities
        ")
            ->first();

        $total_vendors = $counts->total_vendors;
        $active_vendors = $counts->active_vendors;
        $total_yatchs = $counts->total_yatchs;
        $total_packages = $counts->total_packages;
        $total_customers = $counts->total_customers;
        $total_yacht_orders = $counts->total_yacht_orders;
        $total_package_orders = $counts->total_package_orders;
        $total_facilities = $counts->total_facilities;



        // --------------- Get the latest result of yacht and the package orders -----------------------

        // Enable query logging
        DB::enableQueryLog();

        // Fetch yacht orders with eager loading
        $yachtOrders = YachtOrder::with([
            'yacht' => function ($query) {
                // with trash
                $query->withTrashed();
            },
            'yacht.user',
            'yacht.yatchType',
            'user'
        ])
            ->orderBy('date', 'desc')
            ->limit(10)
            ->get();

        $queryLog = DB::getQueryLog();


        $packageOrders = PackageOrder::with([
            'package' => function ($query) {
                // with trash
                $query->withTrashed();
            },
            'package.user',
            'package.user.vendorUserDetail',
            'user'
        ])
            ->orderBy('date', 'desc')
            ->limit(10)
            ->get();

        // Add a 'type' attribute to each collection
        $yachtOrders->each(function ($order) {
            $order->type = 'yacht';

            $order->provider_details = [
                'name' => $order->yacht->user->vendorUserDetail->company_name ?? $order->yacht->user->name,
                'dial_code' => $order->yacht->user->dial_code,
                'phone' => $order->yacht->user->phone,
                'email' => $order->yacht->user->email,
            ];

            $order->viewLink = route('admin.yacht_booking.view', ['user_id' => $order->user->id, 'type' => 'admin', 'id' => $order->id]);
        });

        $packageOrders->each(function ($order) {
            $order->type = 'package';
            $order->provider_details = [
                'name' => $order->package->user->vendorUserDetail->company_name ?? $order->package->user->name,
                'dial_code' => $order->package->user->dial_code,
                'phone' => $order->package->user->phone,
                'email' => $order->package->user->email,
            ];

            $order->viewLink = route('admin.package_booking.view', ['user_id' => $order->user->id, 'type' => 'admin', 'id' => $order->id]);
        });

        // Combine the collections
        $combinedOrders = $yachtOrders->merge($packageOrders);

        // Sort the combined collection by date and take the latest 10
        $latestOrders = $combinedOrders->sortByDesc('date')->take(10);

        // ---------------------------------------------------------------------------------------------


        return view('admin.dashboard', compact('page_heading', 'total_vendors', 'active_vendors', 'total_yatchs', 'total_packages', 'total_customers', 'total_yacht_orders', 'total_package_orders', 'total_facilities', 'latestOrders'));
    }
    function getLastNDays($days, $format = 'd/m')
    {
        $m = gmdate("m");
        $de = gmdate("d");
        $y = gmdate("Y");
        $dateArray = array();
        for ($i = 0; $i <= $days - 1; $i++) {
            $dateArray[] =  gmdate($format, mktime(0, 0, 0, $m, ($de - $i), $y));
        }
        return array_reverse($dateArray);
    }
}
