<?php

namespace App\Http\Controllers\vendor;

use App\Models\Vendor\VendorAddon;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\AddonCategories;
use App\Models\Vendor\VendorPackage;

class AddonsController extends Controller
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
        $page_heading = "Addons";


        // if $user_id is not set, then get the logged-in user's id
        if (!$user_id) {
            $user_id = Auth::id();
        }

        // Retrieve all addons for the current user orderby the id dsc
        $addons = VendorAddon::where('user_id', $user_id)->orderBy('id', 'desc')->get();

        // Pass the yachts data to the view
        return view('vendor.addons.list', compact('page_heading', 'addons', 'type', 'user_id'));


    }

    public function GetAddonCategories()
    {

        // -------- Get the addon categories -----------
        $addon_categories = AddonCategories::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get();

        // Loop through the categories and get the children
        foreach ($addon_categories as $key => $category) {
            $addon_categories[$key]->sub = AddonCategories::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => $category->id])->get();
        }
        // ----------------------------------------------

        return $addon_categories;
    }


    public function create($type, $user_id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }


        // Get addon categories
        $addon_categories = $this->GetAddonCategories();


        $page_heading = "Add Addon";
        $id = "";
        $name = "";
        $extra_info = "";
        $image = "";
        $price = "";
        $category_ids = [];
        return view('vendor.addons.create', compact('page_heading', 'id', 'name', 'extra_info', 'image', 'price', 'addon_categories', 'category_ids', 'type', 'user_id'));
    }


    public function edit($type, $user_id, $id)
    {
        // Get addon categories
        $addon_categories = $this->GetAddonCategories();


        // Get the addon by the id and the user id
        $addon = VendorAddon::where('user_id', $user_id)->find($id);

        $page_heading = "Add Addon";
        $id = $addon->id;
        $name = $addon->name;
        $extra_info = $addon->extra_info;
        $image = $addon->image;
        $price = $addon->price;
        $category_ids = explode(",", $addon->category_ids);
        return view('vendor.addons.create', compact('page_heading', 'id', 'name', 'extra_info', 'image', 'price', 'addon_categories', 'category_ids', 'type', 'user_id'));
    }


    public function store(Request $request)
    {
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'price' => 'required',
            'category_ids' => 'required',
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


        // If we have provided the id the get the addon from the db
        if ($request->id) {
            $addon = VendorAddon::where('user_id', $userId)->find($request->id);
            $action = "updated";
        } else {
            $addon = new VendorAddon();
            $addon->user_id = $userId;
            $action = "created";
        }



        // Update the fields
        $addon->name = $request->name;
        $addon->extra_info = $request->extra_info;
        $addon->price = $request->price;
        $addon->category_ids = implode(",", $request->category_ids);

        // If image is provided, upload it
        if ($request->hasFile('image')) {
            $response = image_upload($request, 'addons', 'image');
            if ($response['status']) {
                $addon->image = $response['link'];
            }
        }

        // Save to the db
        $addon->save();

        // Return success
        $status = "1";
        $message = "Addon " . $action . " successfully";

        echo $returnResponse($status, $message, $errors);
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

            $addon = VendorAddon::where('id', $request->itemId)
                ->where('user_id', $userId)
                ->first();

                // If the yatch is not found then return error
                if (!$addon) {
                    return $returnResponse("0", "Record not found");
                }


                // if the addons is attached to the VendorPackage->addons belongsToMany relation then return error
                $packageAddons = VendorPackage::where('user_id', $userId)->whereHas('addons', function ($query) use ($request) {
                    $query->where('addon_id', $request->itemId);
                })->count();

                if ($packageAddons) {
                    return $returnResponse("0", "You can not delete this Addon because it is attached to a package");
                }
                


            if ($addon) {
                $addon->delete();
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
