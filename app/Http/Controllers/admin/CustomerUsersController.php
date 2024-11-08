<?php

namespace App\Http\Controllers\admin;

use Exception;
use App\Models\User;
use App\Models\TempUser;
use App\Models\CountryModel;
use Illuminate\Http\Request;
use App\Exports\ExcelExporter;
use App\Models\CustomerUserDetail;
use App\Models\WalletPaymentReport;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use App\Services\WhatsAppService;

class CustomerUsersController extends Controller
{
    protected $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    public function index(Request $request)
    {
        $reporting = $request->reporting ?? null;


        // If it's not a reporting page then check the permission
        if (!$reporting && !get_user_permission('customers', 'r')) {
            return redirect()->route('admin.restricted_page');
        } else if ($reporting && !get_user_permission('reporting_customers', 'r')) {
            return redirect()->route('admin.restricted_page');
        }



        // Get the query parameters
        $name = $request->name ?? null;
        $gender = $request->gender ?? null;
        $status = $request->status ?? null;
        $verified = $request->verified ?? null;
        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $export = $request->export ?? null;

        // Append "Reporting" if the $reporting is not null
        $page_heading = "Customers" . ($reporting ? " Reporting" : "");


        $users_db = DB::table('users')
            ->leftJoin('customer_user_details', 'users.id', '=', 'customer_user_details.user_id')
            ->where('users.user_type_id', '=', 2)
            ->orderBy('users.id', 'desc');


        // If the name is not null then search the name lower case the db name and query name
        if ($name) {
            $users_db->whereRaw('LOWER(users.name) like ?', ['%' . strtolower($name) . '%']);
        }

        // if gender is not null then search by the gender from the customer_user_details
        if ($gender !== null) {
            $users_db->where('customer_user_details.gender', $gender);
        }



        // If the status is not null then search the status
        if ($status !== null) {
            $users_db->where('users.active', $status);
        }


        // If the verified is not null then search the verified
        if ($verified !== null) {
            $users_db->where('users.verified', $verified);
        }

        // If the from_date is not null then search the from_date
        if ($from_date != '') {
            $list = $users_db->where('users.created_at', '>=', gmdate('Y-m-d H:i:s', strtotime($from_date . ' 00:00:00')));
        }

        // If the to_date is not null then search the to_date
        if ($to_date != '') {
            $list = $users_db->where('users.created_at', '<=', gmdate('Y-m-d H:i:s', strtotime($to_date . ' 23:59:59')));
        }



        if ($export) {
            return $this->excelReporting($users_db);
        }


        $users = $users_db->paginate(10);


        return view('admin.customers.list', compact('page_heading', 'users'));
    }


