<?php

namespace App\Http\Controllers;

use App\Models\CustomerUserDetail;
use App\Models\User;
use App\Models\Vendor\VendorUserDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $login_type = $request->login_type;
        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            $user->tokens()->delete();
            $token = $user->createToken('api')->plainTextToken;

            $userDbOb = User::find($user->id);

            $more_info = null;

            if ((string)$user->user_type_id == "2") {
                if($login_type == "user"){
                    $more_info = CustomerUserDetail::where('user_id', $user->id)->first()->toArray();
                } else{
                    return response()->error('Invalid credintials');
                }
            } elseif ((string)$user->user_type_id == "3") {
                if($login_type == "vendor"){
                    $more_info = VendorUserDetail::where('user_id', $user->id)->first()->toArray();
                } else{
                    return response()->error('Invalid credintials');
                }
            }


            


            // if device_type
            if ($request->device_type) {
                $userDbOb->device_type = $request->device_type;
            }


            // Clear all previous fcm_token
            User::ClearSpecificFcmToken($request->fcm_token);
            User::where('user_device_token', $request->fcm_token)->update(['user_device_token' => null]);

            // if fcm_token
            if ($request->fcm_token) {
                $userDbOb->user_device_token = $request->fcm_token;
            }

            // if fcm_token
            if ($request->device_cart_id) {
                $userDbOb->device_cart_id = $request->device_cart_id;
            }

            $userDbOb->save();
            $user = User::find($userDbOb->id);
            $data = $user->toArray();
            $data['more_info'] = $more_info;
            $data['access_token'] = $token;
            exec("php " . base_path() . "/artisan update:firebase_node " . $userDbOb->id . " > /dev/null 2>&1 & ");

            $data = convert_all_elements_to_string($data);

            return response()->success('Login successful', $data);
        }else{
            return response()->error('Invalid credintials');
        }


        return response()->unauthorized();
    }

    public function apiLogout(Request $request)
    {
        $rules = [
            'access_token' => 'required',
        ];
        $messages = [
            'access_token.required' => "invalid accesstoken",
        ];
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            $message = "Please pass accesstoken";
            $errors = $validator->messages();

            return response()->error($message, $errors);
        }

        $tokenParts = explode('|', $request->access_token);
        $tokenId = $tokenParts[0];

        $tokenModel = PersonalAccessToken::find($tokenId);

        if (!$tokenModel) {
            return response()->success('Logout successful');
            //return response()->error('Invalid access token');
        }

        if ($tokenModel) {
            $tokenModel->delete();
            return response()->success('Logout successful');
        }
    }

    public function email_check(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'email' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $check = User::where('email','=',strtolower($request->email))->get()->first();
            if($check){
                if($check->is_social == 1){
                    $user = User::find($check->id);
                    $token = $user->createToken('api')->plainTextToken;

                    $userDbOb = User::find($user->id);

                    $more_info = null;

                    if ((string)$user->user_type_id == "2") {
                        $more_info = CustomerUserDetail::where('user_id', $user->id)->first()->toArray();
                    } elseif ((string)$user->user_type_id == "3") {
                        $more_info = VendorUserDetail::where('user_id', $user->id)->first()->toArray();
                    }


                    


                    // if device_type
                    if ($request->device_type) {
                        $userDbOb->device_type = $request->device_type;
                    }


                    // Clear all previous fcm_token
                    User::ClearSpecificFcmToken($request->fcm_token);
                    User::where('user_device_token', $request->fcm_token)->update(['user_device_token' => null]);

                    // if fcm_token
                    if ($request->fcm_token) {
                        $userDbOb->user_device_token = $request->fcm_token;
                    }

                    // if fcm_token
                    if ($request->device_cart_id) {
                        $userDbOb->device_cart_id = $request->device_cart_id;
                    }

                    $userDbOb->save();
                    $user = User::find($userDbOb->id);
                    $data = $user->toArray();
                    $data['more_info'] = $more_info;
                    $data['access_token'] = $token;
                    exec("php " . base_path() . "/artisan update:firebase_node " . $userDbOb->id . " > /dev/null 2>&1 & ");

                    $data = convert_all_elements_to_string($data);

                    return response()->success('Login successful', $data);
                }else{
                    $status = "0";
                    $message = "This email id is registred as normal login please use normal login to continue";
                }
            }else{
                $status = "3";
                $message = "Please register to continue";
            }
        }

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }
}
