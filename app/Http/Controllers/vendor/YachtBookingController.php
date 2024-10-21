<?php

namespace App\Http\Controllers\vendor;

use App\Exports\ExcelExporter;
use App\Http\Controllers\Admin\YatchBookingController;
use App\Models\Vendor\Yatch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Validator;
use DateTime;
use Illuminate\Support\Facades\Auth;
use App\Models\CountryModel;
use App\Models\Facility;
use App\Models\User;
use App\Models\Vendor\PackageOrdAddon;
use App\Models\Vendor\PackageOrder;
use App\Models\Vendor\PackageOrdProd;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\VendorPackage;
use App\Models\Vendor\YachtOrder;
use App\Models\YachtType;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use App\Models\Bookings;

class YachtBookingController extends Controller
{
    /**
     * Display a listing of the resource.
     * @param {"admin" | "vendor"}  $type
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request, $type, $user_id)
    {
        $reporting = $request->reporting ?? null;


        // If it's not a reporting page then check the permission
        if (!$reporting && !get_user_permission('yacht_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        } else if ($reporting && !get_user_permission('reporting_yacht_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the query parameters
        $customer_name = $request->customer_name ?? null;
        $customer_email = $request->customer_email ?? null;
        $vendor_name = $request->vendor_name ?? null;
        $vendor_email = $request->vendor_email ?? null;
        $yacht_name = $request->yacht_name ?? null;
        $booking_status = $request->booking_status ?? null;
        $order_min_amount = $request->order_min_amount ?? null;
        $order_max_amount = $request->order_max_amount ?? null;

        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $export = $request->export ?? null;


        // Append "Reporting" if the $reporting is not null
        $page_heading = "Yacht Booking" . ($reporting ? " Reporting" : "");


        // Ger vendorId variable value from  request query
        $vendorId = request()->query('vendorid');
        $editstatus = request()->query('editstatus');

        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the package orders by the user id
        $query = YachtOrder::with(["yacht" => function ($query) {
            $query->withTrashed();
        }, "yacht.user", "yacht.yatchType"])->with("user")->orderBy("date", "desc");


        if ($user_id !== "all") {
            $query->where('user_id', $user_id);
        }

        if ($vendorId) {
            $query->where('vendor_id', $vendorId);
        }


        // if customer name then filter by user.name by lowercasing the name
        if ($customer_name) {
            $query->whereHas('user', function ($q) use ($customer_name) {
                $q->whereRaw('LOWER(name) like ?', ['%' . strtolower($customer_name) . '%']);
            });
        }

        // if customer email then filter by user.email by lowercasing the email
        if ($customer_email) {
            $query->whereHas('user', function ($q) use ($customer_email) {
                $q->whereRaw('LOWER(email) like ?', ['%' . strtolower($customer_email) . '%']);
            });
        }

        // if vendor name then filter by vendor.name by lowercasing the name
        if ($vendor_name) {
            $query->whereHas('yacht.user', function ($q) use ($vendor_name) {
                $q->whereRaw('LOWER(name) like ?', ['%' . strtolower($vendor_name) . '%']);
            });
        }

        // if vendor email then filter by vendor.email by lowercasing the email
        if ($vendor_email) {
            $query->whereHas('yacht.user', function ($q) use ($vendor_email) {
                $q->whereRaw('LOWER(email) like ?', ['%' . strtolower($vendor_email) . '%']);
            });
        }

        // if yacht name then filter by yacht.name by lowercasing the name
        if ($yacht_name) {
            $query->whereHas('yacht', function ($q) use ($yacht_name) {
                $q->whereRaw('LOWER(name) like ?', ['%' . strtolower($yacht_name) . '%']);
            });
        }

        // if booking status then filter by status
        if ($booking_status) {
            $query->where('status', $booking_status);
        }

        // if order min amount then filter by total amount greater than or equal to the order min amount
        if ($order_min_amount) {
            $query->where('grand_total', '>=', $order_min_amount);
        }

        // if order max amount then filter by total amount less than or equal to the order max amount
        if ($order_max_amount) {
            $query->where('grand_total', '<=', $order_max_amount);
        }


        // if from date then filter by date greater than or equal to the from date
        if ($from_date) {

            // Convert the date to the date and time format 08-May-2024 04:21 AM to set the time to 00:00:00
            $from_date = date('d-M-Y h:i A', strtotime($from_date . " 00:00:00"));

            $query->where('date', '>=', $from_date);
        }

        // if to date then filter by date less than or equal to the to date
        if ($to_date) {

            // Convert the date to the date and time format to set the time to 23:59:59
            $to_date = date('d-M-Y h:i A', strtotime($to_date . " 23:59:59"));

            $query->where('date', '<=', $to_date);
        }


        if ($export) {
            return $this->excelReporting($query);
        }

        $bookings = $query->paginate(10);


        // Pass the yachts data to the view
        return view('admin.customers.yacht_booking.list', compact('page_heading', 'type', 'user_id', 'bookings', 'editstatus'));

    }

    public function index_v2(Request $request, $type, $user_id)
    {
        $reporting = $request->reporting ?? null;


        // If it's not a reporting page then check the permission
        if (!$reporting && !get_user_permission('yacht_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        } else if ($reporting && !get_user_permission('reporting_yacht_booking', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the query parameters
        $customer_name = $request->customer_name ?? null;
        $customer_email = $request->customer_email ?? null;
        $vendor_name = $request->vendor_name ?? null;
        $vendor_email = $request->vendor_email ?? null;
        $yacht_name = $request->yacht_name ?? null;
        $booking_status = $request->booking_status ?? null;
        $order_min_amount = $request->order_min_amount ?? null;
        $order_max_amount = $request->order_max_amount ?? null;

        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $export = $request->export ?? null;


        // Append "Reporting" if the $reporting is not null
        $page_heading = "Yacht Booking" . ($reporting ? " Reporting" : "");


        // Ger vendorId variable value from  request query
        $vendorId = request()->query('vendorid');
        $editstatus = request()->query('editstatus');

        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }
        $booking_list = Bookings::with(['package','yatch','provider'])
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
        ,'bookings.dial_code'
        ,'bookings.phone_number'
        )
        ->where('booking_type','yatch')->where('booking_status', '<>', 0);;
        if(!empty($vendorId )){
            $booking_list=$booking_list->where('provider_user_id',$vendorId);
        }
        // Get the package orders by the user id
        $query = YachtOrder::with(["yacht" => function ($query) {
            $query->withTrashed();
        }, "yacht.user", "yacht.yatchType"])->with("user")->orderBy("date", "desc");
        
        if($request->booking_status != ''){
            $booking_list = $booking_list->where(['booking_status'=>$request->booking_status]);
        } 

        if ($user_id !== "all") {
            $booking_list->where('user_id', $user_id);
        }

        if ($vendorId) {
            $booking_list->where('vendor_id', $vendorId);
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

        // if yacht name then filter by yacht.name by lowercasing the name
        if ($yacht_name) {
            $booking_list->whereHas('yatch', function ($q) use ($yacht_name) {
                $q->whereRaw('LOWER(name) like ?', ['%' . strtolower($yacht_name) . '%']);
            });
        }

        // if booking status then filter by status
        if ($booking_status) {
            if($booking_status == 'completed'){
                $booking_list->where('booking_status', 2);
            } else if($booking_status == 'cancelled'){
                $booking_list->where('booking_status', 10);
            } else if($booking_status == 'accepted'){
                $booking_list->where('booking_status', 1);
            } else if($booking_status == 'pending'){
                $booking_list->where('booking_status', 0);
            }
        }

        // if order min amount then filter by total amount greater than or equal to the order min amount
        if ($order_min_amount) {
            $booking_list->where('grand_total', '>=', $order_min_amount);
        }

        // if order max amount then filter by total amount less than or equal to the order max amount
        if ($order_max_amount) {
            $booking_list->where('grand_total', '<=', $order_max_amount);
        }


        // if from date then filter by date greater than or equal to the from date
        if ($from_date) {

            // Convert the date to the date and time format 08-May-2024 04:21 AM to set the time to 00:00:00
            $from_date = DateTime::createFromFormat('d/m/Y H:i:s', $from_date . ' 00:00:00')
                ->format('d-M-Y h:i A');

            $booking_list->where('booking_date', '>=', $from_date);
        }

        // if to date then filter by date less than or equal to the to date
        if ($to_date) {


            $to_date = DateTime::createFromFormat('d/m/Y H:i:s', $to_date . ' 00:00:00')
            ->format('d-M-Y h:i A');     
            
            $booking_list->where('booking_date', '<=', $to_date);
        }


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
        ,'bookings.dial_code'
        ,'bookings.phone_number'
        )->orderBy('id', 'desc');


        if ($export) {
            return $this->excelReporting($booking_list, $booking_list);
        }

        $booking_list = $booking_list->paginate(10);
        $bookings = $booking_list;
        
        // Pass the yachts data to the view
        return view('admin.customers.yacht_booking.list_v2', compact('page_heading', 'type','booking_list', 'user_id', 'bookings', 'editstatus'));

    }


    public function view($type, $user_id, $id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yacht Booking";


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the Yacht orders by the user id and the order id
        //$booking = YachtOrder::with("yacht.yatchType")->with("yacht.photos")->where('user_id', $user_id)->where('id', $id)->first();

        $booking = YachtOrder::with([
            "yacht" => function ($query) {
                $query->withTrashed();
            }
        ], "yacht.yatchType", "yacht.photos")
            ->where('user_id', $user_id)
            ->where('id', $id)
            ->first();



        // If the booking is not found then redirect to the restricted page
        if (!$booking) {
            return redirect()->route('admin.restricted_page');
        }


        // Pass the data to the view
        return view('admin.customers.yacht_booking.view', compact('page_heading', 'type', 'user_id', 'booking'));
    }

    public function view_v2($id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yacht Booking";



        // Get the Yacht orders by the user id and the order id
        //$booking = YachtOrder::with("yacht.yatchType")->with("yacht.photos")->where('user_id', $user_id)->where('id', $id)->first();

        $booking = Bookings::with(['package','yatch','booking_addons','booking_addons.addon_product','booking_products','booking_products.product','category_texts'])->where(['id'=>$id])->first();


        // If the booking is not found then redirect to the restricted page
        if (!$booking) {
            return redirect()->route('admin.restricted_page');
        }


        // Pass the data to the view
        return view('admin.customers.yacht_booking.view_v2', compact('page_heading', 'booking'));
    }



    public function create($type, $vendor_user_id, $id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }

        $yachtId = $id;


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($vendor_user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // Get the yacht by the id and the user id
        $yacht = Yatch::where('user_id', $vendor_user_id)->find($yachtId);


        // if the yacht is not found then redirect to the restricted page
        if (!$yacht) {
            return redirect()->route('admin.restricted_page');
        }



        $page_heading = "Book Yacht";
        $id = "";
        $user_id = $vendor_user_id;
        $adults = 0;
        $child = 0;
        $yacht_id = $yacht->id;

        // Get countries using model object not db object
        $countries = CountryModel::all();


        // Get customers users
        $customers = User::where('user_type_id', 2)->orderBy("name", "asc")->get();

        $location = "";
        $lattitude = "";
        $longitude = "";


        return view('vendor.yacht_booking.create', compact('page_heading', 'type', 'user_id', 'vendor_user_id', 'id', 'adults', 'child', 'countries', 'yacht_id', 'customers', 'location', 'lattitude', 'longitude'));
    }


    static function CalculateDurationHours($start_time, $end_time)
    {

        // Ready the date time from $start_time and $end_time (provided in i.e 11:00 AM format) and calculate the difference. Round up the hour
        $start_time = date('Y-m-d H:i:s', strtotime($start_time));
        $end_time = date('Y-m-d H:i:s', strtotime($end_time));

        $start_time = strtotime($start_time);
        $end_time = strtotime($end_time);

        $duration = $end_time - $start_time;

        $hours = $duration / 3600;

        return (int)ceil($hours);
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
                // validate time in 12 hour format
                'start_time' => [
                    'required',
                    'regex:/^(0?[1-9]|1[0-2]):[0-5][0-9]\s[APap][mM]$/',
                ],
                // validate time in 12 hour format
                'end_time' => [
                    'required',
                    'regex:/^(0?[1-9]|1[0-2]):[0-5][0-9]\s[APap][mM]$/',
                ],
                'guests_adults' => 'required',
                'guests_children' => 'required',
                'booking_for' => 'required',
                'yacht_id' => 'required',
                'vendor_user_id' => 'required',
                'send_as_gift' => 'required',
                // 'txt_pickup_point' => 'required',
                // 'pickup_point' => 'required',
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


            // ----- Get the yacht by the id and ready the products --------


            // Get the package by the id and the user id
            $yacht = Yatch::with("ratesSchedule")->with('rates')->where('user_id', $request->vendor_user_id)->find($request->yacht_id);

            // If the yacht is not found then return the error response
            if (!$yacht) {
                return $returnResponse("0", "Yacht not found");
            }

            // ----------------------------------------


            // Db transaction
           // Db::beginTransaction();


            // Create the order
            $Order = new YachtOrder();
            $Order->user_id = $customer_id;
            $Order->yatch_id = $request->yacht_id;
            $Order->date = $request->date;
            $Order->start_time = $request->start_time;
            $Order->end_time = $request->end_time;
            $Order->guests_adults = $request->guests_adults;
            $Order->guests_children = $request->guests_children;
            $Order->booking_for = $request->booking_for;
            $Order->cstmr_title = $request->cstmr_title ?? "mr";
            $Order->cstmr_first_name = $request->cstmr_first_name ?? null;
            $Order->cstmr_last_name = $request->cstmr_last_name ?? null;
            $Order->cstmr_email = $request->cstmr_email ?? null;
            $Order->cstmr_dial_code = $request->cstmr_dial_code ?? null;
            $Order->cstmr_phone = $request->cstmr_phone ?? null;
            $Order->send_as_gift = $request->send_as_gift;

            // Extract the long and lat from the location
            $lat = "";
            $long = "";
            if ($request->pickup_point) {
                $location = explode(",", $request->pickup_point);
                $lat = $location[0];
                $long = $location[1];
            }


            // $Order->location_name = $request->txt_pickup_point;
            // $Order->lattitude = $lat;
            // $Order->longitude = $long;

            $Order->location_name = "location";
            $Order->lattitude = 123;
            $Order->longitude = 123;

            // Calculate the duration hours
            $duration_hours = YachtBookingController::CalculateDurationHours($Order->start_time, $Order->end_time);


            // Get the rates schedule
            $rates_schedules = $yacht->ratesSchedule;


            $bookingDate = $request->date;

            // Ready the above date object, the string is in this format 2024-05-15
            $bookingDate = date('Y-m-d', strtotime($bookingDate));

            // If above booking date is equal to the today date
            $isToday = $bookingDate == date('Y-m-d');

            // get 3 letter day format of above date
            $bookingDayLetters = strtolower(date('D', strtotime($bookingDate)));

            // Full day name
            $bookingDayFull = date('l', strtotime($bookingDate));

            // --------------- Check if the yacht schedule is available for booking date if enabled yacht schedule for booking date ---------------

            if ($rates_schedules) {

                // Get the today day 3 letter format and lowercase
                //$today = strtolower(date('D'));

                // If schedule activate for the booking day
                $active = $rates_schedules[$bookingDayLetters];

                // If active
                if ($active) {
                    //@ todo check if the time is in the range of the schedule time
                } // if today schedule rate active

            }

            // ------------------------------------------------


            // Get the rates
            $rates = $yacht->rates;


            // Formate the rates
            $formatedRates = YacthRateController::getFormatedRates($rates);


            // The rates order are
            /*
        // formatedRates
        [
   "yatchSpecialDayRates" => array:1 [
    0 => array:17 [
      "id" => 17
      "yatch_id" => 5
      "type" => "s_day"
      "day" => null
      "date" => "2024-04-20"
      "mon_s" => 12
      "mon_e" => 13
      "mon_r" => "10.00"
      "aft_s" => 14
      "aft_e" => 20
      "aft_r" => "20.00"
      "eve_s" => 21
      "eve_e" => 23
      "eve_r" => "30.00"
      "created_at" => "2024-04-19T20:00:07.000000Z"
      "updated_at" => "2024-04-19T20:00:07.000000Z"
      "data" => "0"
    ],
  "yatchNormalRates" => array:2 [
    "fri" => array:17 [
      "id" => 13
      "yatch_id" => 5
      "type" => "n_day"
      "day" => null
      "date" => null
      "mon_s" => 12
      "mon_e" => 14
      "mon_r" => "10.00"
      "aft_s" => 16
      "aft_e" => 17
      "aft_r" => "20.00"
      "eve_s" => 18
      "eve_e" => 19
      "eve_r" => "20.00"
      "created_at" => "2024-04-13T20:39:24.000000Z"
      "updated_at" => "2024-04-13T20:39:24.000000Z"
      "data" => "fri"
    ]
    "mon" => array:17 [
      "id" => 12
      "yatch_id" => 5
      "type" => "n_day"
      "day" => null
      "date" => null
      "mon_s" => 10
      "mon_e" => 13
      "mon_r" => "20.00"
      "aft_s" => 14
      "aft_e" => 15
      "aft_r" => "20.00"
      "eve_s" => 16
      "eve_e" => 17
      "eve_r" => "20.00"
      "created_at" => "2024-04-13T20:38:04.000000Z"
      "updated_at" => "2024-04-13T20:38:15.000000Z"
      "data" => "mon"
    ]
  ]
  "yatchTodayRates" => null
  "overrideSd_Nd" => "1"
  "overrideNd" => "1"
]
        1-> If override spcial and normal day is true then get the today rates if supplied
        2-> Else the override normal day is tick then get the rate from the spcial day if conditions matched
        3-> Else get the normal day rate
        */

