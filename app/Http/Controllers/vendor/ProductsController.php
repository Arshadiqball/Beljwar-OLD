<?php

namespace App\Http\Controllers\vendor;

use App\Models\Vendor\VendorAddon;
use App\Http\Controllers\Controller;
use App\Models\Vendor\Product;
use Illuminate\Http\Request;
use DB;
use Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\VendorPackage;

class ProductsController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($type, $user_id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Products";


        // if $user_id is not set, then get the logged-in user's id
        if (!$user_id) {
            $user_id = Auth::id();
        }

        // Retrieve all products for the current user
        $products = Product::with("category")->where('user_id', $user_id)->get();

        // Pass the yachts data to the view
        return view('vendor.products.list', compact('page_heading', 'products', 'type', 'user_id'));
    }

    public function GetProductsCategories($user_id)
    {

        // -------- Get the products categories -----------

        $categories = ProductCategory::orderBy('sort_order', 'asc')->where(['user_id' => $user_id, 'active' => 1])->get();

        return $categories;
    }


    public function create($type, $user_id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }


        // Get products categories
        $categories = $this->GetProductsCategories($user_id);


        $page_heading = "Add Product";
        $id = "";
        $name = "";
        $image = "";
        $price = "";
        $category_id = "";
        $active = 1;

        return view('vendor.products.create', compact('page_heading', 'id', 'name', 'image', 'price', 'categories', 'category_id', 'active', 'type', 'user_id'));
    }


    public function edit($type, $user_id, $id)
    {
        // Get addon categories
        $categories = $this->GetProductsCategories($user_id);


        // Get the addon by the id and the user id
        $product = Product::where('user_id', $user_id)->find($id);

        $page_heading = "Add Product";
        $id = $product->id;
        $name = $product->name;
        $image = $product->image;
        $price = $product->price;
        $category_id = $product->category_id;
        $active = $product->active;

        return view('vendor.products.create', compact('page_heading', 'id', 'name', 'image', 'price', 'categories', 'category_id', 'active', 'type', 'user_id'));
    }


    public function store(Request $request)
    {
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'price' => 'required',
            'category_id' => 'required',
            'user_id' => 'required'
        ]);

        $status = "0";
        $message = "";
        $errors = [];

        // Check if the validation fails then imediately return error
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
            return $returnResponse($status, $message, $errors);
        }


        $userId = $request->user_id;;

        // if the supplied request user_id is not the same as the logged-in user's id then check if the logged-in user is an admin
        if ($userId != auth()->id()) {
            $isAdmin = Auth::user()->user_type_id === 1;
            if (!$isAdmin) {
                $status = "0";
                $message = "Unauthorized access";
                return $returnResponse($status, $message);
            }
        }

        $addon = null;

        // if id is not provided and the file image is not provided then return error
        if (!$request->id && !$request->hasFile('image')) {
            $status = "0";
            $message = "Image is required";
            return $returnResponse($status, $message, $errors);
        }


        // If we have provided the id the get the product from the db
        if ($request->id) {
            $addon = Product::where('user_id', $userId)->find($request->id);
            $action = "updated";
        } else {
            $addon = new Product();
            $addon->user_id = $userId;
            $action = "created";
        }



        // Update the fields
        $addon->name = $request->name;
        $addon->price = $request->price;
        $addon->category_id = $request->category_id;

        // If image is provided, upload it
        if ($request->hasFile('image')) {
            $response = image_upload($request, 'products', 'image');
            if ($response['status']) {
                $addon->image = $response['link'];
            }
        }

        // Save to the db
        $addon->save();

        // Return success
        $status = "1";
        $message = "Product " . $action . " successfully";

        echo $returnResponse($status, $message, $errors);
    }




    // Delete a product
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


            // Get the product from the db
            $product = Product::where('user_id', $userId)->find($request->itemId);

            // if product not found then return error
            if (!$product) {
                $status = "0";
                $message = "Record not found";
                return $returnResponse($status, $message);
            }


            // If product is attached to the package->products hasMany relations
            $packageProduct = VendorPackage::select('id')->where('user_id', $userId)->whereHas('products', function ($query) use ($request) {
                $query->where('product_id', $request->itemId);
            })->first();

            // if have a package product attached to the product then return error
            if ($packageProduct) {
                $status = "0";
                $message = "This product can not be deleted because it is already attached to a package.";
                return $returnResponse($status, $message);
            }


            // We are here so delete the record
            $product->delete();
            $status = "1";
            $message = "Record deleted successfully";
            
        }

        echo $returnResponse($status, $message, $errors);
    }


    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        if (Product::where('id', $request->id)->update(['active' => $request->status])) {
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
