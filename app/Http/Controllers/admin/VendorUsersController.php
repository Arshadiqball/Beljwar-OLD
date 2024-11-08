<?php

namespace App\Http\Controllers\admin;

use Exception;
use App\Models\User;
use App\Models\HearAboutUs;
use App\Models\CountryModel;
use Illuminate\Http\Request;
use App\Exports\ExcelExporter;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Models\Vendor\VendorUserDetail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

class VendorUsersController extends Controller
{
    public function index(Request $request)
    {
        $reporting = $request->reporting ?? null;


        // If it's not a reporting page then check the permission
        if (!$reporting && !get_user_permission('vendors', 'r')) {
            return redirect()->route('admin.restricted_page');
        } else if ($reporting && !get_user_permission('reporting_vendors', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        // Get the query parameters
        $name = $request->name ?? null;
        $email = $request->email ?? null;
        $status = $request->status ?? null;
        $verified = $request->verified ?? null;
        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $export = $request->export ?? null;
        $category_id = $request->category_id ?? null;
        $account_type = $request->account_type ?? null;
        $have_yacht = $request->have_yacht ?? null;
        $have_packages = $request->have_packages ?? null;
        $have_addons = $request->have_addons ?? null;
        $have_products = $request->have_products ?? null;
        $have_yacht_booking = $request->have_yacht_booking ?? null;
        $have_package_booking = $request->have_package_booking ?? null;

        $gender = $request->gender ?? null;

        // Append "Reporting" if the $reporting is not null
        $page_heading = "Vendor" . ($reporting ? " Reporting" : "");

        $users_db = User::with(['vendor_details.hearAboutUs', 'vendor_details.nationality'])
            ->where('user_type_id', 3);


        // Get the counts for vendorYatches, vendorPackages, vendorAddons, and vendorProductCategories
        $users_db->withCount(['vendorYatches', 'vendorPackages', 'vendorAddons', 'vendorProducts', 'vendorProductCategories', 'vendorPackageIncludes']);

        // with count vendorPackages.packageOrders
        $users_db->withCount(['vendorPackages as package_orders_count' => function ($query) {
            $query->whereHas('packageOrders');
        }]);



        // with count vendorYatches.yatchOrders
        $users_db->withCount(['vendorYatches as yatch_orders_count' => function ($query) {
            $query->whereHas('orders');
        }]);


        // Apply conditions on the vendor_details relationship
        if ($category_id) {
            $users_db->whereHas('vendor_details', function ($query) use ($category_id) {
                $query->where('category_id', $category_id);
            });
        }

        if ($account_type) {
            $users_db->whereHas('vendor_details', function ($query) use ($account_type) {
                $query->where('account_type', $account_type);
            });
        }

        if ($gender) {
            $users_db->whereHas('vendor_details', function ($query) use ($gender) {
                $query->where('gender', $gender);
            });
        }

        // If have_yacht is provided then apply the condition
        if ($have_yacht) {
            $users_db->whereHas('vendorYatches');
        } else if ($have_yacht === '0') {
            $users_db->whereDoesntHave('vendorYatches');
        }

        // If have_packages is provided then apply the condition
        if ($have_packages) {
            $users_db->whereHas('vendorPackages');
        } else if ($have_packages === '0') {
            $users_db->whereDoesntHave('vendorPackages');
        }

        // If have_addons is provided then apply the condition
        if ($have_addons) {
            $users_db->whereHas('vendorAddons');
        } else if ($have_addons === '0') {
            $users_db->whereDoesntHave('vendorAddons');
        }

        // If have_products is provided then apply the condition
        if ($have_products) {
            $users_db->whereHas('vendorProducts');
        } else if ($have_products === '0') {
            $users_db->whereDoesntHave('vendorProducts');
        }

        // If have_yacht_booking is provided then apply the condition
        if ($have_yacht_booking) {
            $users_db->whereHas('vendorYatches.orders');
        } else if ($have_yacht_booking === '0') {
            $users_db->whereDoesntHave('vendorYatches.orders');
        }

        // If have_package_booking is provided then apply the condition
        if ($have_package_booking) {
            $users_db->whereHas('vendorPackages.packageOrders');
        } else if ($have_package_booking === '0') {
            $users_db->whereDoesntHave('vendorPackages.packageOrders');
        }



        // Apply other conditions
        if ($name) {
            $users_db->whereRaw('LOWER(users.name) LIKE ?', ['%' . strtolower($name) . '%']);
        }

        if ($email) {
            $users_db->whereRaw('LOWER(users.email) LIKE ?', ['%' . strtolower($email) . '%']);
        }

        if ($status !== null) {
            $users_db->where('users.active', $status);
        }

        if ($verified !== null) {
            $users_db->where('users.verified', $verified);
        }

        if ($from_date != '') {
            $users_db->whereDate('users.created_at', '>=', $from_date);
        }

        if ($to_date != '') {
            $users_db->whereDate('users.created_at', '<=', $to_date);
        }

        // Add order by clause
        $users_db->orderBy('users.id', 'desc');



        if ($export) {
            return $this->excelReporting($users_db);
        }

        $vendors = $users_db->paginate(10);

        return view('admin.vendors.list', compact('page_heading', 'vendors'));
    }


    public function create()
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }

        $page_heading = "Add Provider";

        $id = "";
        $logo = "";
        $trade_license = "";
        $is_represent = "";
        $name = "";
        $family_name = "";
        $gender = "male";
        $account_type = "company";
        $company_name = "";
        $username = "";
        $email = "";
        $dial_code = "";
        $phone = "";
        $location_name = "";
        $lattitude = "";
        $longitude = "";
        $countries = CountryModel::orderBy('name', 'asc')->get();
        $hear_about_us_master = HearAboutUs::orderBy('name', 'asc')->get();
        $hear_about_us = "";
        $date_of_birth = "";
        $active = "1";
        $rep_name = "";
        $rep_email = "";
        $rep_dial_code = "";
        $rep_phone = "";
        $nationality = "";

        return view('admin.vendors.create', compact('page_heading', 'id', 'name', 'family_name', 'gender', 'account_type', 'company_name', 'email', 'dial_code', 'phone', 'location_name', 'lattitude', 'longitude', 'countries', 'date_of_birth', 'active', 'hear_about_us', 'hear_about_us_master', 'username', 'logo', 'trade_license', 'is_represent', 'rep_email', 'rep_dial_code', 'rep_phone', 'rep_name', 'nationality'));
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
        $page_heading = "Edit Provider";
        // @todo do security thing, if trying to access other type user then trigger error
        $vendor = User::findOrFail($id);
        $vendor_user_details = VendorUserDetail::where('user_id', $id)->first();
        $id = $vendor->id;
        $name = $vendor->name;
        $gender = $vendor_user_details->gender;
        $logo = $vendor_user_details->logo;
        $trade_license = $vendor_user_details->trade_license;
        $account_type = $vendor_user_details->account_type;
        $is_represent = $vendor_user_details->is_represent;

        $rep_name = $vendor_user_details->rep_name;
        $rep_email = $vendor_user_details->rep_email;
        $rep_dial_code = $vendor_user_details->rep_dial_code;
        $rep_phone = $vendor_user_details->rep_phone;
        $username = $vendor_user_details->username;
        $family_name = $vendor_user_details->family_name;
        $hear_about_us = $vendor_user_details->hear_about_us_id;
        $hear_about_us_master = HearAboutUs::orderBy('name', 'asc')->get();
        $nationality = $vendor_user_details->nationality;
        $company_name = $vendor_user_details->company_name;
        $email = $vendor->email;
        $dial_code = $vendor->dial_code;
        $phone = $vendor->phone;
        $location_name = $vendor_user_details->location_name;
        $lattitude = $vendor_user_details->lattitude;
        $longitude = $vendor_user_details->longitude;
        $countries = CountryModel::orderBy('name', 'asc')->get();
        $date_of_birth = $vendor_user_details->date_of_birth;
        $active = $vendor->active;


        return view('admin.vendors.create', compact('page_heading', 'id', 'name', 'family_name', 'gender', 'account_type', 'company_name', 'email', 'dial_code', 'phone', 'location_name', 'lattitude', 'longitude', 'countries', 'date_of_birth', 'active', 'hear_about_us', 'hear_about_us_master', 'username', 'logo', 'trade_license', 'is_represent', 'rep_email', 'rep_dial_code', 'rep_phone', 'rep_name', 'nationality'));
    }


