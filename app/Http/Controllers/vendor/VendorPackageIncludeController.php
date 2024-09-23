<?php

namespace App\Http\Controllers\vendor;

use App\Http\Controllers\Controller;
use App\Models\Vendor\VendorPackage;
use App\Models\Vendor\VendorPackageInclude;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Validator;


class VendorPackageIncludeController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($type, $vendor_user_id)
    {
        // if (!get_user_permission('country','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Package Includes";


        $user_id = $vendor_user_id;


        // Get the package includes
        $entries = VendorPackageInclude::where('vendor_user_id', $vendor_user_id)->orderBy('id', 'desc')->get();


        return view('vendor.package_include.list', compact('page_heading', 'entries', 'type', 'user_id' ));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create($type, $vendor_user_id)
    {
        if (!get_user_permission('country', 'c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Package Include";
        $mode = "create";
        $id = "";
        $name = "";
        $active = "1";

        $user_id = $vendor_user_id;

        return view("vendor.package_include.create", compact('page_heading', 'mode', 'id', 'name', 'active', 'user_id', 'type'));
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($type, $vendor_user_id, $id)
    {
        // if (!get_user_permission('country','u')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        // get the entry by the id and vendor_user_id
        $entry =  VendorPackageInclude::where(['id' => $id, 'vendor_user_id' => $vendor_user_id])->first();

        // if not found
        if(!$entry){
            abort(404);
        }

        if ($entry) {
            $page_heading = "Package Include";
            $mode = "edit";
            $id = $entry->id;
            $name = $entry->name;
            $active = $entry->active;

            $user_id = $vendor_user_id;

            return view("vendor.package_include.create", compact('page_heading', 'mode', 'id', 'name', 'active', 'user_id', 'type'));
            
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
            'user_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            // lower case the naem
            $request->name = strtolower($request->name);

            $input = $request->all();
            $check_exist = VendorPackageInclude::where(['name' => $request->name, 'vendor_user_id'=> $request->user_id])->where('id', '!=', $request->id)->get()->toArray();

            if (empty($check_exist)) {
                $ins = [
                    'name' => $request->name,
                    'active' => $request->active,
                ];

                if ($request->id != "") {
                    $entry = VendorPackageInclude::find($request->id);
                    $entry->update($ins);
                    $status = "1";
                    $message = "Entry updated succesfully";
                } else {
                    $ins['vendor_user_id'] = $request->user_id;
                    VendorPackageInclude::create($ins);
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




    // Delete a addon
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

           $entry = VendorPackageInclude::where('id', $request->itemId)
                ->where('vendor_user_id', $userId)
                ->first();


            if ($entry) {
                $entry->delete();
                $status = "1";
                $message = "Record deleted successfully";
            } else {
                $status = "0";
                $message = "Record not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
    }
}