            $continueCondition = true;
            $rate = 0;
            $type = "";

            // -------------- if booking date is today date, Get the today rates if override spcial and normal day is true then get the today rates if supplied --------------

            // If override spcial and normal day is true then get the today rates if supplied
            if ($formatedRates['overrideSd_Nd'] == "1" && $isToday) {

                // Get the today rates
                $todayRates = $formatedRates['yatchTodayRates'];

                // if the rate is not null then get the rate
                if ($todayRates) {

                    // Get the rate for the time range
                    $rateArr = YachtBookingController::getRateForTimeRange($todayRates, $Order->start_time, $Order->end_time);

                    $rate = $rateArr['rate'];
                    $type = "Today -> " . $rateArr['type'];
                    $continueCondition = false;

                }
            }

            // -------------------------------------------------



            // -------------- if the override spcial and normal day is disabled and the override normal day is tick then get the rate from the spcial day if conditions matched --------------

            // If override spcial and normal day is disabled and the override normal day is tick then get the rate from the spcial day if conditions matched
            if ($formatedRates['overrideNd'] == "1" && $continueCondition) {


                // Loop through the spcial day rates
                foreach ($formatedRates['yatchSpecialDayRates'] as $spcialRate) {

                    // Convert the $rate["date"] to the date
                    $rate_date = date('Y-m-d', strtotime($spcialRate["date"]));


                    // Check if the day is the same as the bookin day
                    if ($rate_date == $bookingDate) {

                        // Get the rate for the time range
                        $rateArr = YachtBookingController::getRateForTimeRange($spcialRate, $Order->start_time, $Order->end_time);

                        // If the rate is not null then get the rate
                        if ($rateArr['rate']) {

                            $rate = $rateArr['rate'];
                            $type = "Special Day -> " . $rate_date . " -> " . $rateArr['type'];
                            $continueCondition = false;
                            break;
                        }
                    }
                }
            }

