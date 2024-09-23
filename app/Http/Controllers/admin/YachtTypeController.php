<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Validator;
use App\Models\YachtType;


class YachtTypeController extends Controller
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
        $page_heading = "Yacht Type";
        $entries = YachtType::where(['deleted' => 0])->orderBy('id', 'desc')->get();
        // dd($countries);
        return view('admin.yachtType.list', compact('page_heading', 'entries'));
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

        $page_heading = "Yacht Type";
        $mode = "create";
        $id = "";
        $prefix = "";
        $name = "";
        $dial_code = "";
        $image = "";
        $active = "1";
        return view("admin.yachtType.create", compact('page_heading', 'mode', 'id', 'name', 'dial_code', 'active','prefix'));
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
        $entry = YachtType::find($id);
        if ($entry) {
            $page_heading = "Edit Yacht Type";
            $mode = "edit";
            $id = $entry->id;
            $name = $entry->name;
            $active = $entry->active;
            return view("admin.yachtType.create", compact('page_heading', 'mode', 'id', 'name', 'active'));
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
            $check_exist = YachtType::where(['deleted' => 0, 'name' => $request->name])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'name' => $request->name,
                    'prefix' => strtoupper($request->prefix),
                    'dial_code' => $request->dial_code,
                    'active' => $request->active,
                ];

                if ($request->id != "") {
                    $ins['updated_at'] = gmdate('Y-m-d H:i:s');
                    $entry = YachtType::find($request->id);
                    $entry->update($ins);
                    $status = "1";
                    $message = "Entry updated succesfully";
                } else {
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    YachtType::create($ins);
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
        $entry = YachtType::find($id);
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


    // Api get all yacht types, order by id asscending
    public function apiGetYachtTypes(REQUEST $request)
    {
        $page = $request->page??1;
        $limit = $request->limit??10;
        $offset  = ($page -1 ) * $limit;
        $entries = YachtType::where(['deleted' => 0, 'active' => 1])->orderBy('id', 'asc')->take($limit)->skip($offset)->get();

        $o_data['list'] = convert_all_elements_to_string($entries->toArray());

       return response()->success('Success', $o_data);
    }
}
