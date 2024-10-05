<?php

namespace App\Http\Controllers\admin;

use App\Models\AccountType;
use App\Models\ActivityType;
use App\Models\Categories;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Validator;
use App\Models\Vendor\VendorPackage;
use Carbon\Carbon;

class Category extends Controller
{

    public function getAllCategories() {
        $categories = Categories::where(['deleted' => 0, 'parent_id' => 0])->orderBy('sort_order', 'asc')->get();
        foreach ($categories as $key => $val) {
            $child = Categories::where(['deleted' => 0, 'parent_id' => $val->id])->orderBy('created_at', 'desc')->get();
            $categories[$key]->child = $child;
        }
        return $categories;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (!get_user_permission('categories', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Package Category";
        $categories = Categories::where(['deleted' => 0, 'parent_id' => 0])->orderBy('sort_order', 'asc')->get();
        foreach ($categories as $key => $val) {
            $child = Categories::where(['deleted' => 0, 'parent_id' => $val->id])->orderBy('created_at', 'desc')->get();
            $categories[$key]->child = $child;
        }
        return view('admin.category.list', compact('page_heading', 'categories'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        // $activity_types = ActivityType::select('id','name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        $page_heading = "Package Category";
        $mode = "create";
        $id = "";
        $name = "";
        $parent_id = "";
        $image = "";
        $active = "1";
        $banner_image = "";
        $category = [];
        $categories = Categories::where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get();
        return view("admin.category.create", compact('page_heading', 'category', 'mode', 'id', 'name', 'parent_id', 'image', 'active', 'categories', 'banner_image'));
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
            $check_exist = Categories::where(['deleted' => 0, 'name' => $request->name, 'parent_id' => $request->parent_id])->where('id', '!=', $request->id)->get()->toArray();

            if (empty($check_exist)) {
                $ins = [
                    'name' => $request->name,
                    'updated_at' => gmdate('Y-m-d H:i:s'),
                    'updated_uid' => session("user_id"),
                    'parent_id' => $request->parent_id ?? 0,
                    'active' => $request->active,
                ];

                if ($request->file("image")) {
                    $response = image_upload($request, 'category', 'image');
                    if ($response['status']) {
                        $ins['image'] = $response['link'];
                    }
                }
                if ($request->file("banner_image")) {
                    $response = image_upload($request, 'category', 'banner_image');
                    if ($response['status']) {
                        $ins['banner_image'] = $response['link'];
                    }
                }
                if ($request->id != "") {
                    $category = Categories::find($request->id);
                    $category->update($ins);
                    $status = "1";
                    $message = "Category updated succesfully";
                } else {
                    $ins['created_uid'] = auth()->user()->id;
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    Categories::create($ins);
                    $status = "1";
                    $message = "Category added successfully";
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
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //$activity_types = ActivityType::select('id','name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        if (!get_user_permission('categories', 'u')) {
            return redirect()->route('admin.restricted_page');
        }
        $category = Categories::find($id);
        if ($category) {
            $page_heading = "Category ";
            $mode = "edit";
            $id = $category->id;
            $name = $category->name;
            $parent_id = $category->parent_id;
            $image = $category->image;
            $active = $category->active;
            $banner_image = $category->banner_image;
            //$activity_id = $category->activity_id;
            $categories = Categories::where(['deleted' => 0, 'parent_id' => 0])->where('id', '!=', $id)->get();
            return view("admin.category.create", compact('page_heading', 'category', 'mode', 'id', 'name', 'parent_id', 'image', 'active', 'categories', 'banner_image'));
        } else {
            abort(404);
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
    public function destroy(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];

        $validator = Validator::make($request->all(), [
            'itemId' => 'required',
        ]);

        // If the current user is not user_type 1 then return error
        if (auth()->user()->user_type_id != 1) {
            $status = "0";
            $message = "Only admin user can perform this action";
            return json_encode(['status' => $status, 'message' => $message]);
        }


        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
        }

        $id = $request->itemId;

        // If there are subcategories under this category
        $category_count = Categories::where(['deleted' => 0, 'parent_id' => $id])->count();
        if ($category_count) {
            $message = "Sorry!.. You can't delete this parent category. First delete it's subcategories";
            return json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
        }


        // Check if this cateogry is attached to the vendor packages->categories belongsToMany relationship
        $packages_count =   VendorPackage::whereHas('categories', function ($query) use ($id) {
            $query->where('category_id', $id);
        })->count();


        if ($packages_count) {
            $message = "Sorry!.. You can't delete this category. There are packages under this category";
            return json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
        }


        $category = Categories::find($id);
        if ($category) {
            $category->active = 0;
            $category->deleted = 1;
            $category->deleted_at = Carbon::now();
            $category->save();
            $status = "1";
            $message = "Category removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        return json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }



    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        if (Categories::where('id', $request->id)->update(['active' => $request->status])) {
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


    public function sort(Request $request)
    {
        if ($request->ajax()) {
            $status = 0;
            $message = '';

            $items = $request->items;
            $items = explode(",", $items);
            $sorted = Categories::sort_item($items);
            if ($sorted) {
                $status = 1;
            }

            echo json_encode(['status' => $status, 'message' => $message]);
        } else {
            $page_heading = "Sort Categories";

            $list = Categories::where(['deleted' => 0, 'parent_id' => 0])->orderBy('sort_order', 'asc')->get();
            $back = url("admin/category");
            return view("admin.sort", compact('page_heading', 'list', 'back'));
        }
    }

    function activity_categories($id)
    {

        $categories = Categories::select('id', 'name', 'activity_id')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get();
        if ($id != null) {
            $categories = $categories->where('activity_id', $id)->all();
        }
        foreach ($categories as $key => $val) {
            $categories[$key]->sub = Categories::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => $val->id])->get();
        }
        return response()->json(["status" => "success", "categories" => $categories], 200);
    }



    // api getCategories
    public function apiGetCategories(REQUEST $request)
    {

        // $categories = Categories::where(['deleted' => 0, 'parent_id' => 0])->orderBy('sort_order', 'asc')->get();


        // if ($categories) {

        //     foreach ($categories as $key => $val) {
        //         $child = Categories::where(['deleted' => 0, 'parent_id' => $val->id])->orderBy('created_at', 'desc')->get();
        //         $categories[$key]->child = $child;
        //     }

        //     return response()->success('Categories fetched successfully', $categories);
        // } else {
        //     return response()->error('No categories found');
        // }

        // Get categories with children
        $page = $request->page??1;
        $limit = $request->limit??10;
        $offset = ($page - 1 ) * $limit;
        $categories = Categories::with(['children' => function ($query) {
            $query->where('deleted', 0);
        }])->where(['deleted' => 0, 'parent_id' => 0])->orderBy('sort_order', 'asc')->take($limit)->skip($offset)->get();

        if ($categories) {

            $o_data['list'] = convert_all_elements_to_string($categories->toArray());

            return response()->success('Categories fetched successfully', $o_data);
        } else {
            return response()->error('No categories found');
        }
    }
}
