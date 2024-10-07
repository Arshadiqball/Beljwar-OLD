<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\HearAboutUs;
use App\Models\SocialDetail;
use Illuminate\Http\Request;
use Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\User;


class HearAboutUsController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // if (!get_user_permission('country','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Where did you hear about us?";
        $entries = HearAboutUs::where(['deleted' => 0])->orderBy('id', 'desc')->get();
        // dd($countries);
        return view('admin.hearAboutUs.list', compact('page_heading', 'entries'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!get_user_permission('country','c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Where did you hear about us";
        $mode = "create";
        $id = "";
        $prefix = "";
        $name = "";
        $dial_code = "";
        $image = "";
        $active = "1";
        return view("admin.hearAboutUs.create", compact('page_heading', 'mode', 'id', 'name', 'dial_code', 'active','prefix'));
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        // if (!get_user_permission('country','u')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $entry = HearAboutUs::find($id);
        if ($entry) {
            $page_heading = "Where did you hear about us";
            $mode = "edit";
            $id = $entry->id;
            $name = $entry->name;
            $active = $entry->active;
            return view("admin.hearAboutUs.create", compact('page_heading', 'mode', 'id', 'name', 'active'));
        } else {
            abort(404);
        }
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();
            $check_exist = HearAboutUs::where(['deleted' => 0, 'name' => $request->name])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'name' => $request->name,
                    'prefix' => strtoupper($request->prefix),
                    'dial_code' => $request->dial_code,
                    'active' => $request->active,
                ];

                if ($request->id != "") {
                    $ins['updated_at'] = gmdate('Y-m-d H:i:s');
                    $entry = HearAboutUs::find($request->id);
                    $entry->update($ins);
                    $status = "1";
                    $message = "Entry updated succesfully";
                } else {
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    HearAboutUs::create($ins);
                    $status = "1";
                    $message = "Entry added successfully";
                }
            } else {
                $status = "0";
                $message = "Name should be unique";
                $errors['name'] = $request->name . " already added";
            }

        }
        
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    public function helpAndSupport(Request $request)
    {
      $status = "1";
      $message = "";
      $o_data = [];
      $errors = [];
      $validator = Validator::make($request->all(), [
          'access_token' => 'required',
          'subject' => 'required',
          'message' => 'required',
      ]);
      if ($validator->fails()) {
          $status = "0";
          $message = "Validation error occured";
          $errors = $validator->messages();
      } else {
          $user_id= $this->getUser($request);
          $user = User::find($user_id);
          $help = new \App\Models\HelpModel();
          $help->created_by = $user_id;
          $help->title = $request->subject;
          $help->description = $request->message;
          $help->created_at = gmdate('Y-m-d H:i:s');
          $help->updated_at = gmdate('Y-m-d H:i:s');
          $help->active = 0;
          $help->save();
          $status  = "1";
          $message = "Submitted successfully";
      }
      $o_data     = convert_all_elements_to_string($o_data);
      return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);

    }

    public function get_social_data(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        // Fetch social details
        $socialDetails = SocialDetail::get();

        if ($socialDetails) {
            // Convert each element and return as an array of objects
            $o_data = $socialDetails->map(function ($item) {
                return convert_all_elements_to_string($item->toArray());
            })->toArray();
        }

        return response()->json([
            'status' => $status,
            'error' => (object) $errors,
            'message' => $message,
            'oData' => (object) $o_data // Now it will return the proper social details array
        ], 200);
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


    // 
    public function apiGetHearAboutUs()
    {
       
        $entries = HearAboutUs::where(['deleted' => 0])->orderBy('id', 'asc')->get();
        if ($entries->count() > 0) {

            $o_data['list'] = convert_all_elements_to_string($entries->toArray());

           return response()->success('Data found', $o_data);
        } else {
           return response()->error('No data found');
        }
   
    }

    
    

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $entry = HearAboutUs::find($id);
        if ($entry) {
            $entry->deleted = 1;
            $entry->active = 0;
            $entry->save();
            $status = "1";
            $message = "Entry removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }
}
