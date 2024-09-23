<?php

namespace App\Http\Controllers\vendor;

use App\Http\Controllers\Controller;
use App\Models\Vendor\YachtRatesSchedule;
use App\Models\Vendor\Yatch;
use App\Models\Vendor\YatchRate;
use App\Models\YatchNormalRates;
use App\Models\SpecialDayRates;
use App\Models\TodayRates;
use Illuminate\Http\Request;
use DB;
use Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;


class YacthRateController extends Controller
{


    public static function getFormatedRates($yatchRates)
    {
        $yatchSpecialDayRates = [];
        $yatchNormalRates = [];
        $yatchTodayRates = null;
        $overrideSd_Nd = 0;
        $overrideNd = 0;
        foreach ($yatchRates as $rate) {

            if ($rate->type == 's_day') {
                $yatchSpecialDayRates[] = $rate->toArray();
            }

            if ($rate->type == 'n_day') {
                $yatchNormalRates[$rate->data] = $rate->toArray();
            }

            if ($rate->type == 't_day') {

                // It is not array because it is only one record
                $yatchTodayRates = $rate->toArray();
            }

            if ($rate->type == 'ovr_sd_nd') {
                $overrideSd_Nd = $rate->data;
            }

            if ($rate->type == 'ovr_nd') {
                $overrideNd = $rate->data;
            }
        }

        return [
            "yatchSpecialDayRates" => $yatchSpecialDayRates,
            "yatchNormalRates" =>  $yatchNormalRates,
            "yatchTodayRates" => $yatchTodayRates,

            // Override special day normal day
            "overrideSd_Nd" => $overrideSd_Nd,

            // Override normal day
            "overrideNd" => $overrideNd,

        ];
    }

    public function index($type, $user_id, $id)
    {

        $page_heading = "Yacht Rates";

        // if the supplied request user_id is not the same as the logged-in user's id then check if the logged-in user is an admin
        if ($user_id != auth()->id()) {
            $isAdmin = Auth::user()->user_type_id === 1;
            if (!$isAdmin) {
                return view('admin.unauthorized_access');
            }
        }

        $yatch = Yatch::where('id', $id)->where('user_id', $user_id)->first();
        // If the yatch does not exist then return unauthorized access view
        if (!$yatch) {
            return view('admin.unauthorized_access');
        }
        $normal_rates=$yatch->normalRates->groupBy('day');
        // Get the yatch rates record by the yatch object and the type should be "s_day"
        $yatchRates = $yatch->rates()->get();

        $formatedRates = YacthRateController::getFormatedRates($yatchRates);

        // Separate the rates
        $yatchSpecialDayRates = SpecialDayRates::where(['yatch_id'=>$yatch->id])->whereDate('date','>=',date('Y-m-d'))->orderBy('date','asc')->get();
        $yatchNormalRates = $formatedRates["yatchNormalRates"];
        $yatchTodayRates = $formatedRates["yatchTodayRates"];
        $overrideSd_Nd = $formatedRates["overrideSd_Nd"];
        $overrideNd = $formatedRates["overrideNd"];

        $today_rates = TodayRates::where(['date'=>date('Y-m-d'),'yatch_id'=>$yatch->id])->get();
        if($today_rates->count() > 0){
            $yatchTodayRates = $today_rates->first();
        }
        
        return view('vendor.yatchs.yatch_rates', compact('yatch','normal_rates','page_heading', 'type', 'id', 'user_id', 'yatchSpecialDayRates', 'yatchNormalRates', 'yatchTodayRates', 'overrideSd_Nd', 'overrideNd'));
    }



    private function ValidateTimes(Request $request, $requiredDate = false)
    {

        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };


        // Validate the request
        $validator = Validator::make($request->all(), [
            'mon_s' => 'required',
            'mon_e' => 'required',
            'mon_r' => 'required',
            'aft_s' => 'required',
            'aft_e' => 'required',
            'aft_r' => 'required',
            'eve_s' => 'required',
            'eve_e' => 'required',
            'eve_r' => 'required',
            // if $requiredDate is true then validate the date
            'date' => $requiredDate ? 'required' : ''
        ]);