    public function create()
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }

        $page_heading = "Add Customer";

        $id = "";
        $is_social = "";
        $name = "";
        $first_name = "";
        $last_name = "";
        $gender = "male";
        $email = "";
        $dial_code = "";
        $phone = "";
        $location_name = "";
        $lattitude = "";
        $longitude = "";
        $date_of_birth = "";
        $active = "1";
        $countries = CountryModel::orderBy('name', 'asc')->get();

        return view('admin.customers.create', compact('page_heading', 'id', 'is_social', 'name', 'first_name', 'last_name', 'gender', 'email', 'dial_code', 'phone', 'location_name', 'lattitude', 'longitude', 'date_of_birth', 'active', 'countries'));
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        // Follow the create function codes pattern
        $page_heading = "Edit Customer";
        // @todo do security thing, if trying to access other type user then trigger error

        $user = User::findOrFail($id);
        $customer_user_details = CustomerUserDetail::where('user_id', $id)->first();

        $is_social = $customer_user_details->is_social;
        $name = $user->name;
        $first_name = $user->first_name;
        $last_name = $user->last_name;
        $gender = $customer_user_details->gender;
        $email = $user->email;
        $dial_code = $user->dial_code;
        $phone = $user->phone;
        $location_name = $customer_user_details->location_name;
        $lattitude = $customer_user_details->lattitude;
        $longitude = $customer_user_details->longitude;
        $date_of_birth = $customer_user_details->date_of_birth;
        $active = $user->active;
        $countries = CountryModel::orderBy('name', 'asc')->get();

        return view('admin.customers.create', compact('page_heading', 'id', 'is_social', 'name', 'first_name', 'last_name', 'gender', 'email', 'dial_code', 'phone', 'location_name', 'lattitude', 'longitude', 'date_of_birth', 'active', 'countries'));
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function change_Status(Request $request)
    {
        $status = "0";
        $message = "";
        if (User::where('id', $request->id)->update(['active' => $request->status])) {
            $status = "1";
            $msg = "Successfully activated";
            if (!$request->status) {
                $msg = "Successfully deactivated";
            }
            $message = $msg;
        } else {
            $message = "Something went wrong";
        }
        echo json_encode(['status' => $status, 'message' => $message]);
    }



    public static function registerTempUser(Request $request, $user_type_id = 2, $postData = null)
    {


        // We Already call the DB::beginTransaction() on the parent function

        try {

            $oldUserDb = null;

            // If id is not provided then check if the email already exists
            $oldUserDb = TempUser::where('email', $request->email)->first();
            // if have old user then return delete it
            if ($oldUserDb) {
                $oldUserDb->delete();
            }


            // check if the phone and dial code is already exists in the database
            $oldUserDb = User::where('phone', $request->phone)->where('dial_code', $request->dial_code)->first();
            if ($oldUserDb) {
                $oldUserDb->delete();
            }

            // Create the temp user
            $tempUser = new TempUser();
            $tempUser->name = $request->first_name . " " . $request->last_name;
            $tempUser->email = strtolower($request->email);
            $tempUser->dial_code = $request->dial_code;
            $tempUser->phone = $request->phone;
            $tempUser->user_type_id = $user_type_id;
            $tempUser->access_token = bin2hex(random_bytes(16));
            $tempUser->user_data = json_encode( $postData ?? $request->all()); // if post data provided then use it else use the request all
             // if post data provided then use it else use the request all

            // Generate and update otp
             $otp = CustomerUsersController::generateOtpUser($tempUser);
            //$otp = "1234";
            $tempUser->user_phone_otp = $otp;
             self::sendMessage('+'. $request->dial_code . $request->phone, "OTP for verifying your whatsapp number at Beljwar is ".$otp);

            $tempUser->save();

            Db::commit();

            $data = [
                "access_token" => $tempUser->access_token,
            ];


            return response()->success("User registered successfully, please verify the OTP to continue.", $data);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->error("Some Error accured", $e->getMessage());
        }
    }

    public static function sendMessage($phone_number, $message)
    {
        $phoneNumber = $phone_number;
        $message = $message;
        $controller = new CustomerUsersController(new WhatsAppService());
        $response = $controller->whatsAppService->sendMessage($phoneNumber, $message);
        
        return response()->json($response);
    }

    // Function to register the user
    private function registerUser(Request $request, $tempUser = false, $tempUserDb = null, $sendMail = false)
    {

        try {


            // Validate the request with the following fields as required, first_name, last_name, email, phone, location_name, lattitude, longitude
            $validator = Validator::make($request->all(), [
                'first_name' => 'required',
                'last_name' => 'required',
                'phone' => 'required',
                'location_name' => !$request->id ? 'required' : 'nullable',
                'location' => !$request->id ? 'required' : 'nullable',
                // 'date_of_birth' => 'required',
                // 'gender' => 'required',
            ]);


            if ($validator->fails()) {
                // return with  $returnResponse

                return response()->error("Validation failed", $validator->errors());
            }


            // if id is not provided then validate the password field
            if (!$request->id) {
                $validator = Validator::make($request->all(), [
                    'email' => 'required|email',
                    'is_social' => 'required',
                ]);

                if ($validator->fails()) {

                    // return with  $returnResponse
                    return response()->error("Validation failed", $validator->errors());
                }


                // If is_social is 0 then need to validate the password
                if ($request->is_social == 0) {
                    $validator = Validator::make($request->all(), [
                        'password' => 'required',
                    ]);

                    if ($validator->fails()) {
                        // return with  $returnResponse
                        return response()->error("Validation failed", $validator->errors());
                    }
                }
            }


            // If password is provided then validate the password with confirm password
            if (!$request->id && $request->password) {

                // Validate the password with the confirm password
                if ((string)$request->password != (string)$request->confirm_password) {
                    return response()->error("Password and confirm password not matched");
                }
            }




            // Extract the long and lat from the location
            $lat = "";
            $long = "";
            if ($request->location) {
                $location = explode(",", $request->location);
                $lat = $location[0];
                $long = $location[1];
            }


            // lowercase the request email
            $request->email = strtolower($request->email);


            DB::beginTransaction();

            // Find or crete the user based on the id
            if ($request->id) {
                $user = User::find($request->id);
                if (!$user) {

                    return response()->error("User not found");
                }
            } else {
                $user = new User();
                $user->phone_verified = 1;

                $user->first_name = $request->first_name??'';
                $user->last_name = $request->last_name??'';
                // If needs otp then set the verified as 0 else 1
                $user->verified = 1;
                $user->phone_verified = 1;
                $user->user_phone_otp = null;
                $user->active = 1;
                $user->user_type_id = 2;
                // lowercasing the email
                $user->email = $request->email;
                $user->is_social = $request->is_social??0;
            }


            // If the is_social is 1 then generate uid password and set the password
            if (!$request->id && $request->is_social == 1 && !property_exists($user, 'password')) {
                $randomString = bin2hex(random_bytes(8));
                $user->password = bcrypt($randomString);
            }


            // If id is not provided then check if the email already exists
            if (!$request->id) {
                $check_exist = User::where('email', $request->email)->get()->toArray();

                if (!empty($check_exist)) {
                    $type = $check_exist[0]['user_type_id'];
                    $msg1 =' as a provider';
                    if($type == 2){
                        $msg1 =' as a user';
                    }
                    return response()->error("Email already exists".$msg1);
                }
            }

            // check if the email already exists in the database
            if ($request->email != $user->email) {
                $check_exist = User::where('email', $request->email)->get()->toArray();

                if (!empty($check_exist)) {

                    return response()->error("Email already exists");
                }
            }


            // check if the phone and dial code is already exists in the database
            // If request and user phone is not same then check if the phone exists
            if ($request->phone != $user->phone && $request->dial_code != $user->dial_code) {
                $check_exist = User::where('phone', $request->phone)->where('dial_code', $request->dial_code)->get()->toArray();
                if (!empty($check_exist)) {
                    return response()->error("Phone already exists");
                }
            }


            // Clear all previous fcm_token
            User::ClearSpecificFcmToken($request->fcm_token);


            // if device_type
            if ($request->device_type) {
                $user->device_type = $request->device_type;
            }

            // if fcm_token
            if ($request->fcm_token) {
                $user->user_device_token = $request->fcm_token;
            }

            // if fcm_token
            if ($request->device_cart_id) {
                $user->device_cart_id = $request->device_cart_id;
            }


            // Concate the first name and last name to name
            $user->name = $request->first_name . " " . $request->last_name;
            $user->first_name = $request->first_name;
            $user->last_name = $request->last_name;
            $user->phone = $request->phone;
            $user->dial_code = $request->dial_code;


            // if password is provided then set the password
            if (!$request->id && $request->password) {
                $user->password = bcrypt($request->password);
            }



            // If temp user then register the temp user
            if ($tempUser) {
                return $this->registerTempUser($request);
            }


            // We are here it means no temp user so continue the regular coding


            // Save the user
            $user->save();
            
            if($sendMail){
                $mailbody =  view("emails.registration",compact('user'));
                send_email($user->email,'Registration Confirmation',$mailbody);
            }
            
            exec("php " . base_path() . "/artisan app:send-user-registration-email " . $user->id . " > /dev/null 2>&1 & ");
            //$this->sendEmail($user);
            // Once the user is created successfully, create or update the vendor_user_details
            $customer_user_details = CustomerUserDetail::where('user_id', $user->id)->first();

            if (!$customer_user_details) {
                $customer_user_details = new CustomerUserDetail();
                $customer_user_details->is_social = 0;
            }


            // Update the customer user details
            $customer_user_details->user_id = $user->id;
            $customer_user_details->lattitude = $lat ? $lat : ($customer_user_details->lattitude ? $customer_user_details->lattitude : null);
            $customer_user_details->longitude = $long ? $long : ($customer_user_details->longitude ? $customer_user_details->longitude : null);
            $customer_user_details->location_name = $request->location_name ? $request->location_name : ($customer_user_details->location_name ? $customer_user_details->location_name : null);
            $customer_user_details->date_of_birth = $request->date_of_birth ? $request->date_of_birth : ($customer_user_details->date_of_birth ? $customer_user_details->date_of_birth : null);
            $customer_user_details->gender = $request->gender ? $request->gender : ($customer_user_details->gender ? $customer_user_details->gender : null);

            // Upload trading license if provided
            $profile_picture = null;
            if ($request->file("profile_picture")) {
                $response = image_upload($request, 'customer_user', 'profile_picture');
                if ($response['status']) {
                    $profile_picture = $response['link'];
                }
            } else if ($request->profile_picture) {
                $profile_picture = $request->profile_picture;
            }


            // if id is not provided then set the is_social from the request
            if (!$request->id) {
                $customer_user_details->is_social = $request->is_social;
            }

            if($profile_picture) {
                $customer_user_details->profile_picture = $profile_picture;

            }


            // Save the Customer user details
            $customer_user_details->save();


            // if temp user then delete the temp user
            if ($tempUserDb) {
                $tempUserDb->delete();
            }


            // Message based on the id provided it's update else vendor added successfully
            $message = "Customer added successfully";
            if ($request->id) {
                $message = "Customer updated successfully";
            }

            // Get the user by the id $user->id
            $user = User::find($user->id);

             // Create a new token for the user if it's not update request
            $token = $request->id ? "" : $user->createToken('api')->plainTextToken;

            // get the user data and vendor user details in array
            $data = $user->toArray();
            $data['more_info'] = $customer_user_details->toArray();
            $data['access_token'] = $token;

            exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");


            $data = convert_all_elements_to_string($data);


            DB::commit();

            return response()->success($message, $data);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->error("Some Error accured", ['message' => $e->getMessage(), 'trace' => env('APP_ENV') == 'production' ? null : $e->getTraceAsString()]);
        }
    }


    // create the store function
    public function store(Request $request)
    {

        // If not admin
        if (!isAdmin()) {
            return response()->unauthorized();
        }


        return $this->registerUser($request);
    }

    private static function generateOtpUser($DbUser)
    {
        $otp = rand(1111, 9999);
        
        $DbUser->user_phone_otp = $otp;

        return $otp;
    }

    public function apiRegisterUser(Request $request)
    {
        return $this->registerUser($request, true);
    }



    public function apiVerifyOtp(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'otp' => 'required',
                'access_token' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->error("Validation failed", $validator->errors());
            }



            // Get temp user by the access_token
            $tempUser = TempUser::where('access_token', $request->access_token)->first();

            if (!$tempUser) {
                return response()->error("Invalid access token");
            }


            if ($tempUser->user_phone_otp != $request->otp) {

                return response()->error("OTP not matched");
            }


            // Get the user data
            $userData = json_decode($tempUser->user_data);


            // Loadd all data from $userDate to $request
            $request->merge((array)$userData);



            // if the user type is 3 then call the vendorUserController registerUser function
            if ($tempUser->user_type_id == 3) {

                // Ready the VendorUserController
                $vendorUserController = app(VendorUsersController::class);

                return $vendorUserController->registerUser($request, false, $tempUser, true);
            }

            // call VendorUserController registerUser function
            return $this->registerUser($request, false, $tempUser, true);
        } catch (QueryException $e) {
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            return response()->error("Some Error accured", $e->getMessage());
        }
    }



    public function apiResendPhoneCode(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'access_token' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->error("Validation failed", $validator->errors());
            }


            // Get temp user by the access_token
            $tempUser = TempUser::where('access_token', $request->access_token)->first();

            if (!$tempUser) {
                return response()->error("Invalid access token");
            }


            // Generate and update otp
            CustomerUsersController::generateOtpUser($tempUser);

            $tempUser->save();

            return response()->success("OTP sent successfully");
        } catch (QueryException $e) {
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            return response()->error("Some Error accured", $e->getMessage());
        }
    }


    public function apiForgetPassword(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'login_type' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->error("Validation failed", $validator->errors());
            }

            $user = User::where('email', $request->email)->first();
            if($user){
                $login_type = $request->login_type;
                if ((string)$user->user_type_id == "2") {
                    if($login_type == "user"){
                    } else{
                        return response()->error('This account is already registred as user.');
                    }
                } elseif ((string)$user->user_type_id == "3") {
                    if($login_type == "vendor"){
                    } else{
                        return response()->error('This account is already registred as provider.');
                    }
                }
    
                if (!$user) {
                    return response()->error("Email account does not exist.");
                }
                
                if($user->is_social == 1){
                    return response()->error("This facility not available for social account");
                }
    
    
                // Generate the forget password otp
                CustomerUsersController::generateOtpUser($user);
    
                // Generate forget password token
                $user->password_reset_code = bin2hex(random_bytes(16));
    
                $user->save();
                
                $userData = User::find($user->id);
                
                $mailbody =  view("emails.forgot_password", compact('userData'));
    
                if (send_email($request->email, 'Reset Your Password', $mailbody)) {
                    
                } 
    
                return response()->success("Password reset otp sent", ['password_reset_code' => $user->password_reset_code]);
            }else{
                return response()->error("Email account does not exist.");
            }
        } catch (QueryException $e) {
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            return response()->error("Some Error accured", $e->getMessage());
        }
    }


    public function apiResetPasswordVerifyOtp(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'password_reset_code' => 'required|string',
                'otp' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->error("Validation failed", $validator->errors());
            }

            $user = User::select("user_phone_otp")->where('password_reset_code', $request->password_reset_code)->where('user_phone_otp', $request->otp)->first();


            if (!$user) {
                return response()->error("Otp not valid");
            }


            return response()->success("Otp is valid");
        } catch (QueryException $e) {
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            return response()->error("Some Error accured", $e->getMessage());
        }
    }


    public function apiResendForgetPasswordOtp(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'password_reset_code' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->error("Validation failed", $validator->errors());
            }

            $user = User::where('password_reset_code', $request->password_reset_code)->first();


            if (!$user) {
                return response()->error("User not found by the password reset code");
            }


            // Generate the forget password otp
            CustomerUsersController::generateOtpUser($user);


            $user->save();
            
            $userData = User::find($user->id);
            
            $mailbody =  view("emails.forgot_password", compact('userData'));

            if (send_email($userData->email, 'Reset Your Password', $mailbody)) {
                
            } 

            return response()->success("Password reset otp sent");
        } catch (QueryException $e) {
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            return response()->error("Some Error accured", $e->getMessage());
        }
    }



    public function apiResetPassword(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'password_reset_code' => 'required|string',
                'otp' => 'required',
                'password' => 'required|min:8',
            ]);

            if ($validator->fails()) {
                return response()->error("Validation failed", $validator->errors());
            }

            $user = User::where('password_reset_code', $request->password_reset_code)->where('user_phone_otp', $request->otp)->first();


            if (!$user) {
                return response()->error("Otp not valid");
            }

            // Set the new password
            $user->password = bcrypt($request->password);

            // Reset the otp and forget password token
            $user->user_phone_otp = null;
            $user->password_reset_code = null;

            $user->save();

            return response()->success("Password reset successfully");
        } catch (QueryException $e) {
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            return response()->error("Some Error accured", $e->getMessage());
        }
    }

    private function excelReporting($users_db)
    {

        $list = $users_db->get();
        $rows = array();
        $i = 1;
        foreach ($list as $key => $val) {

            $rows[$key]['i'] = $i;
            $rows[$key]['name'] = $val->name;
            $rows[$key]['gender'] = $val->gender;
            $rows[$key]['email'] = $val->email;
            $rows[$key]['phone'] = '+' . ($val->dial_code != '') ? $val->dial_code . ' ' . $val->phone : '-';
            $rows[$key]['location'] = $val->location_name;
            // Date of birth
            $rows[$key]['dob'] = web_date_in_timezone($val->date_of_birth, 'd-M-Y');
            $rows[$key]['verified'] = (int)$val->verified ? 'Yes' : 'No';
            $rows[$key]['active'] = (int)$val->active ? 'Yes' : 'No';
            $rows[$key]['created_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');

            $i++;
        }

        $headings = [
            "#",
            "Name",
            "Gender",
            "Email",
            "Mobile",
            "Location",
            "Date of Birth",
            "Verified",
            "Active",
            "Created Date",
        ];


        // Generate filename
        $file_name = 'customers_' . date('d_m_Y_h_i_s') . '.xlsx';


        return ExcelExporter::exportToExcel($headings, $rows, $file_name);
    }

    public function apiUpdateProfile(Request $request)
    {

        // If not vendor
        if (!isCustomer()) {
            return response()->unauthorized();
        }

        // We are here it means the user is vendor so set the Request id to the user id
        $request->id = Auth::user()->id;

        // The registerUser function will handle the validation and the update profile
        return $this->registerUser($request);

    }

    public function delete_user(Request $request)
    {
        $user = Auth::guard()->user();
        if ($user) {
            if (Auth::guard() instanceof \Illuminate\Auth\SessionGuard) {
                Auth::logout();
            }
            $user->delete();
            return response()->json([
                'status' => (string) 1,
                'message' => 'User deleted successfully.',
                'data' => (object) [],
                'errors' => (object) []
            ], 200);
        }
        return $this->sendError('No authenticated user found.');
    }

    public function getUser($request){
        $request->headers->set('Authorization', 'Bearer ' . $request->access_token);

           // Authenticate the user using Sanctum
           $user = Auth::guard('sanctum')->user();

           if ($user) {

              return $user->id;
           }else{
               return 0;
           }
    }
    
    public function wallet_payment_init(Request $request)
    {
        $status = "0";
        $o_data = [];
        $errors = [];
        $message = "Unable to initialize the payment";

        $user_id = $this->getUser($request);
        if($user_id == 0){
            $message = "session expired please login to continue";
            return response()->json([
                'status' => (string)$status,
                'message' => $message,
                'data' => (object)$o_data,
                'errors' => (object)$errors
            ],401);
        }

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'amount' => 'required|integer|min:1',
            'payment_type' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $amount = $request->amount;
            $user = User::find($user_id);
            
            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
                $checkout_session = \Stripe\PaymentIntent::create([
                    'amount' => $amount * 100,
                    'currency' => 'AED',
                    'description' => 'Wallet Recharge (via App)',
                    'shipping' => [
                        'name' => $user->name ?? $user->first_name . ' ' . $user->last_name,
                        'address' => [
                            'line1' => 'dubai mall',
                            'city' => 'dubai',
                            'state' => 'dubai',
                            'country' => 'uae',
                        ],
                    ],
                ]);

            $ref = $checkout_session->id;
            $invoice_id = $user_id . uniqid() . time();
            $paymentreport = [
                'transaction_id' => $invoice_id,
                'payment_status' => 'P',
                'user_id' => $user->id,
                'ref_id' => $ref,
                'amount' => $amount,
                'method_type' => $request->payment_type,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ];

            WalletPaymentReport::insert($paymentreport);
            $o_data['payment_ref'] = $checkout_session->client_secret;
            $o_data['invoice_id'] = $invoice_id;
            $status = 1;
            $message = "";
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function wallet_recharge(Request $request)
    {
        $status = "0";
        $o_data = [];
        $errors = [];
        $message = "Failed to recharge the wallet";

        $user_id = $this->getUser($request);
        if($user_id == 0){
            $message = "session expired please login to continue";
            return response()->json([
                'status' => (string)$status,
                'message' => $message,
                'data' => (object)$o_data,
                'errors' => (object)$errors
            ],401);
        }
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $payment_det = WalletPaymentReport::where(['transaction_id' => $request->invoice_id, 'user_id' => $user_id, 'payment_status' => 'P'])->first();
            if ($payment_det) {
                $payamount = $payment_det->amount;
                $user = User::find($user_id);
                if ($user !== null) {
                    $user->wallet_amount = $user->wallet_amount + $payamount;
                    if ($user->save()) {
                        $data = [
                            'user_id' => $user_id,
                            'wallet_amount' => $payamount,
                            'pay_type' => 'RECHARGED',
                            'pay_method' => $payment_det->method_type,
                            'description' => 'Wallet Top up ',
                        ];

                        if (wallet_history($data)) {
                            WalletPaymentReport::where(['transaction_id' => $request->invoice_id, 'user_id' => $user_id])->update(['payment_status' => 'A']);
                            $status = "1";
                            $message = "Wallet recharged successfully";
                        }
                    }
                }
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function wallet_details(Request $request)
    {
        $status = "1";
        $o_data = [];
        $errors = [];
        $message = "";

        $user_id = $this->getUser($request);
        if($user_id == 0){
            $message = "session expired please login to continue";
            return response()->json([
                'status' => (string)$status,
                'message' => $message,
                'data' => (object)$o_data,
                'errors' => (object)$errors
            ],401);
        }
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            
            $last_history_det = \App\Models\WalletHistory::where(['user_id'=>$user_id])->orderBy('id','desc')->get()->first();
            $user = User::find($user_id);
            
            
            
            $wallet_history = \App\Models\WalletHistory::where(['user_id'=>$user_id])->orderBy('id','desc')->get();
            foreach($wallet_history as $key=>$val){
              $wallet_history[$key]->transaction_id = 'GM-TR-'.$val->id.strtotime($val->created_at);
              $wallet_history[$key]->wallet_amount = round($val->wallet_amount,2);
              $pay_method = '';
              if($val->pay_method==PAYMENT_TYPE_CARD){
                $pay_method = 'Credit Card';
              }
              if($val->pay_method==PAYMENT_TYPE_APPLE_PAY){
                $pay_method = 'Apple Pay';
              }
              $wallet_history[$key]->pay_method = $pay_method;
            }
            $o_data['currenct_code'] = config('global.default_currency_code');
            $o_data['current_balance'] = (string) $user->wallet_amount;
            $o_data['transaction']['list'] = $wallet_history;
            if($last_history_det){
                $o_data['last_transaction']=$last_history_det->toArray();
            }else{
                $o_data['last_transaction']= (object)[];
            }
        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' =>(object) $o_data]);
    }

}
