<?php

namespace App\Http\Controllers\vendor;

use App\Http\Controllers\Controller;
use App\Models\Vendor\YachtRatesSchedule;
use App\Models\Vendor\Yatch;
use Illuminate\Http\Request;
use DB;
use Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Models\YachTimeSchedules;


class YacthRateScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($type, $user_id, $id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yacht Schedule";


        // Get the yatch record by the id and user id with only id and user_id columns
        $yatch = Yatch::where('id', $id)->where('user_id', $user_id)->first();
        // Check if the yacht did not exist then return error
        if (!$yatch) {

            // Return unauthorized access view
            return view('admin.unauthorized_access');
        }

        // Get the yacht rates schedule record by the $yatch as yatch model have the public function ratesSchedule() {  return $this->hasOne(YachtRatesSchedule::class); }
        $yachtRatesSchedule = $yatch->ratesSchedule;
        $timeSlots=$yatch->yachTime->groupBy('day');
        // Check if the yacht rates schedule record does not exist then set empty array
        $yachtRatesSchedule = $yachtRatesSchedule ? $yachtRatesSchedule->toArray() : [];


        // Pass the yachts data to the view
        return view('vendor.yatchs.yatch_schedules', compact('page_heading', 'type', 'id', 'user_id', 'yachtRatesSchedule','yatch','timeSlots'));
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
            'yacht_id' => 'required',
            'user_id' => 'required',
            'rates_data' => 'required|array'
        ]);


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


        // Get the yacht id and rates data from the request
        $yachtId = $request->input('yacht_id');
        $ratesData = $request->input('rates_data');
        $day='';
        $col_status = '';
        foreach ($ratesData as $column => $status) {
            $column = explode('_', $column);
            $day=$column[0];
            $slot=$column[1].":00:00";
            $col_status = $status;
            
        }
        
        // Get the yatch record by the id and user id with only id and user_id columns
        $yatch = Yatch::select('id', 'user_id')->where('id', $yachtId)->where('user_id', $userId)->first();
        $yatch=YachTimeSchedules::where('yatch_id',$yachtId)->where('day',strtolower($day))->where('slot',date('H:i:s',strtotime($slot)))->delete();
        //$schedule = $yatch->yatch_id ?? new YachTimeSchedules();
        // if($yatch){
        //     $yatch->delete();
        //     return response()->json(['message' => 'Yacht rates schedule updated successfully']);
        // }
        // save slot according to api
        if($col_status == 1){
            $schedule = new YachTimeSchedules();
            $schedule->yatch_id = $yachtId;
            $schedule->day = strtolower($day);
            $schedule->slot = date('H:i',strtotime($slot));
            $schedule->created_at = gmdate('Y-m-d H:i:s');
            $schedule->updated_at = gmdate('Y-m-d H:i:s');
            $schedule->save();
        }

        // Return success message
        return response()->json(['message' => 'Yacht rates schedule updated successfully']);
    }

    public function storeDays(Request $request)
    {


        
        // Return response function
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        // Validate the request
        $validator = Validator::make($request->all(), [
            'yacht_id' => 'required',
            'user_id' => 'required',
            'rates_data' => 'required|array'
        ]);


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

        $yatch_data = Yatch::find($request->yacht_id);
        $days = [
        'sun'=>'is_sunday_available',
        'mon'=>'is_monday_available',
        'tue'=>'is_tuesday_available',
        'wed'=>'is_wednesday_available',
        'thu'=>'is_thursday_available',
        'fri'=>'is_friday_available',
        'sat'=>'is_saturday_available'
        ];
        $req_days=$request->rates_data;
        if(!empty($req_days)){
            foreach($req_days as $day_key=>$day){

                $c_day_key=$days[$day_key];
                $day_value=$day;

            }
        }
        $yatch_data->$c_day_key=$day_value??0;
        $yatch_data->save();

        // Return success message
        return response()->json(['message' => 'Yacht rates schedule updated successfully']);
    }


    public function apiUpdateYachtSchedules(Request $request)
    {

        $user_id = Auth::id();

        $request->merge(['user_id' => $user_id]);

        return $this->store($request);
        
    }

    public function update_yath_slots(REQUEST $request){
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
            $slots = $request->slot??[];
            $yatch_data = Yatch::find($yatch_id);
            $yatch_data->is_sunday_available=$request->is_sunday_available??0;
            $yatch_data->is_monday_available=$request->is_monday_available??0;
            $yatch_data->is_tuesday_available=$request->is_tuesday_available??0;
            $yatch_data->is_wednesday_available=$request->is_wednesday_available??0;
            $yatch_data->is_thursday_available=$request->is_thursday_available??0;
            $yatch_data->is_friday_available=$request->is_friday_available??0;
            $yatch_data->is_saturday_available=$request->is_saturday_available??0;
            $yatch_data->save();
            YachTimeSchedules::where(['yatch_id'=>$yatch_id])->delete();
            $days = ['sun','mon','tue','wed','thu','fri','sat'];
            foreach($days as $day){
                if(isset($slots[$day])){
                    foreach($slots[$day] as $slot){
                        $item = new YachTimeSchedules();
                        $item->yatch_id = $yatch_id;
                        $item->day = strtolower($day);
                        $item->slot = date('H:i',strtotime($slot));
                        $item->created_at = gmdate('Y-m-d H:i:s');
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();
                    }
                }
            }
            $status = "1";
            $message = "slots updated successfully";
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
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

    public function get_yath_slots(REQUEST $request){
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

            $yatch_data = Yatch::find($yatch_id);
            
            $days = ['sun','mon','tue','wed','thu','fri','sat'];
            $slots = YachTimeSchedules::where(['yatch_id'=>$yatch_id])->get();
            $slot_list = [];
            if($slots->count() > 0){
                foreach($slots as $key){
                    $slot_list[$key->day][]=$key->slot;
                }
            }
            $result = [];
            foreach($days  as $item){
                $is_day_available = $this->check_day_exist($yatch_data,$item);
                $day_result = [
                    'is_day_available'=>$is_day_available,
                    'slots' => []
                ];
                for($i=0;$i<=23;$i++){
                    $is_available=0;
                    $selected_slot = date('H:i',strtotime($i.":00"));
                    if(isset($slot_list[$item])){
                        if( in_array($selected_slot.":00",$slot_list[$item]) ){
                            $is_available=1;
                        }
                    }
                    $res = [
                        'slot' =>  $selected_slot,
                        'is_available'=> $is_available
                    ];

                    $day_result['slots'][] = $res;
                }
                $result[$item]=$day_result;
            }
            $o_data = convert_all_elements_to_string($result);
            $status = "1";
            $message = "slots updated successfully";
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
}