        // Verify the validation and return error if it fails
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
            return $returnResponse($status, $message, $errors);
        }

        return true;
    }


    // Update the norma/ rates data
    private function store_NormalDay(Request $request, $yatch)
    {


        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        // ----- Validate the times -----

        $validateTimes = $this->ValidateTimes($request);
        if ($validateTimes !== true) {
            return $validateTimes;
        }

        // ------------------------------

        // Check if the data is not provided in request then return error
        if (!$request->data) {
            return $returnResponse("0", "Data not provided");
        }

        $validVals = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

        // Check if the data is not in the validVals array then return error
        if (!in_array($request->data, $validVals)) {
            return $returnResponse("0", "Invalid data");
        }


        // Get the yatch rate by the type "n_day" and the data
       // $yatchRate = $yatch->rates()->where('type', 'n_day')->where('data', $request->data)->first();

        $rate = YatchNormalRates::where('day', $request->data)->where('yatch_id',$request->yacht_id)->first();
        
       
        if(empty($rate)){
            
            $rate = new YatchNormalRates();
        }
        
        $rate->yatch_id = $request->yacht_id;
        $rate->day = $request->data;
        
        // Handle time fields and ensure they are correctly formatted as 'H:i:s' (e.g., '14:00:00')
        $rate->morning_from = !empty($request->mon_s) ? date('H:i:s', strtotime($request->mon_s)) : null;
        $rate->morning_to   = !empty($request->mon_e) ? date('H:i:s', strtotime($request->mon_e)) : null;
        
        $rate->morning_rate = $request->mon_r ?? 0;
        
        $rate->afternoon_from = !empty($request->aft_s) ? date('H:i:s', strtotime($request->aft_s)) : null;
        $rate->afternoon_to   = !empty($request->aft_e) ? date('H:i:s', strtotime($request->aft_e)) : null;
        
        $rate->afternoon_rate = $request->aft_r ?? 0;
        
        $rate->evening_from = !empty($request->eve_s) ? date('H:i:s', strtotime($request->eve_s)) : null;
        $rate->evening_to   = !empty($request->eve_e) ? date('H:i:s', strtotime($request->eve_e)) : null;
        
        // Fixing the potential error by ensuring 'evening_rate' is a numeric value (not time)
        $rate->evening_rate = $request->eve_r ?? 0;
        
        $rate->created_at = now(); // Using Laravel's now() helper for timestamps
        $rate->updated_at = now();
        
        $rate->save();
        
        
        // Return success using function returnResponse
        return $returnResponse("1", "Rates updated successfully");
    }


    // Update the special day rates data
    private function store_SpecialDay(Request $request, $yatch)
    {


        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        // ----- Validate the times and date -----

        $validateTimes = $this->ValidateTimes($request, true);
        if ($validateTimes !== true) {
            return $validateTimes;
        }

        // ------------------------------

        $check_exist = SpecialDayRates::where(['date'=>date('Y-m-d',strtotime($request->date)),'yatch_id'=>$yatch->id])->where('id','!=',$request->id)->get();
        if($check_exist->count() > 0){
            return $returnResponse("0", "The date already exist");
        }

        $successMsg = "Special day rates updated successfully";

        // If the id is provided then get the record by the id else create new record
        if ($request->id) {
            $rate = SpecialDayRates::find($request->id);
        } else {
            $successMsg = "Special day rates added successfully";
            $rate = new SpecialDayRates();
            $rate->created_at = now(); // Using Laravel's now() helper for timestamps
        }



        // Add the today rates data
        $rate->yatch_id = $yatch->id;
        $rate->date = date('Y-m-d',strtotime($request->date));
        
        // Handle time fields and ensure they are correctly formatted as 'H:i:s' (e.g., '14:00:00')
        $rate->morning_from = !empty($request->mon_s) ? date('H:i:s', strtotime($request->mon_s)) : null;
        $rate->morning_to   = !empty($request->mon_e) ? date('H:i:s', strtotime($request->mon_e)) : null;
        
        $rate->morning_rate = $request->mon_r ?? 0;
        
        $rate->afternoon_from = !empty($request->aft_s) ? date('H:i:s', strtotime($request->aft_s)) : null;
        $rate->afternoon_to   = !empty($request->aft_e) ? date('H:i:s', strtotime($request->aft_e)) : null;
        
        $rate->afternoon_rate = $request->aft_r ?? 0;
        
        $rate->evening_from = !empty($request->eve_s) ? date('H:i:s', strtotime($request->eve_s)) : null;
        $rate->evening_to   = !empty($request->eve_e) ? date('H:i:s', strtotime($request->eve_e)) : null;
        
        // Fixing the potential error by ensuring 'evening_rate' is a numeric value (not time)
        $rate->evening_rate = $request->eve_r ?? 0;
        
        
        $rate->updated_at = now();
        
        $rate->save();

        // Return success using function returnResponse
        return $returnResponse("1", $successMsg);
    }


    // Update the today rates data
    private function store_Today(Request $request, $yatch)
    {

        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        // ----- Validate the times -----

        $validateTimes = $this->ValidateTimes($request);
        if ($validateTimes !== true) {
            return $validateTimes;
        }

        // ------------------------------


        // Get the today date in the format of "Y-m-d"
        $todayDate = date('Y-m-d');

        // Delete all the previous set today rates except the today date data is not equal to $todayDate for the yatch.
        // As over the time the rates for the today shoud have to be delete for the database cleanup
        //$yatch->rates()->where('type', 't_day')->where('date', '!=', $todayDate)->delete();
        $yatchRate = TodayRates::where(['date'=>$todayDate,'yatch_id'=>$yatch->id])->get();
        // Get the today rates row for the date $todayDate
        //$yatchRate = $yatch->rates()->where('type', 't_day')->where('date', $todayDate)->first();

        // if the today rates not exist then create
        if ($yatchRate->count() > 0) {
            $rate = TodayRates::find($yatchRate->first()->id);
        }else{
            $rate = new TodayRates();
            $rate->created_at = now(); // Using Laravel's now() helper for timestamps
        }

            $rate->yatch_id = $yatch->id;
            $rate->date = $todayDate;
            
            // Handle time fields and ensure they are correctly formatted as 'H:i:s' (e.g., '14:00:00')
            $rate->morning_from = !empty($request->mon_s) ? date('H:i:s', strtotime($request->mon_s)) : null;
            $rate->morning_to   = !empty($request->mon_e) ? date('H:i:s', strtotime($request->mon_e)) : null;
            
            $rate->morning_rate = $request->mon_r ?? 0;
            
            $rate->afternoon_from = !empty($request->aft_s) ? date('H:i:s', strtotime($request->aft_s)) : null;
            $rate->afternoon_to   = !empty($request->aft_e) ? date('H:i:s', strtotime($request->aft_e)) : null;
            
            $rate->afternoon_rate = $request->aft_r ?? 0;
            
            $rate->evening_from = !empty($request->eve_s) ? date('H:i:s', strtotime($request->eve_s)) : null;
            $rate->evening_to   = !empty($request->eve_e) ? date('H:i:s', strtotime($request->eve_e)) : null;
            
            // Fixing the potential error by ensuring 'evening_rate' is a numeric value (not time)
            $rate->evening_rate = $request->eve_r ?? 0;
            
            
            $rate->updated_at = now();
            
            $rate->save();

        // Return success using function returnResponse
        return $returnResponse("1", "Today rates updated successfully");
    }

    // Update the override special day and normal day rates data
    private function store_OverrideSd_Nd(Request $request, $yatch)
    {

       
            

        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        // Validate the if the data is not provided or not valid 0/1 then return error
        if ($request->data === null || !in_array((int)$request->data, [0, 1])) {
            return $returnResponse("0", "Invalid data");
        }

        // Get the yatch rate by the type "ovr_sd_nd"
        $yatch  = Yatch::find($request->yacht_id);
            

        // if the today rates not exist then create
        if (!$yatch) {
            $yatch = new Yatch();
        }

        // Add the today rates data
        $yatch->is_today_overrided = $request->data;
        // Save the today rates data
        $yatch->save();

        // Return success using function returnResponse
        return $returnResponse("1", "Override special day and normal day rates updated successfully");
    }


    // Update the override normal day rates data
    private function store_OverrideNd(Request $request, $yatch)
    {
        
        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        // Validate the if the data is not provided or not valid 0/1 then return error
        if ($request->data === null || !in_array((int)$request->data, [0, 1])) {
            return $returnResponse("0", "Invalid data");
        }

        // Get the yatch rate by the type "ovr_sd_nd"
        $yatch  = Yatch::find($request->yacht_id);
            

        // if the today rates not exist then create
        if (!$yatch) {
            $yatch = new Yatch();
        }

        // Add the today rates data
        $yatch->is_special_day_overrided = $request->data;
        // Save the today rates data
        $yatch->save();

        // Return success using function returnResponse
        return $returnResponse("1", "Override normal day rates updated successfully");
    }



    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };


        // Validate the request
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:s_day,n_day,t_day,ovr_sd_nd,ovr_nd',
            'yacht_id' => 'required',
            'user_id' => 'required',
        ]);


        // Verify the validation and return error if it fails
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
            return $returnResponse($status, $message, $errors);
        }


        // Verify the validation and return error if it fails
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
            return $returnResponse($status, $message, $errors);
        }


        // Get the user id from the request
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


        // Get the yacht id from the request
        $yachtId = $request->input('yacht_id');

        // Get the yatch record by the id and user id with only id and user_id columns
        $yatch = Yatch::select('id', 'user_id')->where('id', $yachtId)->where('user_id', $userId)->first();
        // Check if the yacht did not exist by the user id and the yatchid then return error
        if (!$yatch) {
            $status = "0";
            $message = "Unauthorized access";
            return $returnResponse($status, $message);
        }


        // Mapping functions
        $typeFunctions = [
            's_day' => 'store_SpecialDay',
            'n_day' => 'store_NormalDay',
            't_day' => 'store_Today',
            'ovr_sd_nd' => 'store_OverrideSd_Nd',
            'ovr_nd' => 'store_OverrideNd'
        ];


        // Get the type from the request
        $type = $request->type;

        // Check if the type is not in the typeFunctions array then return error
        if (!array_key_exists($type, $typeFunctions)) {
            $status = "0";
            $message = "Invalid type";
            return $returnResponse($status, $message);
        }

        // Call the function based on the type
        return $this->{$typeFunctions[$type]}($request, $yatch);
    }


    // function to delete the rates
    public function delete(Request $request)
    {

        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        // Validate the request
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:s_day,n_day,t_day',
            'yacht_id' => 'required',
            'user_id' => 'required',
        ]);


        // Verify the validation and return error if it fails
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
            return $returnResponse($status, $message, $errors);
        }


        // Verify the validation and return error if it fails
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
            return $returnResponse($status, $message, $errors);
        }


        // Get the user id from the request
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


        // Get the yacht id from the request
        $yachtId = $request->input('yacht_id');

        // Get the yatch record by the id and user id with only id and user_id columns
        $yatch = Yatch::select('id', 'user_id')->where('id', $yachtId)->where('user_id', $userId)->first();

        // Check if the yacht did not exist by the user id and the yatchid then return error
        if (!$yatch) {
            $status = "0";
            $message = "Unauthorized access";
            return $returnResponse($status, $message);
        }


        // Only allowed types to delete today and special
        $allowedTypes = ['s_day', 't_day', 'n_day'];

        // Get the type from the request
        $type = $request->type;

        // Check if the type is not in the allowedTypes array then return error
        if (!in_array($type, $allowedTypes)) {
            $status = "0";
            $message = "Invalid type";
            return $returnResponse($status, $message);
        }


        // If the type is the special day and if the id is not provided then return error
        if ($type == 's_day' && !$request->id) {
            return $returnResponse(0, "Invalid id");
        }


        if ($type == "n_day") {

            // Delete the record by the type and the data
            $yatch->rates()->where('type', $type)->where('data', $request->id)->delete();
        } else if ($type == "t_day") {

            // Delete all 't_day' records
            TodayRates::where(['id'=>$request->id])->delete();
        } else {

            // Delete the record by the type and the id
            SpecialDayRates::where(['id'=>$request->id])->delete();
        }


        // Return success using function returnResponse
        return $returnResponse("1", "Rates deleted successfully");
    }


    // Static function to format time
    public static function Deprecated_hour24Format($hour)
    {
        return date('h:i A', strtotime($hour . ':00'));
    }


    public function apiUpdateRates(Request $request)
    {

        $user_id = Auth::id();

        $request->merge(['user_id' => $user_id]);

        return $this->store($request);
    }

    public function apiDeleteRates(Request $request)
    {

        $user_id = Auth::id();

        $request->merge(['user_id' => $user_id]);

        return $this->delete($request);
        
    }


    public function update_yath_normal_rates(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $monday_morining_from = $request->monday_morning_from;
            $monday_morining_to = $request->monday_morning_to;
            $monday_morining_rate = $request->monday_morning_rate;
            $monday_afternoon_from = $request->monday_afternoon_from;
            $monday_afternoon_to = $request->monday_afternoon_to;
            $monday_afternoon_rate = $request->monday_afternoon_rate;
            $monday_evening_from = $request->monday_evening_from;
            $monday_evening_to = $request->monday_evening_to;
            $monday_evening_rate = $request->monday_evening_rate;

            $sunday_morining_from = $request->sunday_morning_from;
            $sunday_morining_to = $request->sunday_morning_to;
            $sunday_morining_rate = $request->sunday_morning_rate;
            $sunday_afternoon_from = $request->sunday_afternoon_from;
            $sunday_afternoon_to = $request->sunday_afternoon_to;
            $sunday_afternoon_rate = $request->sunday_afternoon_rate;
            $sunday_evening_from = $request->sunday_evening_from;
            $sunday_evening_to = $request->sunday_evening_to;
            $sunday_evening_rate = $request->sunday_evening_rate;

            $tuesday_morining_from = $request->tuesday_morning_from;
            $tuesday_morining_to = $request->tuesday_morning_to;
            $tuesday_morining_rate = $request->tuesday_morning_rate;
            $tuesday_afternoon_from = $request->tuesday_afternoon_from;
            $tuesday_afternoon_to = $request->tuesday_afternoon_to;
            $tuesday_afternoon_rate = $request->tuesday_afternoon_rate;
            $tuesday_evening_from = $request->tuesday_evening_from;
            $tuesday_evening_to = $request->tuesday_evening_to;
            $tuesday_evening_rate = $request->tuesday_evening_rate;

            $wednesday_morining_from = $request->wednesday_morning_from;
            $wednesday_morining_to = $request->wednesday_morning_to;
            $wednesday_morining_rate = $request->wednesday_morning_rate;
            $wednesday_afternoon_from = $request->wednesday_afternoon_from;
            $wednesday_afternoon_to = $request->wednesday_afternoon_to;
            $wednesday_afternoon_rate = $request->wednesday_afternoon_rate;
            $wednesday_evening_from = $request->wednesday_evening_from;
            $wednesday_evening_to = $request->wednesday_evening_to;
            $wednesday_evening_rate = $request->wednesday_evening_rate;

            $thursday_morining_from = $request->thursday_morning_from;
            $thursday_morining_to = $request->thursday_morning_to;
            $thursday_morining_rate = $request->thursday_morning_rate;
            $thursday_afternoon_from = $request->thursday_afternoon_from;
            $thursday_afternoon_to = $request->thursday_afternoon_to;
            $thursday_afternoon_rate = $request->thursday_afternoon_rate;
            $thursday_evening_from = $request->thursday_evening_from;
            $thursday_evening_to = $request->thursday_evening_to;
            $thursday_evening_rate = $request->thursday_evening_rate;

            $friday_morining_from = $request->friday_morning_from;
            $friday_morining_to = $request->friday_morning_to;
            $friday_morining_rate = $request->friday_morning_rate;
            $friday_afternoon_from = $request->friday_afternoon_from;
            $friday_afternoon_to = $request->friday_afternoon_to;
            $friday_afternoon_rate = $request->friday_afternoon_rate;
            $friday_evening_from = $request->friday_evening_from;
            $friday_evening_to = $request->friday_evening_to;
            $friday_evening_rate = $request->friday_evening_rate;

            $saturday_morining_from = $request->saturday_morning_from;
            $saturday_morining_to = $request->saturday_morning_to;
            $saturday_morining_rate = $request->saturday_morning_rate;
            $saturday_afternoon_from = $request->saturday_afternoon_from;
            $saturday_afternoon_to = $request->saturday_afternoon_to;
            $saturday_afternoon_rate = $request->saturday_afternoon_rate;
            $saturday_evening_from = $request->saturday_evening_from;
            $saturday_evening_to = $request->saturday_evening_to;
            $saturday_evening_rate = $request->saturday_evening_rate;

            YatchNormalRates::where(['yatch_id'=>$yatch_id])->delete();

            $rate = new YatchNormalRates();
            $rate->yatch_id = $yatch_id;
            $rate->day = 'sun';
            $rate->morning_from = ($sunday_morining_from!='')?date('H:i:',strtotime($sunday_morining_from)):null;
            $rate->morning_to   = ($sunday_morining_to!='')?date('H:i:',strtotime($sunday_morining_to)):null;
            $rate->morning_rate = $sunday_morining_rate??0;
            $rate->afternoon_from = ($sunday_afternoon_from!='')?date('H:i:',strtotime($sunday_afternoon_from)):null;
            $rate->afternoon_to   = ($sunday_afternoon_to!='')?date('H:i:',strtotime($sunday_afternoon_to)):null;
            $rate->afternoon_rate = $sunday_afternoon_rate??0;
            $rate->evening_from = ($sunday_evening_from!='')?date('H:i:',strtotime($sunday_evening_from)):null;
            $rate->evening_to   = ($sunday_evening_to!='')?date('H:i:',strtotime($sunday_evening_to)):null;
            $rate->evening_rate = $sunday_evening_rate??0;
            $rate->created_at   = gmdate('Y-m-d H:i:s');
            $rate->updated_at   = gmdate('Y-m-d H:i:s');
            $rate->save();

            $rate = new YatchNormalRates();
            $rate->yatch_id = $yatch_id;
            $rate->day = 'mon';
            $rate->morning_from = ($monday_morining_from !='')?date('H:i:',strtotime($monday_morining_from)):null;
            $rate->morning_to   = ($monday_morining_to !='')?date('H:i:',strtotime($monday_morining_to)):null;
            $rate->morning_rate = $monday_morining_rate??0;
            $rate->afternoon_from = ($monday_afternoon_from!='')?date('H:i:',strtotime($monday_afternoon_from)):null;
            $rate->afternoon_to   = ($monday_afternoon_to!='')?date('H:i:',strtotime($monday_afternoon_to)):null;
            $rate->afternoon_rate = $monday_afternoon_rate??0;
            $rate->evening_from = ($monday_evening_from!='')?date('H:i:',strtotime($monday_evening_from)):null;
            $rate->evening_to   = ($monday_evening_to!='')?date('H:i:',strtotime($monday_evening_to)):null;
            $rate->evening_rate = $monday_evening_rate??0;
            $rate->created_at   = gmdate('Y-m-d H:i:s');
            $rate->updated_at   = gmdate('Y-m-d H:i:s');
            $rate->save();

            

            $rate = new YatchNormalRates();
            $rate->yatch_id = $yatch_id;
            $rate->day = 'tue';
            $rate->morning_from = ($tuesday_morining_from!='')?date('H:i:',strtotime($tuesday_morining_from)):null;
            $rate->morning_to   = ($tuesday_morining_to!='')?date('H:i:',strtotime($tuesday_morining_to)):null;
            $rate->morning_rate = $tuesday_morining_rate??0;
            $rate->afternoon_from = ($tuesday_afternoon_from!='')?date('H:i:',strtotime($tuesday_afternoon_from)):null;
            $rate->afternoon_to   = ($tuesday_afternoon_to!='')?date('H:i:',strtotime($tuesday_afternoon_to)):null;
            $rate->afternoon_rate = $tuesday_afternoon_rate??0;
            $rate->evening_from = ($tuesday_evening_from!='')?date('H:i:',strtotime($tuesday_evening_from)):null;
            $rate->evening_to   = ($tuesday_evening_to!='')?date('H:i:',strtotime($tuesday_evening_to)):null;
            $rate->evening_rate = $tuesday_evening_rate??0;
            $rate->created_at   = gmdate('Y-m-d H:i:s');
            $rate->updated_at   = gmdate('Y-m-d H:i:s');
            $rate->save();

            $rate = new YatchNormalRates();
            $rate->yatch_id = $yatch_id;
            $rate->day = 'wed';
            $rate->morning_from = ($wednesday_morining_from!='')?date('H:i:',strtotime($wednesday_morining_from)):null;
            $rate->morning_to   = ($wednesday_morining_to!='')?date('H:i:',strtotime($wednesday_morining_to)):null;
            $rate->morning_rate = $wednesday_morining_rate??0;
            $rate->afternoon_from = ($wednesday_afternoon_from!='')?date('H:i:',strtotime($wednesday_afternoon_from)):null;
            $rate->afternoon_to   = ($wednesday_afternoon_to!='')?date('H:i:',strtotime($wednesday_afternoon_to)):null;
            $rate->afternoon_rate = $wednesday_afternoon_rate??0;
            $rate->evening_from = ($wednesday_evening_from!='')?date('H:i:',strtotime($wednesday_evening_from)):null;
            $rate->evening_to   = ($wednesday_evening_to!='')?date('H:i:',strtotime($wednesday_evening_to)):null;
            $rate->evening_rate = $wednesday_evening_rate??0;
            $rate->created_at   = gmdate('Y-m-d H:i:s');
            $rate->updated_at   = gmdate('Y-m-d H:i:s');
            $rate->save();

            $rate = new YatchNormalRates();
            $rate->yatch_id = $yatch_id;
            $rate->day = 'thu';
            $rate->morning_from = ($thursday_morining_from !='')?date('H:i:',strtotime($thursday_morining_from)):null;
            $rate->morning_to   = ($thursday_morining_to !='')?date('H:i:',strtotime($thursday_morining_to)):null;
            $rate->morning_rate = $thursday_morining_rate??0;
            $rate->afternoon_from = ($thursday_afternoon_from !='')?date('H:i:',strtotime($thursday_afternoon_from)):null;
            $rate->afternoon_to   = ($thursday_afternoon_to !='')?date('H:i:',strtotime($thursday_afternoon_to)):null;
            $rate->afternoon_rate = $thursday_afternoon_rate??0;
            $rate->evening_from = ($thursday_evening_from !='')?date('H:i:',strtotime($thursday_evening_from)):null;
            $rate->evening_to   = ($thursday_evening_to !='')?date('H:i:',strtotime($thursday_evening_to)):null;
            $rate->evening_rate = $thursday_evening_rate??0;
            $rate->created_at   = gmdate('Y-m-d H:i:s');
            $rate->updated_at   = gmdate('Y-m-d H:i:s');
            $rate->save();

            $rate = new YatchNormalRates();
            $rate->yatch_id = $yatch_id;
            $rate->day = 'fri';
            $rate->morning_from = ($friday_morining_from!='')?date('H:i:',strtotime($friday_morining_from)):null;
            $rate->morning_to   = ($friday_morining_to!='')?date('H:i:',strtotime($friday_morining_to)):null;
            $rate->morning_rate = $friday_morining_rate??0;
            $rate->afternoon_from = ($friday_afternoon_from!='')?date('H:i:',strtotime($friday_afternoon_from)):null;
            $rate->afternoon_to   = ($friday_afternoon_to!='')?date('H:i:',strtotime($friday_afternoon_to)):null;
            $rate->afternoon_rate = $friday_afternoon_rate??0;
            $rate->evening_from = ($friday_evening_from!='')?date('H:i:',strtotime($friday_evening_from)):null;
            $rate->evening_to   = ($friday_evening_to!='')?date('H:i:',strtotime($friday_evening_to)):null;
            $rate->evening_rate = $friday_evening_rate??0;
            $rate->created_at   = gmdate('Y-m-d H:i:s');
            $rate->updated_at   = gmdate('Y-m-d H:i:s');
            $rate->save();

            $rate = new YatchNormalRates();
            $rate->yatch_id = $yatch_id;
            $rate->day = 'sat';
            $rate->morning_from = ($saturday_morining_from!='')?date('H:i:',strtotime($saturday_morining_from)):null;
            $rate->morning_to   = ($saturday_morining_to!='')?date('H:i:',strtotime($saturday_morining_to)):null;
            $rate->morning_rate = $saturday_morining_rate??0;
            $rate->afternoon_from = ($saturday_afternoon_from!='')?date('H:i:',strtotime($saturday_afternoon_from)):null;
            $rate->afternoon_to   = ($saturday_afternoon_to!='')?date('H:i:',strtotime($saturday_afternoon_to)):null;
            $rate->afternoon_rate = $saturday_afternoon_rate??0;
            $rate->evening_from = ($saturday_evening_from!='')?date('H:i:',strtotime($saturday_evening_from)):null;
            $rate->evening_to   = ($saturday_evening_to!='')?date('H:i:',strtotime($saturday_evening_to)):null;
            $rate->evening_rate = $saturday_evening_rate??0;
            $rate->created_at   = gmdate('Y-m-d H:i:s');
            $rate->updated_at   = gmdate('Y-m-d H:i:s');
            $rate->save();

            $status = "1";
            $message = "Normal rates updated successfully";

        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    

    public function add_update_yath_special_rates(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required',
            'date'=>'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $morining_from = $request->morning_from;
            $morining_to = $request->morning_to;
            $morining_rate = $request->morning_rate;
            $afternoon_from = $request->afternoon_from;
            $afternoon_to = $request->afternoon_to;
            $afternoon_rate = $request->afternoon_rate;
            $evening_from = $request->evening_from;
            $evening_to = $request->evening_to;
            $evening_rate = $request->evening_rate;
            $date = date('Y-m-d',strtotime($request->date));

            
            $check_exist = SpecialDayRates::whereDate('date','=',$date)->where(['yatch_id'=>$yatch_id])->where('id','!=',$request->id)->get();
            if($check_exist->count() > 0){
                $status = "1";
                $message = "Rates already added to this date. please edit if u have any update";
            }else{
                if($request->id > 0){
                    $rate = SpecialDayRates::find($request->id );
                    $rate->updated_at   = gmdate('Y-m-d H:i:s');
                }else{
                    $rate = new SpecialDayRates();
                    $rate->yatch_id = $yatch_id;
                    $rate->created_at   = gmdate('Y-m-d H:i:s');
                }
                $rate->date = $date;

                $rate->morning_from = ($morining_from !='')?date('H:i:',strtotime($morining_from)):null;
                $rate->morning_to   = ($morining_to !='')?date('H:i:',strtotime($morining_to)):null;
                $rate->morning_rate = $morining_rate??0;
                $rate->afternoon_from = ($afternoon_from!='')?date('H:i:',strtotime($afternoon_from)):null;
                $rate->afternoon_to   = ($afternoon_to!='')?date('H:i:',strtotime($afternoon_to)):null;
                $rate->afternoon_rate = $afternoon_rate??0;
                $rate->evening_from = ($evening_from!='')?date('H:i:',strtotime($evening_from)):null;
                $rate->evening_to   = ($evening_to!='')?date('H:i:',strtotime($evening_to)):null;
                $rate->evening_rate = $evening_rate??0;
                $rate->save();
                $status = "1";
                if($request->id){
                    $message = "Rate updated successfully";
                }else{
                    $message = "Special Rate added successfully";
                }

            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function add_update_yath_today_rates(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required',
            'date'=>'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $morining_from = $request->morning_from;
            $morining_to = $request->morning_to;
            $morining_rate = $request->morning_rate;
            $afternoon_from = $request->afternoon_from;
            $afternoon_to = $request->afternoon_to;
            $afternoon_rate = $request->afternoon_rate;
            $evening_from = $request->evening_from;
            $evening_to = $request->evening_to;
            $evening_rate = $request->evening_rate;
            $date = ($request->date !='')?date('Y-m-d',strtotime($request->date)):date('Y-m-d');

            
            $check_exist = TodayRates::whereDate('date','=',$date)->where(['yatch_id'=>$yatch_id])->where('id','!=',$request->id)->get();
            if($check_exist->count() > 0){
                $status = "1";
                $message = "Rates already added to this date. please edit if u have any update";
            }else{
                if($request->id > 0){
                    $rate = TodayRates::find($request->id );
                    $rate->updated_at   = gmdate('Y-m-d H:i:s');
                }else{
                    $rate = new TodayRates();
                    $rate->yatch_id = $yatch_id;
                    $rate->created_at   = gmdate('Y-m-d H:i:s');
                }
                $rate->date = $date;

                $rate->morning_from = ($morining_from !='')?date('H:i:',strtotime($morining_from)):null;
                $rate->morning_to   = ($morining_to !='')?date('H:i:',strtotime($morining_to)):null;
                $rate->morning_rate = $morining_rate??0;
                $rate->afternoon_from = ($afternoon_from!='')?date('H:i:',strtotime($afternoon_from)):null;
                $rate->afternoon_to   = ($afternoon_to!='')?date('H:i:',strtotime($afternoon_to)):null;
                $rate->afternoon_rate = $afternoon_rate??0;
                $rate->evening_from = ($evening_from!='')?date('H:i:',strtotime($evening_from)):null;
                $rate->evening_to   = ($evening_to!='')?date('H:i:',strtotime($evening_to)):null;
                $rate->evening_rate = $evening_rate??0;
                $rate->save();
                $status = "1";
                if($request->id){
                    $message = "Rate updated successfully";
                }else{
                    $message = "Todays Rate added successfully";
                }

            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function toggle_today_override(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $yatch  = Yatch::find($yatch_id);
            $yatch->is_today_overrided = !$yatch->is_today_overrided;
            $yatch->save();
            $status = "1";
            if( $yatch->is_today_overrided == 1){
                $message = "enabled";
            }else{
                $message = "disabled";
            }

            
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function toggle_special_override(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $yatch  = Yatch::find($yatch_id);
            $yatch->is_special_day_overrided = !$yatch->is_special_day_overrided;
            $yatch->save();
            $status = "1";
            if( $yatch->is_special_day_overrided == 1){
                $message = "enabled";
            }else{
                $message = "disabled";
            }

            
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function get_all_rates(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $yatch  = Yatch::find($yatch_id);
            if($yatch){
                $today_list = TodayRates::Where(['yatch_id'=>$yatch_id])->whereDate('date','=',date('Y-m-d'))->get();
                if($today_list->count() > 0){
                    $o_data['today_list'] = convert_all_elements_to_string($today_list->first()->toArray());
                }else{
                    $o_data['today_list'] = (object)[];
                }
                $o_data['today_override'] = (string)$yatch->is_today_overrided;

                $special_list = SpecialDayRates::whereDate('date','>=',date('Y-m-d'))->where(['yatch_id'=>$yatch_id])->get();
                if($special_list->count() > 0){
                    $o_data['special_list'] = convert_all_elements_to_string($special_list->toArray());
                }else{
                    $o_data['special_list'] = [];
                }
                $o_data['is_special_day_overrided'] = (string)$yatch->is_special_day_overrided;

                $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id])->get();
                if($normal_rates->count() > 0){
                    $o_data['noraml_rates'] = convert_all_elements_to_string($normal_rates->toArray());
                }else{
                    $o_data['noraml_rates'] = [];
                }
                $status = "1";
                
            }else{
                $message = "invalid yathc id passed";
            }

            
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function remove_today_rates(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            
            $check_exist = TodayRates::where(['yatch_id'=>$yatch_id])->where('id','=',$request->id)->delete();
            $status = "1";
            $message = "Todays rate cleared successfully";

            
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function remove_special_rates(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            
            $check_exist = SpecialDayRates::where(['yatch_id'=>$yatch_id])->where('id','=',$request->id)->delete();
            $status = "1";
            $message = "Special Day rate cleared successfully";

            
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
}
