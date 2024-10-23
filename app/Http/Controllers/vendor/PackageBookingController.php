<?php

namespace App\Http\Controllers\vendor;

use App\Exports\ExcelExporter;
use App\Models\YachTimeSchedules;
use Illuminate\Support\Facades\DB;
use App\Models\Vendor\Yatch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\CountryModel;
use App\Models\Facility;
use App\Models\User;
use App\Models\Vendor\PackageOrdAddon;
use App\Models\Vendor\PackageOrder;
use App\Models\Vendor\PackageOrdProd;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\VendorPackage;
use App\Models\YachtType;
use Exception;
use App\Models\Bookings;
use Illuminate\Database\QueryException;
use App\Models\ModifyRequest;
use App\Services\WhatsAppService;
use App\Models\YatchNormalRates;
use App\Models\SpecialDayRates;
use App\Models\TodayRates;
use App\Models\Setting;
use DateTime;

class PackageBookingController extends Controller
{
    /**
     * Display a listing of the resource.
     * @param {"admin" | "vendor"}  $type
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request,$type, $user_id)
    {

        $reporting = $request->reporting ?? null;


        // If it's not a reporting page then check the permission
        if (!$reporting && !get_user_permission('package_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        } else if ($reporting && !get_user_permission('reporting_package_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the query parameters
        $customer_name = $request->customer_name ?? null;
        $customer_email = $request->customer_email ?? null;
        $vendor_name = $request->vendor_name ?? null;
        $vendor_email = $request->vendor_email ?? null;
        $package_name = $request->package_name ?? null;
        $booking_status = $request->booking_status ?? null;
        $order_min_amount = $request->order_min_amount ?? null;
        $order_max_amount = $request->order_max_amount ?? null;

        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $export = $request->export ?? null;


        // Append "Reporting" if the $reporting is not null
        $page_heading = "Package Booking" . ($reporting ? " Reporting" : "");


        // Ger vendorId variable value from  request query
        $vendorId = request()->query('vendorid');
        $editstatus = request()->query('editstatus');

        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // Get the package orders by the user id
        $query = PackageOrder::with("user")->with(["package.user", "products.product", "addons.addon"])->with("products")->with("addons.addon")->orderBy("date", "desc");

        if ($user_id !== "all") {
            $query->where('user_id', $user_id);
        }

        // If vendor id provided then add the where clause
        if ($vendorId) {
            $query->where('vendor_id', $vendorId);
        }

        // If the customer name is provided then add the where clause with lowercase name
        if ($customer_name) {
            $query->whereHas('user', function ($q) use ($customer_name) {
                $q->where(DB::raw('LOWER(name)'), 'like', '%' . strtolower($customer_name) . '%');
            });
        }

        // If the customer email is provided then add the where clause with lowercase email
        if ($customer_email) {
            $query->whereHas('user', function ($q) use ($customer_email) {
                $q->where(DB::raw('LOWER(email)'), 'like', '%' . strtolower($customer_email) . '%');
            });
        }

        // If the vendor name is provided then add the where clause with lowercase name
        if ($vendor_name) {
            $query->whereHas('package.user', function ($q) use ($vendor_name) {
                $q->where(DB::raw('LOWER(name)'), 'like', '%' . strtolower($vendor_name) . '%');
            });
        }

        // If the vendor email is provided then add the where clause with lowercase email
        if ($vendor_email) {
            $query->whereHas('package.user', function ($q) use ($vendor_email) {
                $q->where(DB::raw('LOWER(email)'), 'like', '%' . strtolower($vendor_email) . '%');
            });
        }

        // If the package name is provided then add the where clause with lowercase name
        if ($package_name) {
            $query->whereHas('package', function ($q) use ($package_name) {
                $q->where(DB::raw('LOWER(name)'), 'like', '%' . strtolower($package_name) . '%');
            });
        }

        // If the booking status is provided then add the where clause
        if ($booking_status) {
            $query->where('status', $booking_status);
        }

        // If the order min amount is provided then add the where clause
        if ($order_min_amount) {
            $query->where('total', '>=', $order_min_amount);
        }

        // If the order max amount is provided then add the where clause
        if ($order_max_amount) {
            $query->where('total', '<=', $order_max_amount);
        }

        // If the from date is provided then add the where clause
        if ($from_date) {
            $query->where('date', '>=', $from_date);
        }

        // If the to date is provided then add the where clause
        if ($to_date) {
            $query->where('date', '<=', $to_date);
        }


        if ($export) {
            return $this->excelReporting($query);
        }

        $bookings = $query->paginate(10);


        // Pass the yachts data to the view
        return view('admin.customers.package_booking.list', compact('page_heading', 'type', 'user_id', 'bookings', 'editstatus'));
    }

    public function index_v2(Request $request,$type, $user_id)
    {

        $reporting = $request->reporting ?? null;


        // If it's not a reporting page then check the permission
        if (!$reporting && !get_user_permission('package_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        } else if ($reporting && !get_user_permission('reporting_package_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the query parameters
        $customer_name = $request->customer_name ?? null;
        $customer_email = $request->customer_email ?? null;
        $vendor_name = $request->vendor_name ?? null;
        $vendor_email = $request->vendor_email ?? null;
        $package_name = $request->package_name ?? null;
        $booking_status = $request->booking_status ?? null;
        $order_min_amount = $request->order_min_amount ?? null;
        $order_max_amount = $request->order_max_amount ?? null;

        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $export = $request->export ?? null;


        // Append "Reporting" if the $reporting is not null
        $page_heading = "Package Booking" . ($reporting ? " Reporting" : "");


        // Ger vendorId variable value from  request query
        $vendorId = request()->query('vendorid');
        $editstatus = request()->query('editstatus');

        $booking_list = Bookings::with(['package','yatch','provider', 'booking_products', 'booking_addons', 'customer'])
        ->select('bookings.booking_id', DB::raw('MAX(bookings.id) as id'),
        'bookings.provider_user_id',
        'bookings.booking_date',
        'bookings.yatch_id'
        ,'bookings.package_id'
        ,'bookings.first_name'
        ,'bookings.last_name'
        ,'bookings.email'
        ,'bookings.booking_status'
        ,'bookings.booking_type'
        ,'bookings.sub_total'
        ,'bookings.tax'
        ,'bookings.grand_total'
        ,'bookings.slot_from'
        ,'bookings.slot_to'
        ,'bookings.discount'
        ,'bookings.dial_code'
        ,'bookings.phone_number'
        )
        ->where('booking_type','pacakge')->where('booking_status', '<>', 0);
        // If the booking status is provided then add the where clause
        if($request->booking_status != ''){
            $booking_list = $booking_list->where(['booking_status'=>$request->booking_status]);
        } 
        
        if($request->from_date != ''){
            $booking_list= $booking_list->whereDate('booking_date','>=',date('Y-m-d',strtotime($request->from_date)));
        }
        if($request->from_date != ''){
            $booking_list= $booking_list->whereDate('booking_date','<=',date('Y-m-d',strtotime($request->to_date)));
        }
         // if customer name then filter by user.name by lowercasing the name
         if ($customer_name) {
            $booking_list->whereHas('customer', function ($q) use ($customer_name) {
                $q->whereRaw('LOWER(name) like ?', ['%' . strtolower($customer_name) . '%']);
            });
        }

        // if customer email then filter by user.email by lowercasing the email
        if ($customer_email) {
            $booking_list->whereHas('customer', function ($q) use ($customer_email) {
                $q->whereRaw('LOWER(email) like ?', ['%' . strtolower($customer_email) . '%']);
            });
        }

        // If the package name is provided then add the where clause with lowercase name
        if ($package_name) {
            $booking_list->whereHas('package', function ($q) use ($package_name) {
                $q->where(DB::raw('LOWER(name)'), 'like', '%' . strtolower($package_name) . '%');
            });
        }

        // if vendor name then filter by vendor.name by lowercasing the name
        if ($vendor_name) {
            $booking_list->whereHas('yatch.user', function ($q) use ($vendor_name) {
                $q->whereRaw('LOWER(name) like ?', ['%' . strtolower($vendor_name) . '%']);
            });
        }

        // if vendor email then filter by vendor.email by lowercasing the email
        if ($vendor_email) {
            $booking_list->whereHas('yatch.user', function ($q) use ($vendor_email) {
                $q->whereRaw('LOWER(email) like ?', ['%' . strtolower($vendor_email) . '%']);
            });
        }
        
        $booking_list = $booking_list->where(['booking_type'=>'pacakge']);
        $booking_list = $booking_list->groupBy('bookings.booking_id'
        ,'bookings.provider_user_id'
        ,'bookings.yatch_id'
        ,'bookings.package_id'
        ,'bookings.first_name'
        ,'bookings.last_name'
        ,'bookings.email'
        ,'bookings.booking_date'
        ,'bookings.booking_status'
        ,'bookings.booking_type'
        ,'bookings.sub_total'
        ,'bookings.tax'
        ,'bookings.grand_total'
        ,'bookings.slot_from'
        ,'bookings.slot_to'
        ,'bookings.discount'
        ,'bookings.dial_code'
        ,'bookings.phone_number'
        )->orderBy('id', 'desc');

        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // Get the package orders by the user id
        $query = PackageOrder::with("user")->with(["package.user", "products.product", "addons.addon"])->with("products")->with("addons.addon")->orderBy("date", "desc");

        if ($export) {
            return $this->excelReporting($query, $booking_list);
        }

        $bookings = $query->paginate(10);
        $booking_list = $booking_list->paginate(10);
        
        // Pass the yachts data to the view
        return view('admin.customers.package_booking.list_v2', compact('booking_list','page_heading', 'type', 'user_id', 'bookings', 'editstatus'));
    }


    public function view($type, $user_id, $id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Package Booking";


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the package orders by the user id and the order id
        $booking = PackageOrder::with(["package.yatch", "package.medias"])->with("user")->with("products.product")->with("addons.addon")->where('user_id', $user_id)->where('id', $id)->first();

        // Get all media using the static function
        $allMedias = PackageController::getImagesAndVideos($booking->package->medias);

       // dd($allMedias);

        $packgFirststImg = $allMedias["images"][0] ?? null;

        // if $firstmage then set the name
        $packgFirststImg = $packgFirststImg ? $packgFirststImg->filename : null;

        // If the booking is not found then redirect to the restricted page
        if (!$booking) {
            return redirect()->route('admin.restricted_page');
        }


        // Pass the data to the view
        return view('admin.customers.package_booking.view', compact('page_heading', 'type', 'user_id', 'booking', 'packgFirststImg'));
    }

    public function view_v2($id)
    {


        $booking_list = Bookings::with(['package','yatch','booking_addons','booking_addons.addon_product','booking_products','booking_products.product','category_texts'])->where(['id'=>$id])->first();
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Package Booking";

            // testing comment again

        // If the booking is not found then redirect to the restricted page
        if (!$booking_list) {
            return redirect()->route('admin.restricted_page');
        }

        $packgFirststImg='';
        if($booking_list->package){
        // Get all media using the static function
        $allMedias = PackageController::getImagesAndVideos($booking_list->package->medias);

       // dd($allMedias);

        $packgFirststImg = $allMedias["images"][0] ?? null;
        //dd($packgFirststImg->filename);
        $packgFirststImg=$packgFirststImg->filename;
        }
        // Pass the data to the view
        return view('admin.customers.package_booking.view_v2', compact('page_heading', 'booking_list','packgFirststImg'));
    }



    public function create($type, $vendor_user_id, $id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }

        $package_id = $id;


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($vendor_user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // Get the package by the id and the user id
        $package = VendorPackage::with('medias')->with("products.product.category")->with("yatch.yatchType")->where('user_id', $vendor_user_id)->find($package_id);



        // if the package is not found then redirect to the restricted page
        if (!$package) {
            return redirect()->route('admin.restricted_page');
        }

        // Get all media using the static function
        $allMedias = PackageController::getImagesAndVideos($package->medias);

       // dd($allMedias);

        $packgFirststImg = $allMedias["images"][0] ?? null;

        // if $firstmage then set the name
        $packgFirststImg = $packgFirststImg ? $packgFirststImg->filename : null;


        // Format the package products, loop through the $package->products and then ->product and then ->category create the array which key will be the category name and the value will be the product object
        $packageCategories = [];
        foreach ($package->products as $product) {
            $categoryName = $product->product->category->name;
            $packageCategories[$categoryName][] = $product;
        }


        $page_heading = "Book Package";
        $id = "";
        $user_id = $vendor_user_id;
        $adults = 0;
        $child = 0;
        $duration = $package->duration;
        $package_id = $package->id;

        // Get countries using model object not db object
        $countries = CountryModel::all();

        // Get the package addons
        $addons = $package->addons;

        // Get customers users
        $customers = User::where('user_type_id', 2)->orderBy("name", "asc")->get();

        $location_name = "";
        $lattitude = "";
        $longitude = "";

        return view('vendor.package_booking.create', compact('package','packgFirststImg', 'page_heading', 'type', 'user_id', 'vendor_user_id', 'id', 'adults', 'child', 'countries', 'packageCategories', 'addons', 'duration', 'package_id', 'customers', 'location_name', 'lattitude', 'longitude'));
    }





    public function store(Request $request)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };


        try {

            $validator = Validator::make($request->all(), [
                'customer_id' => 'required',
                'date' => 'required',
                'start_time' => 'required',
                'end_time' => 'required',
                'guests_adults' => 'required',
                'guests_children' => 'required',
                'booking_for' => 'required',
                'package_id' => 'required',
                'vendor_user_id' => 'required',
                'send_as_gift' => 'required'
            ]);


            // If the validation fails then return the error response
            if ($validator->fails()) {
                return $returnResponse("0", "Validation error occured", $validator->messages());
            }


            // Get the customer id by the user email and the type is customer
            $customer = User::where('id', $request->customer_id)->where('user_type_id', 2)->first();


            // If the customer is not found then return the error response
            if (!$customer) {
                return $returnResponse("0", "Customer not found");
            }

            $customer_id = $customer->id;



            // If the booking is for other then validate the customer details
            if ($request->booking_for == "other") {
                $validator = Validator::make($request->all(), [
                    'cstmr_title' => 'required',
                    'cstmr_first_name' => 'required',
                    'cstmr_last_name' => 'required',
                    'cstmr_email' => 'required',
                    'cstmr_dial_code' => 'required',
                    'cstmr_phone' => 'required',
                ]);

                // If the validation fails then return the error response
                if ($validator->fails()) {
                    return $returnResponse("0", "Validation error occured", $validator->messages());
                }
            }


            // ----- Get the package by the id and ready the products --------


            // Get the package by the id and the user id
            $package = VendorPackage::with("products.product")->where('user_id', $request->vendor_user_id)->find($request->package_id);

            // If the package is not found then return the error response
            if (!$package) {
                return $returnResponse("0", "Package not found");
            }

            // Format the package products, loop through the $package->products and then ->product and then ->category create the array which key will be the category name and the value will be the product object
            $packageProducts = [];
            foreach ($package->products as $product) {
                $packageProducts[$product->product->id] = $product;
            }


            // ----------------------------------------

            // Get the package addons
            $addons = $package->addons;

            // format the $addons to ready the array which key will be the addon id and the value will be the addon object
            $addonsFormatted = [];
            foreach ($addons as $addon) {
                $addonsFormatted[$addon->id] = $addon;
            }

            // Extract the long and lat from the location
            $lat = "";
            $long = "";
            if ($request->location) {
                $location = explode(",", $request->location);
                $lat = $location[0];
                $long = $location[1];
            }


            // Db transaction
            Db::beginTransaction();

            // Create the package order
            $packageOrder = new PackageOrder();
            $packageOrder->user_id = $customer_id;
            $packageOrder->package_id = $request->package_id;
            $packageOrder->date = $request->date;

            // $packageOrder->location = $request->txt_location;
            // $packageOrder->lattitude = $lat;
            // $packageOrder->longitude = $long;
            $packageOrder->location = 'location';
            $packageOrder->lattitude = 123;
            $packageOrder->longitude = 123;


            $packageOrder->start_time = $request->start_time;
            $packageOrder->end_time = $request->end_time;


            // If end time is greater than the start_time
            if (strtotime($request->start_time) > strtotime($request->end_time)) {
              return $returnResponse("0", "Start time is greater than the end time");
            }

            // Get the hours round up the decimal to int
            $hours = (int)ceil(abs(strtotime($request->end_time) - strtotime($request->start_time)) / 3600);


            // $packageStartTime = date("h:i A", strtotime($package->start_date));


            // // If start time is less than the package start time then return error
            // if (strtotime(date("h:i A", strtotime($request->start_time))) < strtotime($packageStartTime)) {
            //     return $returnResponse("0", "Start time is less than the package start time");
            // }

            // // Get the $package->end_date in the h:i A format, it is in this format in db Y-m-d h:i A
            // $packageEndTime = date("h:i A", strtotime($package->end_date));

            // // If end time is greater than the package end time then set the end time to the package end time
            // if (strtotime($endTime) > strtotime($packageEndTime)) {
            //     $endTime = $packageEndTime;
            // }


            // Parse the time to get the hours and minutes and then add the duration hours to get the end time
            $packageOrder->guests_adults = $request->guests_adults;
            $packageOrder->guests_children = $request->guests_children;
            $packageOrder->booking_for = $request->booking_for;
            $packageOrder->cstmr_title = $request->cstmr_title ?? "mr";
            $packageOrder->cstmr_first_name = $request->cstmr_first_name ?? null;
            $packageOrder->cstmr_last_name = $request->cstmr_last_name ?? null;
            $packageOrder->cstmr_email = $request->cstmr_email ?? null;
            $packageOrder->cstmr_dial_code = $request->cstmr_dial_code ?? null;
            $packageOrder->cstmr_phone = $request->cstmr_phone ?? null;
            $packageOrder->send_as_gift = $request->send_as_gift;



            // --------- Calculate the total, tax and discount ------------

            // If package offer price is not null then use the offer price else use the price
            $hourly_rate = $package->offer_price ? $package->offer_price : $package->price;

            // ------------------------------------------------------------

            // convert hourly float and total amount to maximum 2 decimal points
            $total = number_format((float)$hourly_rate * $hours, 2, '.', '');


            // --------------- Other ---------------------

            $packageOrder->vendor_id = $request->vendor_user_id;
            // Generate the 3 digits + timestamp random number
            $packageOrder->order_number = rand(100, 999) . time();
            $packageOrder->hours = $hours;
            $packageOrder->hourly_rate = $hourly_rate;
            $packageOrder->total = $total;
            $packageOrder->tax = 0;
            $packageOrder->discount = 0;
            $packageOrder->payment_method = "manual";
            $packageOrder->status = "upcoming";

            // -----------------------------------------


            // Save the package order
            $packageOrder->save();

            $productsTotal = 0;
            $addonsTotal = 0;


            // ------------------- Loop through the request package products and create the package order products -------------------
            $request->products = $request->products ? $request->products : [];

            $packageOrderProducts = [];
            foreach ($request->products as $prodId => $isNeeded) {

                // If the product is needed
                if ((int)$isNeeded == 1) {

                    // If the product is not found in the package products then return the error response
                    if (!isset($packageProducts[$prodId])) {
                        return $returnResponse("0", "Product not found in the package");
                    }


                    // If the product->included is 0 then price should be zero otherwise use the product price
                    $price = $packageProducts[$prodId]->included ? 0 : $packageProducts[$prodId]->product->price;

                    // Get the category id
                    $categoryId = $packageProducts[$prodId]->product->category_id;

                    // Check if the request prod_remarks[$categoryId] then use it otherwise use empty string
                    $remarks = isset($request->prod_remarks[$categoryId]) ? $request->prod_remarks[$categoryId] : "";

                    $qty = 1;

                    // Bulk insert the package order products
                    $packageOrderProducts[] = [
                        'order_id' => $packageOrder->id,
                        'product_id' => $prodId,
                        'qty' => $qty,
                        'price' => $price,
                        'discount' => 0,
                        'remarks' => $remarks
                    ];

                    // Calculate the total of the products, convert to float before multiplying
                    $productsTotal += (float)$price * (int)$qty;


                    // // Create and save new product instance
                    // $newProduct = new PackageProduct();
                    // $newProduct->included = $product['included'];
                    // $newProduct->product_id = $prodId;
                    // $newProduct->package_id = $package->id;

                    // // Save the package product to the database
                    // $newProduct->save();

                }
            }


            if (count($packageOrderProducts) > 0) {

                // // Extract column names from the first item in $packageOrderProducts
                // $columns = array_keys($packageOrderProducts[0][0]);

                // dd($columns);

                // Bulk insert the package order products
                PackageOrdProd::insert($packageOrderProducts);
            }




            // ---------------------------------------------------------------


            // ------------------- Loop through the request package addons and create the package order addons -------------------

            $addon_remarks = $request->addon_remarks ? $request->addon_remarks : "";
            $request->addons = $request->addons ? $request->addons : [];

            $packageOrderAddons = [];
            foreach ($request->addons as $addonId => $qty) {


                // If the addon is needed
                if ((int)$qty > 0) {

                    // If the addon is not found in the package addons then return the error response
                    if (!isset($addonsFormatted[$addonId])) {
                        return $returnResponse("0", "Addon not found in the package");
                    }

                    // Get the addon price
                    $price = $addonsFormatted[$addonId]->price;


                    // Bulk insert the package order addons
                    $packageOrderAddons[] = [
                        'order_id' => $packageOrder->id,
                        'addon_id' => $addonId,
                        'qty' => $qty,
                        'price' => $price,
                        'discount' => 0,
                        'remarks' => $addon_remarks
                    ];

                    // Calculate the total of the addons, convert to float before multiplying
                    $addonsTotal += (float)$price * (int)$qty;
                }
            }


            if (count($packageOrderAddons) > 0) {
                // bulk insert the  $packageOrderAddons
                PackageOrdAddon::insert($packageOrderAddons);
            }


            // Update the package order amount
            $packageOrder->sub_total = (float)$total + (float)$productsTotal + (float)$addonsTotal;
            $packageOrder->grand_total_n_tax = $packageOrder->sub_total - $packageOrder->discount;
            $packageOrder->grand_total_w_tax = $packageOrder->grand_total_n_tax + $packageOrder->tax;
            $packageOrder->save();


            //dd($request->addons, $request->products, $packageOrderAddons, $packageOrderProducts);


            DB::commit();

            // Return success
            return $returnResponse("1", "Package booked successfully", [], $packageOrder->id);


        } catch (QueryException $e) {
            DB::rollBack();
            return $returnResponse("0", "SQL Error", $e);
        } catch (Exception $e) {
            DB::rollBack();
            return $returnResponse("0", "Some Error accured", $e->getMessage());
        }
    }


    // Update the package order status
    public function change_status(Request $request, $type, $vendor_user_id)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'orderId' => 'required',
            'status' => 'required'
        ]);

        // If the validation fails then return the error response
        if ($validator->fails()) {
            return $returnResponse("0", "Validation error occured", $validator->messages());
        }


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($vendor_user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return $returnResponse("0", "Unauthorized access");
        }


        // Find order by the order id and user id
        $order = PackageOrder::where('id', $request->orderId)->where('vendor_id', $vendor_user_id)->first();


        if ($order) {
            $order->status = $request->status;
            $order->save();
            return $returnResponse("1", "Status updated successfully!", []);
        } else {
            return $returnResponse("0", "Order not found!", []);
        }
    }


    public function change_status_v2(Request $request)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'orderId' => 'required',
            'status' => 'required'
        ]);

        // If the validation fails then return the error response
        if ($validator->fails()) {
            return $returnResponse("0", "Validation error occured", $validator->messages());
        }



        // Find order by the order id and user id
        $order = Bookings::find($request->orderId);


        if ($order) {
            $order->booking_status = $request->status;
            $order->save();

            send_booking_email($order->id);

            exec("php " . base_path() . "/artisan app:send-booking-notification " . $order->id . " > /dev/null 2>&1 & ");
            exec("php " . base_path() . "/artisan app:send-booking-notification-provider " . $order->id . " > /dev/null 2>&1 & ");
            return $returnResponse("1", "Status updated successfully!", []);
        } else {
            return $returnResponse("0", "Order not found!", []);
        }
    }

    public function delete_image(Request $request)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'imageId' => 'required',
            'yatchId' => 'required',
            'user_id' => 'required'
        ]);

        $status = "0";
        $message = "";
        $errors = [];

        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $userId = $request->user_id;

            // if the supplied request user_id is not the same as the logged-in user's id then check if the logged-in user is an admin
            if ($userId != auth()->id()) {
                $isAdmin = Auth::user()->user_type_id === 1;
                if (!$isAdmin) {
                    $status = "0";
                    $message = "Unauthorized access";
                    return $returnResponse($status, $message);
                }
            }

            $yatch = Yatch::where('id', $request->yatchId)
                ->where('user_id', $userId)
                ->first();

            $photo = $yatch->photos()->find($request->imageId);

            if ($photo) {
                $photo->delete();
                $status = "1";
                $message = "Image deleted successfully";
            } else {
                $status = "0";
                $message = "Image not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
    }


    // Delete a yatch it should be a soft delete and return a json response
    public function delete(Request $request)
    {
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'itemId' => 'required',
            'user_id' => 'required'
        ]);

        $status = "0";
        $message = "";
        $errors = [];

        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $userId = $request->user_id;

            // if the supplied request user_id is not the same as the logged-in user's id then check if the logged-in user is an admin
            if ($userId != auth()->id()) {
                $isAdmin = Auth::user()->user_type_id === 1;
                if (!$isAdmin) {
                    $status = "0";
                    $message = "Unauthorized access";
                    return $returnResponse($status, $message);
                }
            }

            $yatch = Yatch::where('id', $request->itemId)
                ->where('user_id', $userId)
                ->first();

            if ($yatch) {
                $yatch->delete();
                $status = "1";
                $message = "Yatch deleted successfully";
            } else {
                $status = "0";
                $message = "Yatch not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
    }


    private function excelReporting($users_db, $booking_list)
    {
        $list = $booking_list->get();  // Fetch bookings from the list
        $rows = array();
        $i = 1;
    
        foreach ($list as $key => $booking) {
    
            $startTime = strtotime($booking->slot_from);
            $endTime = strtotime($booking->slot_to);
    
            // Calculate total hours
            $hours = ceil(abs($endTime - $startTime) / 3600);
    
            // Customer Information
            $customer_name = $booking->first_name . ' ' . $booking->last_name;
            $customer_email = $booking->email;
            $customer_phone = '+' . ($booking->dial_code ?? '') . ' ' . ($booking->phone_number ?? '-');
    
            // Provider Information
            $provider_name = $booking->provider->name ?? 'N/A';
            $provider_email = $booking->provider->email ?? 'N/A';
            $provider_phone = '+' . ($booking->provider->dial_code ?? '') . ' ' . ($booking->provider->phone ?? '-');
    
            // Products
            $products = [];
            foreach ($booking->booking_products as $product) {
                $name = $product->product->name ?? "";
                $qty = $product->qty ?? "";
                $products[] = "{$name} x {$qty}";
            }
            $products = implode(", ", $products);
            
    
            // Addons
            $addons = "";
            foreach ($booking->booking_addons as $addon) {
                $addons .= ($addon->addon_product->name ?? "") . " x " . ($addon->addon_product->qty ?? "") . "\n";
            }
    
            // Booking Data
            $rows[$key]['i'] = $i;
            $rows[$key]['booking_id'] = $booking->booking_id;
            $rows[$key]['products'] = $products;
            $rows[$key]['addons'] = $addons;
            $rows[$key]['order_total'] = $booking->sub_total;
            $rows[$key]['order_discount'] = $booking->discount ?? 'N/A';
            $rows[$key]['order_tax'] = $booking->tax ?? 'N/A';
            $rows[$key]['order_grand_total'] = $booking->grand_total;  
            $rows[$key]['order_date'] = web_date_in_timezone($booking->created_at, 'd-M-Y h:i A');
            $rows[$key]['booking_date'] = web_date_in_timezone($booking->booking_date, 'd-M-Y');
            $rows[$key]['booking_status'] = ucfirst(get_booking_status_text($booking->booking_status));
            $rows[$key]['check_in'] = date('h:i A', strtotime($booking->slot_from));
            $rows[$key]['check_out'] = date('h:i A', strtotime($booking->slot_to));
            $rows[$key]['total_hours_duration'] = $hours;
            $rows[$key]['number_of_guests'] = $booking->guests_adults . " Adults & " . $booking->guests_children . " Children";
            $rows[$key]['customer_name'] = $customer_name;
            $rows[$key]['customer_email'] = $customer_email;
            $rows[$key]['customer_phone'] = $customer_phone;
            $rows[$key]['provider_name'] = $provider_name;
            $rows[$key]['provider_email'] = $provider_email;
            $rows[$key]['provider_phone'] = $provider_phone;
            $rows[$key]['package_name'] = $booking->package->name ?? 'Deleted';
            $rows[$key]['send_as_gift'] = $booking->send_as_gift ? 'Yes' : 'No';
    
            $i++;
        }
    
        $headings = [
            "#",
            "Booking id",
            "Selected Products",
            "Selected Addons",
            "Order Total Amount",
            "Order Discount Amount",
            "Order Tax",
            "Order Grand Total",
            "Order Date",
            "Booking Date",
            "Booking Status",
            "Check in",
            "Check out",
            "Total Hours Duration",
            "Number of Guests",
            "Customer Name",
            "Customer Email",
            "Customer Phone",
            "Provider Name",
            "Provider Email",
            "Provider Phone",
            "Package Name",
            "Send as Gift"
        ];
    
        // Generate filename
        $file_name = 'package_bookings_' . date('d_m_Y_h_i_s') . '.xlsx';
    
        return ExcelExporter::exportToExcel($headings, $rows, $file_name);
    }
    
    public function getRescheduleDetails($id)
    {
        $booking = Bookings::with(['package'])->find($id);

        if (!$booking) {
            return response()->json(['error' => 'Booking not found'], 404);
        }

        $request = new Request([
            'yatch_id'  => $booking->yatch_id,
            'date'      => $booking->booking_date,
            'package_id'=> $booking->package_id,
            //'slot_from' => $booking->slot_from,
            'booking_id'=>$booking->id
        ]);

        $response = $this->getAvailableSlots($request);
        
        $slot_list = $response->getData(true); // Ensure data is an associative array
        //printr($slot_list);
        return response()->json([
            'html' => view('admin.customers.yacht_booking.reschedule', [
                'booking' => $booking,
                'slots'   => $slot_list['slots'], // Make sure this is an array with correct keys.
                'full_slots'   => $slot_list['full_slots'], // Make sure this is an array with correct keys
            ])->render()
        ]);
    }

    public function cancelBookingPopup($id)
    {

        $booking = Bookings::where(['id'=>$id])->first();

        if (!$booking) {
            return response()->json(['error' => 'Booking not found'], 404);
        }


        // Return the HTML view with the data
        return response()->json([
            'html' => view('admin.customers.yacht_booking.cancel-booking', [
                'booking'   => $booking,
            ])->render()
        ]);
    }

    public function deleteBooking($id)
    {
        $booking = ModifyRequest::where(['booking_id' => $id])->first();

        if (!$booking) {
            return response()->json(['error' => 'Raquest not found'], 404);
        }

        // Delete the booking
        $booking->delete();

        return response()->json([
            'status' => 1,
            'message' => 'Booking deleted successfully.'
        ]);
    }
    private function check_day_exist($yatch_data,$day){
        switch ($day) {
            case 'sun':
                return $yatch_data->is_sunday_available??0;
            case 'mon':
                return $yatch_data->is_monday_available??0;
            case 'tue':
                return $yatch_data->is_tuesday_available??0;
            case 'wed':
                return $yatch_data->is_wednesday_available??0;
            case 'thu':
                return $yatch_data->is_thursday_available??0;
            case 'fri':
                return $yatch_data->is_friday_available??0;
            case 'sat':
                return $yatch_data->is_saturday_available??0;

            default:
                return 0;
        }
    }
    public function getAvailableSlots(Request $request)
    {
        $slot_list = [];
        $fullformattedSlots=[];
        $formattedSlots=[];
        $formattedSlots2 = [];
        $package_id = $request->package_id??0;
        $yatch_id = $request->yatch_id??0;
        $slot_from = $request->slot_from;
        $booking_id = $request->booking_id??0;
        $message ='';
        $duration=0;
        if($package_id > 0){
            $package = VendorPackage::find($package_id);
            $duration = $package->duration ?? 1;
            if($request->slot_from !=''){
                $slot_from = date('H:i', strtotime($request->slot_from));
                $slot_to = date('H:i', strtotime('+' . $duration . ' hours', strtotime($slot_from)));
                $slot_to = $slot_from;
            }else{
                $slot_to = '00:00';
            }
            $yatch_data = Yatch::find($yatch_id);
            $date = $request->date;
            if($date){
                $date = date('Y-m-d',strtotime($date));
            }
            $day = date('D', strtotime($date));
            $is_available = $this->check_day_exist($yatch_data, strtolower($day));
            
            if ($is_available == 1) {
                $bookings = Bookings::whereDate('booking_date', date('Y-m-d', strtotime($date)))
                    ->whereIn('booking_status', [
                        config('global.order_status_accepted'),
                        config('global.order_completed')
                    ])->where(['yatch_id'=>$yatch_id])->where('id','!=',$booking_id)->get();
    
                $slots = YachTimeSchedules::where([
                    'yatch_id' => $yatch_id,
                    'day' => strtolower($day)
                ])->get();
                // printr([
                //     'yatch_id' => $yatch_id,
                //     'day' => strtolower($day)
                // ]);
                $slot_list = $slots->pluck('slot')->toArray();
                //printr($slot_list);
                $day_result = [];
                date_default_timezone_set('Asia/Dubai');
    
                for ($i = 0; $i <= 23; $i++) {
                    $is_available = "0";
                    $selected_slot = date('H:i', strtotime($i . ":00"));
                    $selected_slot_to = date('H:i', strtotime(($i + 1) . ":00"));
    
                    if ($selected_slot >= $slot_to) {
                        if (in_array($selected_slot . ":00", $slot_list)) {
                            $is_available = "1";
                            if (date('Y-m-d', strtotime($date)) == date('Y-m-d') &&
                                date('H:i', strtotime($selected_slot)) < date('H:i')) {
                                $is_available = "0";
                            }
    
                            foreach ($bookings as $b) {
                                if (date('H:i:s', strtotime($selected_slot)) >= $b->slot_from &&
                                    date('H:i:s', strtotime($selected_slot)) < $b->slot_to) {
                                    $is_available = "0";
                                    continue;
                                }
                            }
                            //if($is_available == 1){
                                $day_result[] = [
                                    'slot_from' =>  date('h:i A',strtotime(($selected_slot))),
                                    'slot_to'   => date('h:i A',strtotime(($selected_slot_to))),
                                    'is_available' => $is_available
                                ];
                            //}
                        }
                    }
                }
    
                // Sort the slots by 'slot_from' time
                usort($day_result, function ($a, $b) {
                    return strtotime($a['slot_from']) - strtotime($b['slot_from']);
                });
                //echo $duration;
                $fullformattedSlots = convert_all_elements_to_string($day_result);
                //printr($day_result);
                $new_result = [];
                foreach($day_result as $dk=>$dv){
                    
                    $available=1;
                    // if($duration > 0){
                    //     for($i=0;$i<=$duration;$i++){
                    //         if($day_result[$i+1]['is_available'] == 0){
                    //             $available = 0; break;
                    //         }
                    //     }
                    // }
                    
                    if($available == 1 && $dv['is_available']==1){
                        $new_result[] = $dv;
                    }
                    
                    $next_expected = date('h:i A', strtotime('+1 hour', strtotime($dv['slot_from'])));
                  // if(isset($day_result[$dk+1]['slot_from'])  ) echo $next_expected.'--' .$day_result[$dk+1]['slot_from'].'</br>';
                   // if(isset($day_result[$dk+1]['slot_from']) && $next_expected != $day_result[$dk+1]['slot_from']) break;
                    
                }
               // printr($day_result);
                
                //printr($new_result);
                $formattedSlots = convert_all_elements_to_string($new_result);
                
                
                $new_result2 = [];
                foreach($day_result as $dk=>$dv){
                    
                    $available=1;
                    // if($duration > 0){
                    //     for($i=0;$i<=$duration;$i++){
                    //         if($day_result[$i+1]['is_available'] == 0){
                    //             $available = 0; break;
                    //         }
                    //     }
                    // }
                    
                    if($available == 1 && $dv['is_available']==1){
                        $new_result2[] = $dv;
                    }
                    
                    $next_expected = date('h:i A', strtotime('+1 hour', strtotime($dv['slot_from'])));
                  // if(isset($day_result[$dk+1]['slot_from'])  ) echo $next_expected.'--' .$day_result[$dk+1]['slot_from'].'</br>';
                    if(isset($day_result[$dk+1]['slot_from']) && $next_expected != $day_result[$dk+1]['slot_from']) break;
                    
                }
                $formattedSlots2 = convert_all_elements_to_string($new_result2);
                $message = "Slots fetched";
            } else {
                $message = "Sorry no slots available for this date";
            }
        }else{
            $yatch_data = Yatch::find($yatch_id);
            $date = $request->date;
            $day = date('D',strtotime($date));
            $is_available = $this->check_day_exist($yatch_data,strtolower($day));
            if($request->slot_from !=''){
                $slot_from = date('H:i', strtotime($request->slot_from));
                $slot_to = $slot_from;
            }else{
                $slot_to = '00:00';
            }
            if($is_available == 1){
                $bookings = Bookings::whereDate('booking_date','=',date('Y-m-d',strtotime($date)))->whereIn('booking_status',[config('global.order_status_accepted'),config('global.order_completed')])->where(['yatch_id'=>$yatch_id])->where('id','!=',$booking_id)->get();
                $slots = YachTimeSchedules::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                $slot_list = [];
                if($slots->count() > 0){
                    foreach($slots as $key){
                        $slot_list[]=$key->slot;
                    }
                }
                $day_result=[];
                for($i=0;$i<=23;$i++){
                    $is_available=0;
                    date_default_timezone_set('Asia/Dubai');
                    $selected_slot = date('H:i',strtotime($i.":00"));
                    $selected_slot_to = date('H:i',strtotime(($i + 1).":00"));
                    if ($selected_slot >= $slot_to) {
                        if( in_array($selected_slot.":00",$slot_list) ){
                        $is_available=1;
                        if(date('Y-m-d',strtotime($date)) == date('Y-m-d')){
                            if(date('H:i',strtotime(($selected_slot))) < date('H:i')){
                                $is_available=0;
                            }
                        }
                        foreach($bookings as $b){
                            if( date('H:i:s',strtotime($selected_slot)) >= $b->slot_from  && date('H:i:s',strtotime($selected_slot)) < $b->slot_to){
                                $is_available=0;
                                continue;
                            }
                        }
                        //if($is_available == 1){
                            $res = [
                                'slot_from' =>  date('h:i A',strtotime(($selected_slot))),
                                'slot_to'   => date('h:i A',strtotime(($selected_slot_to))),
                                'is_available'=> $is_available
                            ];
                        //}

                    $day_result[] = $res;
                    }
                    }

                }
                usort($day_result, function ($a, $b) {
                    return strtotime($a['slot_from']) - strtotime($b['slot_from']);
                });
                //echo $duration;
                $fullformattedSlots = convert_all_elements_to_string($day_result);
                $new_result = [];
                foreach($day_result as $dk=>$dv){
                    
                    $available=1;
                    if($duration > 0){
                        for($i=0;$i<=$duration;$i++){
                            if($day_result[$i+1]['is_available'] == 0){
                                $available = 0; break;
                            }
                        }
                    }
                    
                    if($available == 1 && $dv['is_available']==1){
                        $new_result[] = $dv;
                    }
                    
                    //$next_expected = date('h:i A', strtotime('+1 hour', strtotime($dv['slot_from'])));
                  // if(isset($day_result[$dk+1]['slot_from'])  ) echo $next_expected.'--' .$day_result[$dk+1]['slot_from'].'</br>';
                   // if(isset($day_result[$dk+1]['slot_from']) && $next_expected != $day_result[$dk+1]['slot_from']) break;
                    
                }
               // printr($day_result);
                
                //printr($new_result);
                $formattedSlots = convert_all_elements_to_string($new_result);
                
                
                $new_result2 = [];
                foreach($day_result as $dk=>$dv){
                    
                    $available=1;
                    if($duration > 0){
                        for($i=0;$i<=$duration;$i++){
                            if($day_result[$i+1]['is_available'] == 0){
                                $available = 0; break;
                            }
                        }
                    }
                    
                    if($available == 1 && $dv['is_available']==1){
                        $new_result2[] = $dv;
                    }
                    
                    $next_expected = date('h:i A', strtotime('+1 hour', strtotime($dv['slot_from'])));
                  // if(isset($day_result[$dk+1]['slot_from'])  ) echo $next_expected.'--' .$day_result[$dk+1]['slot_from'].'</br>';
                    if(isset($day_result[$dk+1]['slot_from']) && $next_expected != $day_result[$dk+1]['slot_from']) break;
                    
                }
                $formattedSlots2 = convert_all_elements_to_string($new_result2);
                
                $message = "slots fetched";
            }else{
                $message = "Sorry no slots available for this date";
            }
        }
        
        return response()->json([
            'status' => '1',
            'slots' => $formattedSlots,
            'slots2'=>$formattedSlots2,
            'full_slots'=>$fullformattedSlots,
            'message' => $message,
        ]);
    }
    public function getAvailableSlotsOld(Request $request)
    {
        $slot_list = [];
        $whatsAppService = app(WhatsAppService::class);

        $response = (new YatchController($whatsAppService))->get_yatch_day_to_slots_for_package($request);

        if (!$response instanceof \Illuminate\Http\JsonResponse) {
            return response()->json([
                'status' => '0',
                'slots' => [],
                'message' => 'Invalid response from slot service'
            ]);
        }

        // Decode the JSON response
        $slots = json_decode($response->getContent(), true);

        if (isset($slots['status']) && $slots['status'] === "1") {
            $slot_list = $slots['data']['list'] ?? [];
        }

        // Format the slots for JavaScript
        $formattedSlots = array_map(function ($slot) {
            return [
                'slot_from' => date('h:i A', strtotime($slot['slot_from'])),
                'slot_to' => date('h:i A', strtotime($slot['slot_to'])),
                'is_available' => $slot['is_available'],
            ];
        }, $slot_list);
        //printr($formattedSlots);
        return response()->json([
            'status' => '1',
            'slots' => $formattedSlots,
            'message' => 'Slots fetched successfully',
        ]);
    }

    // Save the rescheduled appointment
    public function saveReschedule(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'date'              => 'required',
            'reschedule_reason' => 'required|string',
        ]);

        try {
            $package_exttra_hour_price=0;
            $tax_data = Setting::where(['meta_key'=>'tax'])->get()->first();
            $tax_percentage = $tax_data->meta_value;
            
            $booking_date = ($request->date !='')?date('Y-m-d',strtotime($request->date)):date('Y-m-d');
            $day = date('D',strtotime($booking_date));
            $slot_from = ($request->slot_from !='')?date('H:i',strtotime($request->slot_from)):0;
            $slot_to = ($request->slot_to !='')?date('H:i',strtotime($request->slot_to)):0;
            
            // Split the time slot into 'from' and 'to'
//            list($slot_from, $slot_to) = explode('-', $request->input('slot'));

            // Find the appointment and update it with new details
            $booking = Bookings::findOrFail($request->input('id')); // Use findOrFail for better error handling
            $package_id = $booking->package_id;
            $yatch_id = $booking->yatch_id;
            if($booking->package_id > 0){
                $pacakge_data = VendorPackage::where(['id'=>$package_id])
                                    ->select(['id','name','user_id','price','offer_price','yatch_id','location','lattitude','longitude','duration'])
                                    ->get();

                if($pacakge_data->count() > 0){
                    $package_slot_to = date('H:i', strtotime('+'.$pacakge_data->first()->duration.' hours', strtotime($slot_from)));
                    

                }
            }
            
            $yatch_data = Yatch::where('active', 1)
                ->where(['id'=>$yatch_id])
                ->orderBy('created_at', 'desc')
                ->select(['*'])
                ->get();
                
            if($package_id > 0){
                $pacakge_data = $pacakge_data->first();
                $sub_total = $pacakge_data->offer_price;

                $yatch_details = $yatch_data->first();
                $rate = [];
                if($yatch_details->is_today_overrided == 1){
                    $check_today_rate = TodayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_today_rate->count() > 0){
                        $rate =  $check_today_rate->first();
                    }
                }
                if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
                    $check_special_rate = SpecialDayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_special_rate->count() > 0){
                        $rate =  $check_special_rate->first();
                    }
                }

                if(empty($rate)){
                    $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                    if($normal_rates->count() > 0){
                        $rate = $normal_rates->first();
                    }
                }
                if(empty($rate)){
                    $status = "3";
                    $message = "No rates are added for this yatch";
                }else{
                    
                    if($slot_to >0 && $package_slot_to > 0){
                        $morning_slot_start = $rate->morning_from??'09:00';
                        $morning_slot_end = $rate->morning_to??'12:00';
                        $afternonn_slot_from = $rate->afternoon_from??'12:00';
                        $afternonn_slot_end = $rate->afternoon_to??'15:00';
                        $evening_slot_start = $rate->evening_from??'15:00';
                        $evening_slot_end = $rate->evening_to??'21:00';

                        if($package_slot_to < $morning_slot_start){
                            $morning_slot_start = $package_slot_to;
                        }
                        if($slot_to > $evening_slot_end){
                            $evening_slot_end = $slot_to;
                        }

                        $times = $this->calculatePhaseHours($package_slot_to,$slot_to,$morning_slot_start,$morning_slot_end,$afternonn_slot_from,$afternonn_slot_end,$evening_slot_start,$evening_slot_end);
                        //printr($rate->toArray());
                        $morning_rate = $times['morning_hours'] * $rate->morning_rate??0;
                        $afternoon_rate = $times['afternoon_hours'] * $rate->afternoon_rate??0;
                        $evening_rate = $times['evening_hours'] * $rate->evening_rate??0;

                        // $o_data['morning_rate'] = $morning_rate;
                        // $o_data['afternoon_rate'] = $afternoon_rate;
                        // $o_data['evening_rate'] = $evening_rate;
                        // $o_data['times'] = $times;
                        $package_exttra_hour_price = $morning_rate + $afternoon_rate + $evening_rate;
                        $sub_total = $sub_total;
                        // $tax = ($sub_total * $tax_percentage) /  100;
                        // $grand_total = $sub_total + $tax;

                    }
                }
                //$slot_to = $package_slot_to;

            }else{

                $yatch_details = $yatch_data->first();
                $rate = [];
                if($yatch_details->is_today_overrided == 1){
                    $check_today_rate = TodayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_today_rate->count() > 0){
                        $rate =  $check_today_rate->first();
                    }
                }
                if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
                    $check_special_rate = SpecialDayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_special_rate->count() > 0){
                        $rate =  $check_special_rate->first();
                    }
                }

                if(empty($rate)){
                    $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                    if($normal_rates->count() > 0){
                        $rate = $normal_rates->first();
                    }
                }
                
                if(empty($rate)){
                    $status = "3";
                    $message = "No rates are added for this yatch";
                }else{
                    
                    if($slot_to >0 && $slot_from > 0){
                        $morning_slot_start = $rate->morning_from??'09:00';
                        $morning_slot_end = $rate->morning_to??'12:00';
                        $afternonn_slot_from = $rate->afternoon_from??'12:00';
                        $afternonn_slot_end = $rate->afternoon_to??'15:00';
                        $evening_slot_start = $rate->evening_from??'15:00';
                        $evening_slot_end = $rate->evening_to??'21:00';

                        if($slot_from < $morning_slot_start){
                            $morning_slot_start = $slot_from;
                        }
                        if($slot_to > $evening_slot_end){
                            $evening_slot_end = $slot_to;
                        }

                        $times = $this->calculatePhaseHours($slot_from,$slot_to,$morning_slot_start,$morning_slot_end,$afternonn_slot_from,$afternonn_slot_end,$evening_slot_start,$evening_slot_end);

                        $morning_rate = $times['morning_hours'] * $rate->morning_rate??0;
                        $afternoon_rate = $times['afternoon_hours'] * $rate->afternoon_rate??0;
                        $evening_rate = $times['evening_hours'] * $rate->evening_rate??0;

                        // $o_data['morning_rate'] = $morning_rate;
                        // $o_data['afternoon_rate'] = $afternoon_rate;
                        // $o_data['evening_rate'] = $evening_rate;
                        // $o_data['times'] = $times;
                        $sub_total = $morning_rate + $afternoon_rate + $evening_rate;
                        // $tax = ($sub_total * $tax_percentage) /  100;
                        // $grand_total = $sub_total + $tax;

                    }
                }


            }
            $amount_total = $sub_total + $booking->add_on_total	 + $booking->extra_product_prices + $package_exttra_hour_price;

            $tax = ( ($amount_total ) * $tax_percentage) /  100;
            $grand_total = $amount_total + $tax;
            
            $exttra_new_price = 0;
            $refund	= 0;
            
            if($grand_total > $booking->grand_total){
                $exttra_new_price = $grand_total - $booking->grand_total;
            }else{
                $refund	= $booking->grand_total - $grand_total;
            }
            
            $booking->booking_date      = date('Y-m-d', strtotime($request->input('date')));
            $booking->reschedule_reason = $request->input('reschedule_reason');
            $booking->slot_from         = $request->input('slot_from');
            $booking->slot_to           = $slot_to;
            $booking->reschedule_price  = $exttra_new_price;
            $booking->booking_status    = config('global.order_status_accepted');
            $booking->new_grand_total   = $grand_total;
            $booking->reschedule_refund_amount	        = $refund;
            $booking->is_rescheduled    = 1;
            $booking->reschedule_tax = $tax;
            $booking->reschedule_extra_hours_price  = $package_exttra_hour_price;
            $booking->save();

            ModifyRequest::where('booking_id', $booking->id)->delete();
            exec("php " . base_path() . "/artisan app:reschedule-mail " . $booking->id . " > /dev/null 2>&1 & ");
            // Return success response
            return response()->json(['success' => true, 'message' => 'Appointment rescheduled successfully']);
        } catch (\Exception $e) {

            // Return error response
            return response()->json(['success' => false, 'message' => 'Failed to reschedule the appointment. Please try again later.'.$e->getMessage()], 500);
        }
    }
    private function calculatePhaseHours($start_time, $end_time,$morning_start,$morning_end,$afternoon_start,$afternoon_end,$evening_start,$evening_end) {
    // Define the phase boundaries
            $morning_start = new DateTime($morning_start);
            $morning_end = new DateTime($morning_end);
            $afternoon_start = new DateTime($afternoon_start);
            $afternoon_end = new DateTime($afternoon_end);
            $evening_start = new DateTime($evening_start);
            $evening_end = new DateTime($evening_end);

            // Convert input times to DateTime objects
            $start = new DateTime($start_time);
            $end = new DateTime($end_time);

            // Initialize hour counters
            $morning_hours = 0;
            $afternoon_hours = 0;
            $evening_hours = 0;

            // Calculate hours in each phase
            if ($start < $morning_end && $end > $morning_start) {
                $phase_start = max($start, $morning_start);
                $phase_end = min($end, $morning_end);
                $morning_interval = $phase_start->diff($phase_end);
                $morning_hours += $morning_interval->h + ($morning_interval->i / 60);
            }

            if ($start < $afternoon_end && $end > $afternoon_start) {
                $phase_start = max($start, $afternoon_start);
                $phase_end = min($end, $afternoon_end);
                $afternoon_interval = $phase_start->diff($phase_end);
                $afternoon_hours += $afternoon_interval->h + ($afternoon_interval->i / 60);
            }

            if ($start < $evening_end && $end > $evening_start) {
                $phase_start = max($start, $evening_start);
                $phase_end = min($end, $evening_end);
                $evening_interval = $phase_start->diff($phase_end);
                $evening_hours += $evening_interval->h + ($evening_interval->i / 60);
            }

            return [
                'morning_hours' => $morning_hours,
                'afternoon_hours' => $afternoon_hours,
                'evening_hours' => $evening_hours
            ];
        }

    // Save the rescheduled appointment
    public function saveCancel(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'cancel_reason' => 'required|string',
        ]);

        if($request->id) {
            // Find the appointment and update it with new details
            $booking = Bookings::find($request->input('id'));
            $booking->cancel_reason = $request->input('cancel_reason');
            $booking->booking_status = config('global.order_status_cancelled');
            $booking->save();

            // Return success response
            return response()->json(['message' => 'Appointment cancelled successfully']);
        } else {
            // Return response
            return response()->json(['message' => 'Booking ID is missing']);
        }
    }
}