            // --------------------------------------------------------


            // -------------- If both overides are disabled then Get the normal day rate --------------

            // If the continue condition is true then get the normal day rate
            if ($continueCondition) {


                // if $bookingDayLetters did not exist in the $formatedRates['yatchNormalRates'] then return error
                if (!array_key_exists($bookingDayLetters, $formatedRates['yatchNormalRates'])) {
                    return $returnResponse("0", "Rate not available for the selected date!");
                }

                // Get the rate for the booking day
                $rateArr = YachtBookingController::getRateForTimeRange($formatedRates['yatchNormalRates'][$bookingDayLetters], $Order->start_time, $Order->end_time);

                // If the rate is not null then get the rate
                if ($rateArr['rate']) {
                    $rate = $rateArr['rate'];
                    $type = "Normal Day -> " . $bookingDayFull . " -> " . $rateArr['type'];
                    $continueCondition = false;
                }
            }


            // If no rate is found then return the error response
            if ($continueCondition) {
                return $returnResponse("0", "Rate not found");
            }


            // Convert to double
            $rate = (float)$rate;


            // --------- Calculate the total, tax and discount ------------

            // If package offer price is not null then use the offer price else use the price
            $total = $rate * $duration_hours;
            $tax = 0;
            $discount = 0;

            // ------------------------------------------------------------



