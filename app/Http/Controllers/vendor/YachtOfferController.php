<?php

namespace App\Http\Controllers\vendor;

use App\Models\Vendor\Yatch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\CountryModel;
use App\Models\Facility;
use App\Models\Vendor\YachtOffer;
use App\Models\YachtType;

class YachtOfferController extends Controller
{
    /**
     * Display a listing of the resource.
     * @param {"admin" | "vendor"}  $type
     * @return \Illuminate\Http\Response
     */
    public function index($type, $user_id, $yacht_id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yacht Offer";


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }

        // Retrieve all yacht offers belong to the user and the yacht id
        $yacht = Yatch::where('user_id', $user_id)->where('id', $yacht_id)->select('id', 'name')->with("offers")->orderBy('id', 'desc')
            ->first();

        // If no yachts found, redirect to the restricted page
        if (!$yacht) {
            return redirect()->route('admin.restricted_page');
        }

        // Get offers if not then set empty array
        $offers = $yacht->offers ? $yacht->offers : [];

        // Pass the yachts data to the view
        return view('vendor.yacht_offers.list', compact('page_heading', 'offers', 'type', 'user_id', 'yacht_id'));
    }



    public function create($type, $vendor_user_id, $yacht_id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($vendor_user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // If yacht not found by the $vendor_user_id and $yacht_id then redirect to restricted page
        $yacht = Yatch::where('user_id', $vendor_user_id)->find($yacht_id);

        if (!$yacht) {
            return redirect()->route('admin.restricted_page');
        }


        $user_id = $vendor_user_id;


        $page_heading = "Add Yatch Offer";
        $id = "";
        $name = "";
        $description = "";
        $price = "";
        $offer_price = "";
        $offer_type = "";
        $image = "";

        return view('vendor.yacht_offers.create', compact('page_heading','offer_type', 'id', 'name', 'description', 'price', 'offer_price', 'image', 'user_id', 'type', 'yacht_id'));
    }


    public function edit($type, $vendor_user_id, $yacht_id, $offer_id)
    {

        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($vendor_user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // If yacht not found by the $vendor_user_id and $yacht_id then redirect to restricted page
        $yacht = Yatch::where('user_id', $vendor_user_id)->find($yacht_id);

        if (!$yacht) {
            return redirect()->route('admin.restricted_page');
        }


        $offer = $yacht->offers()->find($offer_id);
        if (!$offer) {
            return redirect()->route('admin.restricted_page');
        }

        $user_id = $vendor_user_id;


        $page_heading = "Edit Yatch Offer";
        $id = $offer->id;
        $name = $offer->name;
        $description = $offer->description;
        $price = $offer->price;
        $offer_price = $offer->offer_price;
        $image = $offer->image;
        $offer_type = $offer->offer_type;

        return view('vendor.yacht_offers.create', compact('page_heading','offer_type', 'id', 'name', 'description', 'price', 'offer_price', 'image', 'user_id', 'type', 'yacht_id'));
    }


    public function store(Request $request, $type, $user_id, $yacht_id)
    {


        $returnResponse = function ($status, $message = "", $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'price' => 'required',
            'description' => 'required',

        ]);



        // If validation fails, return the error response using returnResponse
        if ($validator->fails()) {
            // return with  $returnResponse
            return $returnResponse(0, "Validation failed", $validator->errors());
        }


        $userId = $user_id;


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($userId != Auth::id() && Auth::user()->user_type_id !== 1) {
            return $returnResponse(0, "Unauthorized access");
        }



        // Get the yacht by the id and user_id
        $yacht = Yatch::find($yacht_id);


        // If the yacht is not found then return the error response using returnResponse
        if (!$yacht) {
            return $returnResponse(0, "Yacht not found");
        }


        // if request id is provided then update the offer else create a new offer, use the $yacht->offer method to create or update the offer
        if ($request->id) {
            $offer = $yacht->offers()->find($request->id);
            if (!$offer) {
                return $returnResponse(0, "Offer not found");
            }
        } else {
            $offer = new YachtOffer;
        }


        $offer->name = $request->name;
        $offer->description = $request->description;
        $offer->price = $request->price;
        $offer->offer_type = $request->offer_type;
        $offer->package_id = $request->package_id??0;
        $offer->offer_price = $request->offer_price ?? 0;


        // Upload image if provided
        if ($request->file("image")) {
            $response = image_upload($request, 'yacht_offers', 'image');
            if ($response['status']) {
                $offer->image = $response['link'];
            } else {
                return $returnResponse(0, "Error while uploading the image", $response['errors']);
            }
        }


        // Save the offer
        $yacht->offers()->save($offer);


        // return the success response using returnResponse
        return $returnResponse(1, "Offer " . ($request->id ? "updated" : "added") . " successfully", [], ['id' => $offer->id]);
    }


    // Delete a yatch it should be a soft delete and return a json response
    public function delete(Request $request, $type, $user_id, $yacht_id)
    {
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'itemId' => 'required',
        ]);


        if ($validator->fails()) {
            return $returnResponse(0, "Validation failed", $validator->errors());
        }

        $userId = $user_id;

        if ($userId != Auth::id() && Auth::user()->user_type_id !== 1) {
            return $returnResponse(0, "Unauthorized access");
        }

        $yacht = Yatch::where('user_id', $userId)->find($yacht_id);

        if (!$yacht) {
            return $returnResponse(0, "Yacht not found");
        }

        $offer = $yacht->offers()->find($request->itemId);

        if (!$offer) {
            return $returnResponse(0, "Offer not found");
        }

        $offer->delete();

        return $returnResponse(1, "Offer deleted successfully");
    }


    // Change the status of the offer and return a json response
    public function change_status(Request $request, $type, $user_id, $yacht_id)
    {
        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'status' => 'required',
        ]);


        if ($validator->fails()) {
            return $returnResponse(0, "Validation failed", $validator->errors());
        }

        $userId = $user_id;

        if ($userId != Auth::id() && Auth::user()->user_type_id !== 1) {
            return $returnResponse(0, "Unauthorized access");
        }


        $yacht = Yatch::where('user_id', $userId)->find($yacht_id);

        if (!$yacht) {
            return $returnResponse(0, "Yacht not found");
        }

        $offer = $yacht->offers()->find($request->id);

        if (!$offer) {
            return $returnResponse(0, "Offer not found");
        }

        $offer->status = $request->status;

        $offer->save();

        return $returnResponse(1, "Offer status changed successfully");
    }


    // Api get all offers
    public function apiGetOffers(Request $request)
    {

       

        $query = YachtOffer::with(['yacht'=> function ($query) {

            $query->select('id','user_id');

        },'yacht.user' => function($query) {

            $query->select('id');

        },'yacht.user.vendor_details'=> function($query) {

            $query->select('id', 'user_id', 'logo');

        }])->where('status', 1);
        

        // if current user is vendor then get the offers of the current user
        if (Auth::check() && Auth::user()->user_type_id == 3) {

            

            $query->whereHas('yacht', function ($q) {
                $q->where('user_id', Auth::id());
            });

        }

        if($request->yatch_id){
            $query = $query->where(['yatch_id'=>$request->yatch_id]);
        }


        $offers = $query->paginate(10);

        // Loop through the offer nad set the company logo
        foreach ($offers as $offer) {
            YachtOffer::setCompanyLogo($offer);
        }

        $offers = convert_all_elements_to_string($offers->toArray());
       

        return response()->success("Success", $offers);
    }

    // Api get the offers by the offer id
    public function apiGetOfferById(Request $request, $id)
    {
        $offer = YachtOffer::find($id);

        if (!$offer) {
            return response()->error("Offer not found");
        }

        $offer = convert_all_elements_to_string($offer->toArray());

        return response()->success("Success", $offer);
    }


    // Api to create/update offer by calling store function
    public function apiCreateUpdateOffer(Request $request)
    {

        // Validate the yacht_id
        $validator = Validator::make($request->all(), [
            'yacht_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->error("Validation failed", $validator->errors());
        }

        $yacht_id = $request->yacht_id;

        // Get current logged in user id
        $user_id = Auth::id();

        return $this->store($request, 'vendor', $user_id, $yacht_id);

    }

    public function apideleteOffer(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors =[];
        $validator = Validator::make($request->all(), [
            'offer_id' => 'required',
        ]);

        if ($validator->fails()) {
            $message = "kindly fill all the required fields";

        }else{
            YachtOffer::where(['id'=>$request->offer_id])->delete();
            $status = "1";
            $message = "offer deleted successfully";
        }

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }
}
