<?php

namespace App\Http\Controllers\vendor;

use App\Models\AccountType;
use App\Models\ActivityType;
use App\Models\Vendor\ProductCategory;
use App\Http\Controllers\Controller;
use App\Models\Vendor\Product;
use App\Models\Vendor\VendorAddon;
use Illuminate\Http\Request;
use DB;
use Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class ProductCategoryControllerA extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($type, $user_id)
    {
        if (!get_user_permission('product_categories', 'r')) {
            return redirect()->route('vendor.restricted_page');
        }
        $page_heading = "Product Category";

        // get categories by the user id and order by the id desc
        $categories = ProductCategory::where('user_id', $user_id)->orderBy('id', 'desc')->get();

        return view('admin.product_category.list', compact('page_heading', 'categories', 'type', 'user_id'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create($type, $user_id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        // $activity_types = ActivityType::select('id','name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        $page_heading = "Product Category";
        $mode = "create";
        $id = "";
        $name = "";
        $image = "";
        $active = "1";
        $category = [];
        $categories = ProductCategory::where(['active' => 1])->get();
        $is_remarks = 0;
        $remarks_title = "";

        return view("admin.product_category.create", compact('page_heading', 'category', 'mode', 'id', 'name', 'image', 'active', 'categories', 'is_remarks', 'remarks_title', 'type', 'user_id'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request, $type, $user_id)
    {
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);


        // If validation fails then return error
        if ($validator->fails()) {
            return $returnResponse("0", "Validation error occured", $validator->messages());
        }


        // if the supplied request user_id is not the same as the logged-in user's id then check if the logged-in user is an admin
        if ($user_id != auth()->id()) {
            $isAdmin = Auth::user()->user_type_id === 1;
            if (!$isAdmin) {
                $status = "0";
                $message = "Unauthorized access";
                return $returnResponse($status, $message);
            }
        }


        // If the id is not provided then check if the image is provided
        if (!$request->id && !$request->hasFile('image')) {
            return $returnResponse("0", "Category Image is required");
        }


        // If is_remarks is provided then check if the remarks_title is provided
        if ($request->is_remarks && !$request->remarks_title) {
            return $returnResponse("0", "Remarks field title is required");
        }

        // Lowercase the category name
        $categoryName = strtolower($request->name);

        // Get the category from the db by the name only first case insensitive
        $category = ProductCategory::where('name', $categoryName)->first();


        $message = "Category updated succesfully";

        // If the id is provided then get the category from the db else create new category
        if ($request->id) {
            $category = ProductCategory::find($request->id);
        } else {

            // If it's new category then check if the category already exists
            if ($category) {
                return $returnResponse("0", "Category already exists");
            }

            // No category exist then create new category
            $category = new ProductCategory();

            $message = "Category added successfully";
        }


        // Update the fields
        $category->name = $request->name;
        $category->active = $request->active;
        $category->is_remarks = $request->is_remarks;
        $category->remarks_title = $request->remarks_title;
        $category->user_id = $user_id;


        // If is_remarks is 0 then set the remarks_title to null
        if (!$request->is_remarks) {
            $category->remarks_title = null;
        }

        // If the image is provided then upload the image
        if ($request->hasFile('image')) {
            $response = image_upload($request, 'product_category', 'image');
            if ($response['status']) {
                $category->image = $response['link'];
            }
        }


        // Save the category
        $category->save();

        // Return success
        return $returnResponse("1", $message);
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
    public function edit($type, $user_id, $id)
    {
        //$activity_types = ActivityType::select('id','name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        if (!get_user_permission('product_category', 'u')) {
            return redirect()->route('admin.restricted_page');
        }
        $category = ProductCategory::find($id);
        if ($category) {
            $page_heading = "Product Category ";
            $mode = "edit";
            $id = $category->id;
            $name = $category->name;
            $image = $category->image;
            $active = $category->active;
            $is_remarks = $category->is_remarks;
            $remarks_title = $category->remarks_title;
            $categories = ProductCategory::where(['active' => 1])->where('id', '!=', $id)->get();

            return view("admin.product_category.create", compact('page_heading', 'category', 'mode', 'id', 'name', 'image', 'active', 'categories', 'is_remarks', 'remarks_title', 'type', 'user_id'));
        } else {
            abort(404);
        }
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


        $products_count = Product::where('category_id', $id)->count();


        if ($products_count) {
            $message = "Sorry!.. You can't delete this category. There are products under this category";
            return json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
        }


        $category = ProductCategory::find($id);

        if ($category) {
            $category->active = 0;
            $category->save();

            // soft delete
            $category->delete();

            $status = "1";
            $message = "Category removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        return json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }


    public function change_status(Request $request, $type, $user_id)
    {
        $status = "0";
        $message = "";
        if (ProductCategory::where('id', $request->id)->where('user_id', $user_id)->update(['active' => $request->status])) {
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
}