            // --------------- Other ---------------------

            $Order->vendor_id = $request->vendor_user_id;
            // Generate the 3 digits + timestamp random number
            $Order->order_number = rand(100, 999) . time();
            $Order->rate = $rate;
            $Order->rates_type = $type;
            $Order->total = $total;
            $Order->tax = 0;
            $Order->discount = 0;
            $Order->payment_method = "manual";
            $Order->status = "upcoming";

            // -----------------------------------------


            // Save the package order
            $Order->save();

            //DB::commit();

            return $returnResponse("1", "Booking Added Successfully");
        } catch (QueryException $e) {
            //DB::rollBack();
            return $returnResponse("0", "SQL Error", $e);
        } catch (Exception $e) {
            //DB::rollBack();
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
        $order = YachtOrder::where('id', $request->orderId)->where('vendor_id', $vendor_user_id)->first();

        if ($order) {
            $order->status = $request->status;
            $order->save();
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


    public static function Deprecated_convertTo24HourFormat($time)
    {

        // Check if the time string did not contains a colon
        if (strpos($time, ':') === false) {
            // If it doesn't, append ':00' to indicate minutes
            $time .= ':00';
        }

        return date('H:i', strtotime($time));
    }



    private static function strtotimeFromTimeString($time)
    {
        return strtotime(date('Y-m-d H:i:s', strtotime($time)));
    }

    public static function getRateForTimeRange($timeRanges, $startTime, $endTime)
    {

        // inline function to return the rate
        $returnRate = function ($rate = null, $type = "") {
            return [
                "rate" => $rate,
                "type" => $type
            ];
        };

        // inline function to get the full type by sub type mon equals to morning, aft equals to afternoon and eve equals to evening
        $getFullType = function ($subType) {
            switch ($subType) {
                case 'mon':
                    return "Morning";
                case 'aft':
                    return "Afternoon";
                case 'eve':
                    return "Evening";
                default:
                    return "";
            }
        };

        // Ready the timestamps
        $startTime = YachtBookingController::strtotimeFromTimeString($startTime);
        $endTime = YachtBookingController::strtotimeFromTimeString($endTime);



        // If the time ranges are empty, return null
        if (!$timeRanges) {
            return $returnRate();
        }

        $keysT = ["mon", "aft", "eve"];

        // Reverse the keyrs
        $keysT_reverse = array_reverse($keysT);

        // Loop through the time ranges to get the matching time range
        foreach ($keysT as $key) {
            // Extract start and end times from the key and convert them to 24-hour format
            $startKey = $key . '_s';
            $endKey = $key . '_e';
            $rangeStartTime = $timeRanges[$startKey];
            $rangeEndTime = $timeRanges[$endKey];

            // Ready the timestamps
            $rangeStartTime = YachtBookingController::strtotimeFromTimeString($rangeStartTime);
            $rangeEndTime = YachtBookingController::strtotimeFromTimeString($rangeEndTime);


            // Check if the end time is less than or equal then it's matched with the current time range
            if ($endTime <= $rangeEndTime) {

                $irate = $timeRanges[$key . '_r'];
                $itype = $getFullType($key);

                // If a match is found, return the rate
                return $returnRate($irate, $itype);
            }
        }

        // We are here it means the matching time range was not found so loop through the time ranges again to get the starting time range
        // Reverse the loop to get the starting time range
        foreach ($keysT_reverse as $key) {
            // Extract start and end times from the key and convert them to 24-hour format
            $startKey = $key . '_s';
            $endKey = $key . '_e';
            $rangeStartTime = $timeRanges[$startKey];
            $rangeEndTime = $timeRanges[$endKey];

            // Ready the timestamps
            $rangeStartTime = YachtBookingController::strtotimeFromTimeString($rangeStartTime);
            $rangeEndTime = YachtBookingController::strtotimeFromTimeString($rangeEndTime);


            // Check if the supplied start time falls within this time range
            if ($startTime >= $rangeStartTime) {

                $irate = $timeRanges[$key . '_r'];
                $itype = $getFullType($key);

                // If a match is found, return the rate
                return $returnRate($irate, $itype);
            }
        }

        // If no matching time range is found, return null
        return $returnRate();
    }

    private function excelReporting($users_db, $booking_list)
    {
        $list = $booking_list->get(); 
        $rows = array();
        $i = 1;
    
        foreach ($list as $key => $booking) {
            $startTime = strtotime($booking->slot_from);
            $endTime = strtotime($booking->slot_to);
    
            // Calculate total hours duration
            $hours = ceil(abs($endTime - $startTime) / 3600);
    
            // Customer information
            $customer_name = $booking->first_name . ' ' . $booking->last_name;
            $customer_email = $booking->email;

            $customer_phone = '+' . ($booking->dial_code ?? '') . ' ' . ($booking->phone_number ?? '');
    
            // Captain information
            $captain_name = $booking->yatch->captain_name ?? '-';
            $captain_phone = '+' . ($booking->yatch->captain_dial_code ?? '') . ' ' . ($booking->yatch->captain_phone ?? '-');
    
            $rows[$key]['i'] = $i;
            $rows[$key]['booking_id'] = $booking->booking_id;
            $rows[$key]['order_total'] = $booking->sub_total ?? '-';
            $rows[$key]['order_discount'] = $booking->discount ?? '-';
            $rows[$key]['order_tax'] = $booking->tax ?? '-';
            $rows[$key]['grand_total'] = $booking->grand_total;
            $rows[$key]['order_date'] = web_date_in_timezone($booking->created_at, 'd-M-Y h:i A');
            $rows[$key]['booking_for'] = ucfirst($booking->booking_for);
            $rows[$key]['booking_date'] = web_date_in_timezone($booking->booking_date, 'd-M-Y');
            $rows[$key]['booking_status'] = ucfirst(get_booking_status_text($booking->booking_status));
            $rows[$key]['check_in'] = date("h:i A", strtotime($booking->slot_from));
            $rows[$key]['check_out'] = date("h:i A", strtotime($booking->slot_to));
            $rows[$key]['total_hours'] = $hours;
            $rows[$key]['guests'] = $booking->guests_adults . " Adults & " . $booking->guests_children . " Children";
            $rows[$key]['customer_name'] = $customer_name;
            $rows[$key]['customer_email'] = $customer_email;
            $rows[$key]['customer_phone'] = $customer_phone;
            $rows[$key]['captain_name'] = $captain_name;
            $rows[$key]['captain_phone'] = $captain_phone;
            $rows[$key]['yacht_name'] = $booking->yatch->name ?? '-';
            $rows[$key]['yacht_size'] = $booking->yatch->size ?? '-';
            $rows[$key]['yacht_capacity'] = $booking->yatch->capacity ?? '-';
            $rows[$key]['yacht_type'] = $booking->yatch->yatchType->name ?? '-';
    
            $i++;
        }
    
        $headings = [
            "#",
            "Booking id",
            "Order Total Amount",
            "Order Discount Amount",
            "Order Tax",
            "Order Grand Total",
            "Order Date",
            "Booking For",
            "Booking Date",
            "Booking Status",
            "Check in",
            "Check out",
            "Total Hours Duration",
            "Number of guests",
            "Customer Name",
            "Customer Email",
            "Customer Phone",
            "Captain Name",
            "Captain Phone",
            "Yacht Name",
            "Yacht Size",
            "Yacht Capacity",
            "Yacht Type",
        ];
    
        // Generate filename
        $file_name = 'yacht_bookings_' . date('d_m_Y_h_i_s') . '.xlsx';
        return ExcelExporter::exportToExcel($headings, $rows, $file_name);
    }
    

}