    // Function to change the active status of the vendor
    public function change_status(Request $request)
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


    // create the store function
    public function store(Request $request)
    {

        // If not admin
        if (!isAdmin()) {
            return response()->unauthorized();
        }


        return $this->registerUser($request);
    }

    // Function to delete the logo or trade_license column value by the request img_type and the user_id
    public function deleteMedia(Request $request)
    {

        // validator for the img_type and the user_id
        $validator = Validator::make($request->all(), [
            'img_type' => 'required|in:logo,trade_license',
            'user_id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->error("Validation Error", $validator->errors());
        }


        $img_type = $request->img_type;
        $user_id = $request->user_id;


        if ($img_type == 'logo') {
            $status = VendorUserDetail::where('user_id', $user_id)->update(['logo' => null]);
        } elseif ($img_type == 'trade_license') {
            $status = VendorUserDetail::where('user_id', $user_id)->update(['trade_license' => null]);
        }


        // if failed to update then return error
        if (!$status) {
            return response()->error("Failed to delete the media");
        }


        return response()->success("Media deleted successfully!");
    }


    public function registerUser(Request $request, $tempUser = false, $tempUserDb = null, $sendMail = false)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = []) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'data' => (object)$data]);
        };


        try {

            // Validate the request with the following fields as required, first_name, last_name, email, phone, location_name, lattitude, longitude
            $validator = Validator::make($request->all(), [
                'name' => !$request->id ? 'required' : "",
                'phone' => !$request->id ? 'required' : "",
                'dial_code' => !$request->id ? 'required' : "",
                'account_type' => !$request->id ? 'required' : "",
            ]);

            if ($validator->fails()) {
                // return with  $returnResponse
                return $returnResponse(0, "Validation failed", $validator->errors());
            }


            // if id is not provided then validate the password field
            if (!$request->id) {
                $validator = Validator::make($request->all(), [
                    'password' => 'required',
                    'email' => 'required|email',
                ]);

                if ($validator->fails()) {
                    // return with  $returnResponse
                    return $returnResponse(0, "Validation failed", $validator->errors());
                }
            }

            // If it's company, then validate the company fields
            if ($request->account_type == "company") {
                $validator = Validator::make($request->all(), [
                    'company_name' => 'required',
                    'location_name' => 'required',
                    'location' => 'required',
                ]);

                if ($validator->fails()) {
                    // return with  $returnResponse
                    return $returnResponse(0, "Validation failed", $validator->errors());
                }
            }


            // if account_type is not company, then validate the date_of_birth field, gender field
            if ($request->account_type != "company") {
                $validator = Validator::make($request->all(), [
                    // 'gender' => 'required',
                    'family_name' => 'required',
                    'nationality' => 'required',
                ]);

                if ($validator->fails()) {
                    // return with  $returnResponse
                    return $returnResponse(0, "Validation failed", $validator->errors());
                }
            }

            // if is_represent is provided then validate the rep_name, rep_email, rep_dial_code, rep_phone
            if ($request->is_represent) {
                $validator = Validator::make($request->all(), [
                    'rep_name' => 'required',
                    'rep_email' => 'required|email',
                    'rep_dial_code' => 'required',
                    'rep_phone' => 'required',
                ]);

                if ($validator->fails()) {
                    // return with  $returnResponse
                    return $returnResponse(0, "Validation failed", $validator->errors());
                }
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


            $message = "Vendor added successfully";



            // If it's individual then set the dummy location and location name
            if ($request->account_type == "individual") {
                $request->location = "0,0";
                $request->location_name = "no location";
            }


            // Extract the long and lat from the location
            $lat = "";
            $long = "";
            if ($request->location) {
                $location = explode(",", $request->location);
                $lat = $location[0];
                $long = $location[1];
            }



            DB::beginTransaction();


            // create the user
            if ($request->id) {
                $user = User::find($request->id);
                if (!$user) {
                    return $returnResponse(0, "User not found");
                }

                $message = "Vendor updated successfully";
            } else {
                $user = new User();
                $user->phone_verified = 1;
                $user->verified = 1;
                $user->active = 1;
                $user->user_phone_otp = null;
                $user->user_type_id = 3;
                $user->email = $request->email;
            }



            // check if the email already exists in the database
            if ($request->email != $user->email) {
                $check_exist = User::where('email', $request->email)->get()->toArray();
                if (!empty($check_exist)) {
                    return $returnResponse("0", "Email already exists");
                }
            }


            // check if the phone and dial code is already exists in the database
            // If request and user phone is not same then check if the phone exists
            if ($request->phone != $user->phone && $request->dial_code != $user->dial_code) {
                $check_exist = User::where('phone', $request->phone)->where('dial_code', $request->dial_code)->get()->toArray();
                if (!empty($check_exist)) {
                    return $returnResponse("0", "Phone already exists");
                }
            }

            // If account type is invividual and id is not provided then validate for the username field
            if ($request->account_type == "individual" && !$request->id) {
                $validator = Validator::make($request->all(), [
                    'username' => 'required',
                ]);

                if ($validator->fails()) {
                    // return with  $returnResponse
                    return $returnResponse(0, "Validation failed", $validator->errors());
                }

                // Verify if the username already exist
                $check_exist = VendorUserDetail::where('username', $request->username)->get()->toArray();
                if (!empty($check_exist)) {
                    return $returnResponse(0, "Username already exists");
                }
            }


            $user->name = $request->name;
            $user->first_name = $request->first_name ?? '';
            $user->last_name = $request->last_name ?? '';
            $user->phone = $request->phone;
            $user->dial_code = $request->dial_code;


            $emirates_id = null;
            $logo = null;
            $trade_license = null;
            $profile_picture = null;


            // If we have the file the upload the emirates_id
            if ($request->file("emirates_id")) {
                $response = image_upload($request, 'vendor_user', 'emirates_id');
                if ($response['status']) {
                    $emirates_id = $response['link'];
                }
            } else if ($request->emirates_id) {

                // else if the link is given then set, as during temp user registeration we upload the file and save as link
                $emirates_id = $request->emirates_id;
            }

            // Upload logo if provided
            if ($request->file("logo")) {
                $response = image_upload($request, 'vendor_user', 'logo');
                if ($response['status']) {
                    $logo = $response['link'];
                }
            } else if ($request->logo) {
                $logo = $request->logo;
            }

            // Upload trading license if provided
            if ($request->file("trade_license")) {
                $response = image_upload($request, 'vendor_user', 'trade_license');
                if ($response['status']) {
                    $trade_license = $response['link'];
                }
            } else if ($request->trade_license) {
                $trade_license = $request->trade_license;
            }

            // Upload trading license if provided
            if ($request->file("profile_picture")) {
                $response = image_upload($request, 'vendor_user', 'profile_picture');
                if ($response['status']) {
                    $profile_picture = $response['link'];
                }
            } else if ($request->profile_picture) {
                $profile_picture = $request->profile_picture;
            }


            $postData = $request->all();

            if ($logo) {
                $postData['logo'] = $logo;
            } else {
                try {
                    unset($postData['logo']);
                } catch (\Throwable $th) {
                }
            }

            if ($trade_license) {
                $postData['trade_license'] = $trade_license;
            } else {
                try {
                    unset($postData['trade_license']);
                } catch (\Throwable $th) {
                }
            }

            if ($emirates_id) {
                $postData['emirates_id'] = $emirates_id;
            } else {
                try {
                    unset($postData['emirates_id']);
                } catch (\Throwable $th) {
                }
            }

            if ($profile_picture) {
                $postData['profile_picture'] = $profile_picture;
            } else {
                try {
                    unset($postData['profile_picture']);
                } catch (\Throwable $th) {
                }
            }


            // if password is provided then set the password
            if ($request->password) {
                $user->password = bcrypt($request->password);
            }



            // If temp user then register the temp user
            if ($tempUser) {
                return CustomerUsersController::registerTempUser($request, 3, $postData);
            }


            // Clear all previous fcm_token
            User::ClearSpecificFcmToken($request->fcm_token);


            // if device_type
            if ($request->device_type) {
                $user->device_type = $request->device_type;
            }

            // if fcm_token
            if ($request->fcm_token) {
                $user->fcm_token = $request->fcm_token;
            }

            // if fcm_token
            if ($request->device_cart_id) {
                $user->device_cart_id = $request->device_cart_id;
            }


            // We are here it means no temp user so continue with the normal user registration

            $user->save();
            
            if($sendMail){
                $mailbody =  view("emails.provider-email",compact('user'));
                send_email($user->email,'Registration Confirmation',$mailbody);
            }

            exec("php " . base_path() . "/artisan app:send-provider-registration-email " . $user->id . " > /dev/null 2>&1 & ");
            // Once the user is created successfully, create or update the vendor_user_details
            $vendor_user_details = VendorUserDetail::where('user_id', $user->id)->first();
            if (!$vendor_user_details) {
                $vendor_user_details = new VendorUserDetail();
            }

            if($request->id && isset($vendor_user_details->id) && ($request->id == $vendor_user_details->user_id)) {
                if($request->account_type != $vendor_user_details->account_type) {
                    return $returnResponse(0, "Account type changing not allowed, you are trying to change an account type of " . $vendor_user_details->account_type . " to " .$request->account_type);
                }
            }



            $vendor_user_details->user_id = $user->id;
            $vendor_user_details->account_type = $request->account_type;
            $vendor_user_details->location_name = $request->location_name;
            $vendor_user_details->lattitude =  $lat;
            $vendor_user_details->longitude = $long;



            // if company name is provided then add
            if ($request->company_name) {
                $vendor_user_details->company_name = $request->company_name;
            }

            // Add the date_of_birth, gender
            if ($request->date_of_birth) {
                $vendor_user_details->date_of_birth = $request->date_of_birth;
            }

            // if gender provided in request then add
            if ($request->gender) {
                $vendor_user_details->gender = $request->gender;
            }


            // If hear_about_us provided in request then add
            if ($request->hear_about_us) {

                // Retrieve the HearAboutUs model instance using the ID
                $hearAboutUsRow = HearAboutUs::find($request->hear_about_us);

                // if not found then return error
                if (!$hearAboutUsRow) {
                    return $returnResponse(0, "Hear about us not found by given id");
                }

                $vendor_user_details->hearAboutUs()->associate($hearAboutUsRow);
            }


            // If nationality provided in request then add
            if ($request->nationality) {
                $vendor_user_details->nationality = $request->nationality;
            }


            // If emirate provided
            if ($emirates_id) {
                $user->emirates_id = $emirates_id;
            }

            // If logo provided
            if ($logo) {
                $vendor_user_details->logo = $logo;
            }

            // If trading license if provided
            if ($trade_license) {
                $vendor_user_details->trade_license = $trade_license;
            }

            // If profile picture provided
            if ($profile_picture) {
                $vendor_user_details->profile_picture = $profile_picture;
            }


            // if family_name is provided then add
            if ($request->family_name) {
                $vendor_user_details->family_name = $request->family_name;
            }


            // if username is provided then add
            if ($request->username) {
                $vendor_user_details->username = $request->username;
            }

            // if is_represent is provided then add
            if ($request->is_represent) {
                $vendor_user_details->is_represent = $request->is_represent;
            }

            // if rep_name is provided then add
            if ($request->rep_name) {
                $vendor_user_details->rep_name = $request->rep_name;
            }

            // if rep_email is provided then add
            if ($request->rep_email) {
                $vendor_user_details->rep_email = $request->rep_email;
            }

            // if rep_dial_code is provided then add
            if ($request->rep_dial_code) {
                $vendor_user_details->rep_dial_code = $request->rep_dial_code;
            }

            // if rep_phone is provided then add
            if ($request->rep_phone) {
                $vendor_user_details->rep_phone = $request->rep_phone;
            }

            // Save the vendor_user_details
            $vendor_user_details->save();


            // if temp user then delete the temp user
            if ($tempUserDb) {
                $tempUserDb->delete();
            }


            // Get the user by the id $user->id
            $user = User::find($user->id);

            // Create a new token for the user if it's not update request
            $token = $request->id ? "" : $user->createToken('api')->plainTextToken;

            // get the user data and vendor user details in array
            $data = $user->toArray();
            $data['more_info'] = $vendor_user_details->toArray();
            $data['access_token'] = $token;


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

    public function apiRegisterUser(Request $request)
    {
        return $this->registerUser($request, true);
    }


    public function apiUpdateProfile(Request $request)
    {

        // If not vendor
        if (!isVendor()) {
            return response()->unauthorized();
        }

        // We are here it means the user is vendor so set the Request id to the user id
        $request->id = Auth::user()->id;

        // The registerUser function will handle the validation and the update profile
        return $this->registerUser($request);

    }


    private function excelReporting($users_db)
    {

        $list = $users_db->get();
        $rows = array();
        $i = 1;
        foreach ($list as $key => $val) {

            $rows[$key]['i'] = $i;
            $rows[$key]['name'] = $val->name;
            $rows[$key]['family_name'] = $val->vendor_details->family_name;
            $rows[$key]['company_name'] = $val->vendor_details->company_name;
            $rows[$key]['hear_about_us'] = $val->vendor_details->hearAboutUs ? $val->vendor_details->hearAboutUs->name : "";
            $rows[$key]['email'] = $val->email;
            $rows[$key]['username'] = $val->vendor_details->username;
            $rows[$key]['phone'] = '+' . ($val->dial_code != '') ? $val->dial_code . ' ' . $val->phone : '-';
            // Date of birth
            $rows[$key]['dob'] = web_date_in_timezone($val->date_of_birth, 'd-M-Y');
            // gender in capitalize
            $rows[$key]['gender'] = ucfirst($val->vendor_details->gender);
            $rows[$key]['type'] = ucfirst($val->vendor_details->account_type);
            $rows[$key]['have_representative'] = $val->vendor_details->is_represent ? 'Yes' : 'No';
            $rows[$key]['rep_name'] = $val->vendor_details->rep_name;
            $rows[$key]['rep_email'] = $val->vendor_details->rep_email;
            $rows[$key]['rep_phone'] = '+' . ($val->vendor_details->rep_dial_code != '') ? $val->vendor_details->rep_dial_code . ' ' . $val->vendor_details->rep_phone : '-';
            $rows[$key]['location'] = $val->vendor_details->location_name;

            $rows[$key]['yachtes_count'] = $val->vendor_yatches_count ?? 0;
            $rows[$key]['packages_count'] = $val->vendor_packages_count ?? 0;
            $rows[$key]['products_count'] = $val->vendor_products_count ?? 0;
            $rows[$key]['addons_count'] = $val->vendor_addons_count ?? 0;

            $rows[$key]['yacht_booking'] = $val->yatch_orders_count ?? 0;
            $rows[$key]['package_bookings'] = $val->package_orders_count ?? 0;

            $rows[$key]['verified'] = (int)$val->verified ? 'Yes' : 'No';
            $rows[$key]['active'] = (int)$val->active ? 'Yes' : 'No';
            $rows[$key]['created_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');

            $i++;
        }

        $headings = [
            "#",
            "Name",
            "Family Name",
            "Company Name",
            "Where did you hear about us?",
            "Email",
            "Username",
            "Phone",
            "Date of Birth",
            "Gender",
            "Account Type",
            "Have Representative",
            "Representative Name",
            "Representative Email",
            "Representative Phone",
            "Location",
            "Yachtes Count",
            "Packages Count",
            "Products Count",
            "Addons Count",
            "Yacht Bookings Count",
            "Package Bookings Count",
            "Verified",
            "Active",
            "Created Date",
        ];


        // Generate filename
        $file_name = 'vendors_' . date('d_m_Y_h_i_s') . '.xlsx';


        return ExcelExporter::exportToExcel($headings, $rows, $file_name);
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
                'message' => 'Vendor deleted successfully.',
                'data' => (object) [],
                'errors' => (object) []
            ], 200);
        }
        return $this->sendError('No authenticated user found.');
    }
}
