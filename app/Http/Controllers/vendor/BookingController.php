<?php

namespace App\Http\Controllers\vendor;

use App\Models\AccountType;
use App\Models\ActivityType;
use App\Models\AddonCategories;
use App\Http\Controllers\Controller;
use App\Models\Vendor\VendorAddon;
use Illuminate\Http\Request;
use DB;
use Validator;
use App\Models\Bookings;

class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $booking_list = Bookings::with(['package','yatch','provider'])->where('is_reviewed',1);
        $booking_list = $booking_list->paginate(10);
        $page_heading = "Reviews Booking";

        return view('admin.customers.booking_reviews.list_v2', compact('page_heading', 'booking_list'));
    }

 
    
    
}
