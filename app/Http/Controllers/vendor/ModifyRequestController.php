<?php

namespace App\Http\Controllers\vendor;

use App\Http\Controllers\Controller;
use App\Models\Bookings;
use App\Models\ModifyRequest;
use App\Models\Vendor\YachtOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ModifyRequestController extends Controller
{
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
        $page_heading = "Reschedule Booking" . ($reporting ? " Reporting" : "");


        // Ger vendorId variable value from  request query
        $vendorId = request()->query('vendorid');
        $editstatus = request()->query('editstatus');

        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }

       /* $booking_list = ModifyRequest::with(['booking.package', 'booking.yatch', 'booking.provider'])
            ->whereHas('booking', function ($query) {
                $query->where('booking_type', 'yatch');
            });*/

        $booking_list = Bookings::with(['package','yatch','provider','modifyRequest'])->whereHas('modifyRequest') ;
        if(!empty($vendorId )){
            $booking_list=$booking_list->where('provider_user_id',$vendorId);
        }
        if ($booking_status) {
            $booking_list->where('booking_status', $booking_status);
        }
        if ($order_min_amount) {
            $booking_list->where('grand_total', '>=', $order_min_amount);
        }

        // if order max amount then filter by total amount less than or equal to the order max amount
        if ($order_max_amount) {
            $booking_list->where('grand_total', '<=', $order_max_amount);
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
            $query->where('total', '>=', $order_min_amount);
        }

        // if order max amount then filter by total amount less than or equal to the order max amount
        if ($order_max_amount) {
            $query->where('total', '<=', $order_max_amount);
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
        $booking_list=$booking_list->orderBy('id','desc')->paginate(10);
         //dd($booking_list->toArray());
        // Pass the yachts data to the view
        return view('admin.customers.modify_request.list', compact('page_heading', 'type','booking_list', 'user_id', 'bookings', 'editstatus'));

    }

    public function view($id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Reschedule Booking";


        // Get the Yacht orders by the user id and the order id
        //$booking = YachtOrder::with("yacht.yatchType")->with("yacht.photos")->where('user_id', $user_id)->where('id', $id)->first();

        $booking = Bookings::with(['package','yatch','booking_addons','booking_addons.addon_product','booking_products','booking_products.product','category_texts'])->where(['id'=>$id])->first();
        $modify_request = ModifyRequest::where('booking_id', $booking->id)->first();

        // If the booking is not found then redirect to the restricted page
        if (!$booking) {
            return redirect()->route('admin.restricted_page');
        }


        // Pass the data to the view
        return view('admin.customers.modify_request.view', compact('page_heading', 'booking', 'modify_request'));
    }

}
