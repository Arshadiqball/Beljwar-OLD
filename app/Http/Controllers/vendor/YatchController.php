<?php

namespace App\Http\Controllers\vendor;

use Illuminate\Support\Facades\Log;
use App\Models\Vendor\Yatch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HearAboutUs;
use Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\CountryModel;
use App\Models\Facility;
use App\Models\YachtType;
use App\Models\Vendor\VendorPackage;
use App\Models\VendorPackageCategories;
use App\Models\Vendor\PackageMedia;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\Product;
use App\Models\Vendor\PackageProduct;
use App\Models\AddonCategories;
use App\Models\Vendor\VendorAddon;
use App\Models\VendorPackageAddons;
use App\Models\VendorPackageFacilities;
use App\Models\YachTimeSchedules;
use App\Models\Coupons;
use App\Models\CouponPackages;
use App\Models\CouponYatches;
use App\Models\CouponCategories;
use App\Models\Setting;
use App\Models\YatchNormalRates;
use App\Models\SpecialDayRates;
use App\Models\TodayRates;
use App\Models\Vendor\YachtOffer;
use App\Models\Bookings;
use App\Models\BookingAddons;
use App\Models\BookingProducts;
use App\Models\CategoryTexts;
use App\Models\ModifyRequest;
use App\Models\User;
use App\Models\Vendor\VendorUserDetail;
use Exception;
use Illuminate\Support\Facades\DB;
use DateTime;
use App\Models\CustomerUserDetail;
use Carbon\Carbon;
use App\Services\WhatsAppService;

error_reporting();
class YatchController extends Controller
{
    protected $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Display a listing of the resource.
     * @param {"admin" | "vendor"}  $type
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request , $type, $user_id)
    {

        $name = $request->name ?? null;
        $capacity = $request->capacity ?? null;
        $size_m2 = $request->size_m2 ?? null;
        $size_ft2 = $request->size_ft2 ?? null;;
        $facilities = $request->facilities ?? null;
        $vendor_sel = $request->vendor_sel ?? null;
        $yatch_type = $request->yatch_type ?? null;
        $captain_name = $request->captain_name ?? null;
        $year_refit = $request->year_refit ?? null;
        $active = $request->active ?? null;
        $show_in_special_yatches = $request->show_in_special_yatches ?? null;

        // Get countries using model object not db object
        $countries = CountryModel::all();

        // Get the facilities using the model object
        $facilities_master = Facility::all();

        //Vendors of yatch
        $vendors =  $type == 'admin' ?  VendorUserDetail::all() : [];

        $yacht_types_master = YachtType::where(['deleted' => 0, 'active' => 1])->orderBy('id', 'desc')->get();

        $page_heading = "Yatchs";

        $isAdmin = $type === 'admin' ? true : false;


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }

        // Retrieve all yachts belonging to the logged-in user
        $query = Yatch::with(['yatchType', 'user.vendor_details'])->orderBy('id', 'desc');

        // if !isAdmin or the !$user_id is not all then add the user_id
        if (!isAdmin() || $user_id !== 'all') {

            $iUserId = $isAdmin ? $user_id : Auth::id();

            $query->where('user_id', $iUserId);
        }

        if($name){
            $query->where('name', 'like', '%' . $name . '%');
        }

        if($captain_name){
            $query->where('captain_name', 'like', '%' . $captain_name . '%');
        }

        if($capacity){
            $query->where('capacity', $capacity);
        }

        if($vendor_sel){
            $query->where('user_id', $vendor_sel);
        }

        if($yatch_type){
            $query->where('type',$yatch_type);
        }

        if($year_refit){
            $query->where('year_refit' , $year_refit);
        }

        if($active === 'yes' || $active === 'no'){
            $query->where('active', $active === 'yes' ? 1 : 0);
        }

        if($show_in_special_yatches === 'yes' || $show_in_special_yatches === 'no'){
            $query->where('show_in_special_yatches',$show_in_special_yatches === 'yes' ? 1 : 0);
        }

        if($size_ft2){
            $query->where('size_ft2',$size_ft2);
        }

        if($size_m2){
            $query->where('size_m2',$size_m2);
        }

        if($facilities){
            $query->whereHas('facilities', function($q) use ($facilities){
                $q->where('facility_id', $facilities);
            });
        }

        $yachts = $query->paginate(10);

        $type = $type;

        // Calculate completion percentage for each yacht
        $yachts->getCollection()->transform(function ($yacht) {
            $required_fields = ['user_id', 'name', 'capacity', 'size_m2', 'size_ft2', 'rules'];
            $filled_fields = 0;

            // Check if required fields are filled
            foreach ($required_fields as $field) {
                if ($field === 'size_m2' || $field === 'size_ft2') {
                    if ($yacht->size_m2 || $yacht->size_ft2) {
                        $filled_fields++;
                    }
                } else {
                    if ($yacht->{$field} && !empty($yacht->{$field})) {
                        $filled_fields++;
                    }
                }
            }

            // Adjust completion based on 'active' column
            if ($yacht->active == 1) {
                $filled_fields++;  // Increase if 'active' is 1
            } else {
                $filled_fields--;  // Decrease if 'active' is 0
            }

            // Check if normal rates exist and adjust completion percentage
            if ($yacht->normal_rates && $yacht->normal_rates->isNotEmpty()) {
                $filled_fields++;  // Increase if normal rates exist
            } else {
                $filled_fields--;  // Decrease if no normal rates exist
            }

            // Calculate percentage based on filled fields
            $total_fields = count($required_fields) + 2; // +1 for the 'active' field and +1 for the 'normal_rates' field
            $yacht->completion_percentage = max(($filled_fields / $total_fields) * 100, 0); // Ensure it doesn't go below 0%

            return $yacht;
        });

        // Pass the yachts data to the view
        return view('vendor.yatchs.list', compact('page_heading', 'yachts', 'isAdmin', 'type', 'user_id', 'vendor_sel' , 'name' , 'capacity' , 'size_m2' , 'size_ft2' , 'facilities' , 'captain_name' , 'yatch_type', 'year_refit' , 'active', 'show_in_special_yatches' , 'facilities_master','vendors','yacht_types_master' ));
    }

    public function yatch_schedules()
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yatch Schedules";
        $type = "";

        // Pass the yachts data to the view
        return view('vendor.yatchs.yatch_schedules', compact('page_heading', 'type'));
    }

    public function yatch_rates()
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yatch Rates";
        $type = "";

        // Pass the yachts data to the view
        return view('vendor.yatchs.yatch_rates', compact('page_heading', 'type'));
    }

    public function yatch_features()
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yatch Features";
        $type = "";

        // Pass the yachts data to the view
        return view('vendor.yatchs.yatch_features', compact('page_heading', 'type'));
    }

    public function yatch_offers()
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Yatch Offers";
        $type = "";

        // Pass the yachts data to the view
        return view('vendor.yatchs.yatch_offers', compact('page_heading', 'type'));
    }

    public function yatch_offers_create()
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Create Offer";
        $type = "";

        // Pass the yachts data to the view
        return view('vendor.yatchs.yatch_offers_create', compact('page_heading', 'type'));
    }



    public function create($type, $vendor_user_id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($vendor_user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        $page_heading = "Add Yatch";
        $id = "";
        $name = "";
        $capacity = "";
        $size_m2 = "";
        $size_ft2 = "";
        $rules = "";
        $images = [];
        $facilities = [];
        $user_id = $vendor_user_id;
        $yatch_type = "";
        $location_name = "";
        $lattitude = "";
        $longitude = "";
        $document = "";
        $captain_name = "";
        $captain_dial_code = "";
        $captain_phone = "";
        $year_refit = "";
        $active = "1";
        $show_in_special_yatches = "";
        // Get countries using model object not db object
        $countries = CountryModel::all();

        // Get the facilities using the model object
        $facilities_master = Facility::all();

        //Vendors of yatch
        $vendors =  $type == 'admin' ?  VendorUserDetail::all() : [];

        $yacht_types_master = YachtType::where(['deleted' => 0, 'active' => 1])->orderBy('id', 'desc')->get();

        return view('vendor.yatchs.create', compact('page_heading', 'id', 'name', 'year_refit', 'capacity', 'size_m2', 'size_ft2', 'rules', 'images', 'user_id', 'type', 'yatch_type', 'location_name', 'lattitude','show_in_special_yatches', 'longitude', 'document', 'captain_name', 'captain_dial_code', 'captain_phone', 'countries', 'facilities', 'facilities_master', 'yacht_types_master', 'active','vendors'));
    }


    public function edit($type, $user_id, $yatchId)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // get the yatch by the id
        $yatch = Yatch::find(['user_id' => $user_id, 'id' => $yatchId])->first();

        // Extract the ids
        $yatch->facilities = $yatch->facilities->pluck('id')->toArray();


        $page_heading = "Edit Yatch";
        $id = $yatch->id;
        $name = $yatch->name;
        $capacity = $yatch->capacity;
        $size_m2 = $yatch->size_m2;
        $size_ft2 = $yatch->size_ft2;
        $rules =  $yatch->rules;
        $images = $yatch->photos;
        $facilities = $yatch->facilities;
        $yatch_type = $yatch->type;
        $location_name = $yatch->location;
        $lattitude = $yatch->latitude;
        $longitude = $yatch->longitude;
        $document = $yatch->document;
        $captain_name = $yatch->captain_name;
        $captain_dial_code = $yatch->captain_dial_code;
        $captain_phone =  $yatch->captain_phone;
        $active = $yatch->active;
        $year_refit = $yatch->year_refit;
        $show_in_special_yatches = $yatch->show_in_special_yatches??0;

        // Get countries using model object not db object
        $countries = CountryModel::all();

        // Get the facilities using the model object
        $facilities_master = Facility::all();

        $yacht_types_master = YachtType::all();

        //Vendors of yatch
        $vendors =  $type == 'admin' ?  VendorUserDetail::all() : [];

        return view('vendor.yatchs.create', compact('page_heading', 'id','show_in_special_yatches', 'name', 'year_refit', 'capacity', 'size_m2', 'size_ft2', 'rules', 'images', 'user_id', 'type', 'yatch_type', 'location_name', 'lattitude', 'longitude', 'document', 'captain_name', 'captain_dial_code', 'captain_phone', 'countries', 'facilities', 'facilities_master',  'yacht_types_master', 'active','vendors'));
    }


    public function store(Request $request)
    {

        try {



            $status = "0";
            $message = "";
            $o_data = [];
            $errors = [];
            $redirectUrl = '';

            $returnResponse = function ($status, $message, $errors = [], $data = null) {
                return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
            };

            $validator = Validator::make($request->all(), [
                'name' => 'required',
                'capacity' => 'required',
                'size_m2' => 'required',
                'size_ft2' => 'required',
                'rules' => 'required',
                'yatch_type' => 'required',
                'location_name' => 'required',
                'location' => 'required',
                'captain_name' => 'required',
                'captain_dial_code' => 'required',
                'captain_phone' => 'required',
                'facilities' => 'required|array',
            ]);


            // if the request is not valid then return the error response
            if ($validator->fails()) {
                $status = "0";
                $message = "Validation error occurred";
                $errors = $validator->messages();
                return $returnResponse($status, $message, $errors);
            }


            // If user is not logged in then return error
            if (!Auth::check()) {
                $status = "0";
                $message = "Unauthorized access";
                return $returnResponse($status, $message);
            }

            // If user_id is not provided then get the logged-in user's id
            $userId = $request->user_id ? $request->user_id : Auth::id();

            // if the supplied request user_id is not the same as the logged-in user's id then check if the logged-in user is an admin
            if ($userId != auth()->id()) {
                $isAdmin = Auth::user()->user_type_id === 1;
                if (!$isAdmin) {
                    $status = "0";
                    $message = "Unauthorized access";
                    return $returnResponse($status, $message);
                }
            }

            if ($request->id) {
                // Update existing yacht
                $yatch = Yatch::where('user_id', $userId)->find($request->id);
                if (!$yatch) {
                    $status = "0";
                    $message = "Yacht not found";
                    return $returnResponse($status, $message);
                }
            } else {
                // Create new yacht
                $yatch = new Yatch;
                $yatch->user_id = $userId;
            }

            // Start the transaction
            DB::beginTransaction();


            // Extract the long and lat from the location
            $lat = "";
            $long = "";
            if ($request->location) {
                $location = explode(",", $request->location);
                $lat = $location[0];
                $long = $location[1];
            }

            // Set the attributes
            $yatch->name = $request->name;
            $yatch->capacity = $request->capacity;
            $yatch->size = 0;
            $yatch->size_m2 = $request->size_m2;
            $yatch->size_ft2 = $request->size_ft2;
            $yatch->rules = $request->rules;
            $yatch->type = $request->yatch_type;
            $yatch->location = $request->location_name;
            $yatch->latitude = $lat;
            $yatch->longitude = $long;
            $yatch->captain_name = $request->captain_name;
            $yatch->captain_dial_code = $request->captain_dial_code;
            $yatch->captain_phone = $request->captain_phone;
            $yatch->year_refit = $request->year_refit ?? "";
            $yatch->active = 0;
            $yatch->show_in_special_yatches = $request->show_in_special_yatches??0;


            if ($request->hasFile('document')) {

                // upload the document
                $response = single_image_upload($request->file('document'), 'yatch', 'image');

                if ($response['status']) {
                    $yatch->document = $response['link'];
                } else {

                    // return error response using returnResponse
                    return $returnResponse("0", "Error while uploading the document", $response['errors']);
                }
            }

            // Save the yacht to the database
            $yatch->save();


            // Sync the facilities
            $yatch->facilities()->sync($request->facilities);


            // Process and store images
            if ($request->hasFile('images')) {
                $uploadedImagesCount = $yatch->photos()->count();
                $maxImages = 5;

                foreach ($request->file('images') as $photo) {
                    if ($uploadedImagesCount < $maxImages) {
                        $response = single_image_upload($photo, 'yatch', 'image');
                        if ($response['status']) {
                            $yatch->photos()->create(['filename' => $response['link']]);
                            $uploadedImagesCount++;
                        }
                    } else {
                        break;
                    }
                }
            }

            $status = "1";
            $message = "Yacht " . ($request->id ? "updated" : "added") . " successfully";
            $o_data['id'] = $yatch->id;


            // Commit the transaction
            DB::commit();

            return $returnResponse($status, $message, $o_data);
        } catch (Exception $e) {
            Db::rollBack();

            return response()->error("Some Error accured", $e->getMessage());
        }
    }


    // Function to change the active status of the vendor
    public function change_status(Request $request, $type, $user_id)
    {

        if ($user_id != auth()->id()) {
            $isAdmin = Auth::user()->user_type_id === 1;
            if (!$isAdmin) {
                $status = "0";
                $message = "Unauthorized access";
                return  json_encode(['status' => '0', 'message' => $message]);
            }
        }

        $status = "0";
        $message = "";
        if (Yatch::where('id', $request->id)->where('user_id', $user_id)->update(['active' => $request->status])) {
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


    public function delete_image(Request $request)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'imageId' => 'required',
            'yatchId' => 'required',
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

            $yatch = Yatch::where('id', $request->yatchId)
                ->where('user_id', $userId)
                ->first();

            $photo = $yatch->photos()->find($request->imageId);

            if ($photo) {
                $photo->delete();
                $status = "1";
                $message = "Image deleted successfully";
            } else {
                $status = "0";
                $message = "Image not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
    }



    public function delete_document(Request $request)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'user_id' => 'required',
            'yatchId' => 'required',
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

            $status = Yatch::where('id', $request->yatchId)->where('user_id', $userId)->update(['document' => null]);

            if ($status) {
                $status = "1";
                $message = "Document deleted successfully";
            } else {
                $status = "0";
                $message = "Document not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
    }


    private function setPhotosFullUrl($yatch)
    {

        if (!$yatch) {
            return $yatch;
        }

        // If $yatch is a paginated result, apply transformation to each item
        if ($yatch instanceof \Illuminate\Pagination\LengthAwarePaginator) {
            $yatch->getCollection()->transform(function ($item) {
                if ($item->photos) {
                    $item->photos->transform(function ($photo) {
                        $photo->filename = get_uploaded_image_url($photo->filename, 'yatch');
                        return $photo;
                    });
                }
                return $item;
            });
        } else { // If $yatch is a single instance
            if ($yatch->photos) {
                $yatch->photos->transform(function ($photo) {
                    $photo->filename = get_uploaded_image_url($photo->filename, 'yatch');
                    return $photo;
                });
            }
        }

        return $yatch;
    }


    // Delete a yatch it should be a soft delete and return a json response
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

            $yatch = Yatch::where('id', $request->itemId)
                ->where('user_id', $userId)
                ->first();

            if ($yatch) {
                $yatch->delete();
                $status = "1";
                $message = "Yatch deleted successfully";
            } else {
                $status = "0";
                $message = "Yatch not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
    }


    // Api get all yachts
    public function apiGetAllYachts(Request $request)
    {

        $limit = $request->limit ? $request->limit : 10;

        $query = Yatch::with('photos', 'facilities', 'yatchType')->orderBy('id','desc');

        $query->withCount('packages');

        // if current user is vendor then get the yacht by the user id
        if (Auth::check() && Auth::user()->user_type_id === 3) {
            $query->where('user_id', Auth::id());
        }


        $yachts = $query->paginate($limit);


        // If the user is a vendor, make hidden fields visible
        if (Auth::check() && Auth::user()->user_type_id === 3) {
            $yachts->getCollection()->transform(function ($yacht) {
                return $yacht->makeVisible(['document', 'document_url']);
            });
        }


        $yachts = convert_all_elements_to_string($yachts->toArray());

        return response()->success("Yachts retrieved successfully", $yachts);
    }


    // Api get yacht by by id
    public function apiGetYachtById(Request $request)
    {

        // validate id
        $validator = Validator::make($request->all(), [
            'id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->error("Validation error occured", $validator->messages());
        }

        $id = $request->id;

        // get all columns except the document
        $query = Yatch::where('id', $id)->with('photos', 'facilities', 'yatchType');

        // if current user is vendor then get the yacht by the user id
        if (Auth::check() && Auth::user()->user_type_id === 3) {
            $query->where('user_id', Auth::id());
        }

        $yacht = $query->first();

        if ($yacht) {

            $yacht = convert_all_elements_to_string($yacht->toArray());

            return response()->success("Yacht retrieved successfully", $yacht);
        } else {

            return response()->error("Yacht not found");
        }
    }


    // Api to createupdate the yacht using the store function
    public function apiCreateUpdateYacht(Request $request)
    {

        $request->merge(['user_id' => Auth::id()]);

        return $this->store($request);
    }


    public function apiDeleteYachtImage(Request $request)
    {

        // Merge the user_id into the request
        $request->merge(['user_id' => Auth::id()]);


        return $this->delete_image($request);
    }


    public function apiDeleteYachtDocument(Request $request)
    {

        // Merge the user_id into the request
        $request->merge(['user_id' => Auth::id()]);

        return $this->delete_document($request);
    }


    public function apiUpdateFacilities(Request $request)
    {

        try {

            $user_id = Auth::id();

            // facilities array numbers required
            $validator = Validator::make($request->all(), [
                //'facilities' => 'required|array',
                'yatchId' => 'required'
            ]);

            if ($validator->fails()) {
                return response()->error("Validation error occured", $validator->messages());
            }

            $yatch = Yatch::where('id', $request->yatchId)->where('user_id', $user_id)->first();

            if (!$yatch) {
                return response()->error("Yatch not found");
            }

            $yatch->facilities()->sync($request->facilities);

            return response()->success("Facilities updated successfully");
        } catch (\Throwable $th) {

            return response()->error("Some Error accured", $th->getMessage());
        }
    }


    public function apiChangeYachtStatus(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'active' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->error("Validation error occured", $validator->messages());
        }

        $user_id = Auth::id();

        $request->merge(['status' => $request->active]);

        return $this->change_status($request, 'vendor', $user_id);
    }

    public function get_facilities(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;

            $list = Facility::select(['*'])->selectRaw("(select count(id) from yacht_attach_facilities where facility_id=facilities.id and yacht_id=".$yatch_id.") as is_selected")->orderBy('name','asc')->get();
            if($list->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }else{
                $message = "no data to list";
            }

        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }


    public function create_package(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required',
            'category_id'=>'required',
            'package_name'=>'required',
            'price'=>'required',
            'offer_price'=>'required',
            'duration'=>'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $yatch_id = $request->yatch_id;
            $category_id = $request->category_id;
            $package_name = $request->package_name;
            $short_description = $request->short_description;
            $price = $request->price;
            $offer_price = $request->offer_price;
            $pick_up_location = $request->pickup_location;
            $lattiude = $request->lattiude;
            $longitude = $request->longitude;
            $what_inculde = $request->what_inculde;
            $package_details = $request->package_details;

            if($request->package_id > 0){
                $item = VendorPackage::find($request->package_id);
                $item->updated_at = gmdate('Y-m-d H:i:s');
            }else{
                $item = new VendorPackage();
                $item->created_at = gmdate('Y-m-d H:i:s');
                $item->yatch_id   = $yatch_id;
                $item->user_id    = $user_id;
            }
            $item->name     = $package_name;
            $item->price    = $price;
            $item->offer_price = $offer_price;
            $item->location = $pick_up_location;
            $item->lattitude = $lattiude;
            $item->longitude = $longitude;
            $item->what_includes = $what_inculde;
            $item->package_details = $package_details;
            $item->sub_title = $short_description;
            $item->duration = $request->duration;
            $item->active = 0;
            $item->is_draft = 1;
            $item->save();
            if($item->id){
                VendorPackageCategories::where(['vendor_package_id'=>$item->id])->delete();
                $cat = new VendorPackageCategories();
                $cat->vendor_package_id = $item->id;
                $cat->category_id = $category_id;
                $cat->save();
                $status = "1";
                $data = VendorPackage::with(['categories','videos','images','products.product','ad_ons','ad_ons.addon','facilities'])->where(['id'=>$item->id])->get()->first();
                $message = "basic details updated";
                $o_data = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "faild to create package";
            }

        }

        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }


    public function update_package_medias(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'package_id' => 'required',
            'images.*'    => function ($attribute, $value, $fail) {
                $is_image = Validator::make(
                    ['upload' => $value],
                    ['upload' => 'image']
                )->passes();



                if (!$is_image) {
                    $fail(':attribute must be image.');
                }



                if ($is_image) {
                    $validator = Validator::make(
                        ['image' => $value],
                        ['image' => "max:1024"]
                    );
                    if ($validator->fails()) {
                        $fail(":attribute must be one megabyte or less.");
                    }
                }
            },
            'videos.*'    => function ($attribute, $value, $fail) {

                $is_video = Validator::make(
                    ['upload' => $value],
                    ['upload' => 'mimetypes:video/avi,video/mpeg,video/quicktime,video/mp4']
                )->passes();

                if (!$is_video ) {
                    $fail(':attribute must be  video.');
                }

                if ($is_video) {
                    $validator = Validator::make(
                        ['video' => $value],
                        ['video' => "max:102400"]
                    );
                    if ($validator->fails()) {
                        $fail(":attribute must be 10 megabytes or less.");
                    }
                }


            }
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $package_id = $request->package_id;
            $images = [];
            if($request->hasfile('images')) {
                foreach($request->file('images') as $file)
                {
                    $file_name2 = time().uniqid().".".$file->getClientOriginalExtension();
                    $file->storeAs(config('global.package_image_upload_dir'),$file_name2,config('global.upload_bucket'));
                    $images[] = $file_name2;
                }
            }

            $videos = [];
            if($request->hasfile('videos')) {
                foreach($request->file('videos') as $file)
                {
                    $file_name3 = time().uniqid().".".$file->getClientOriginalExtension();
                    $file->storeAs(config('global.package_image_upload_dir'),$file_name3,config('global.upload_bucket'));
                    $videos[] = $file_name3;
                }
            }

            foreach($images as $image){
                $imageItem = new PackageMedia();
                $imageItem->filename = $image;
                $imageItem->vendor_package_id= $package_id;
                $imageItem->file_type = 'image';
                $imageItem->created_at = gmdate('Y-m-d H:i:s');
                $imageItem->updated_at = gmdate('Y-m-d H:i:s');
                $imageItem->save();
            }

            foreach($videos as $image){
                $imageItem = new PackageMedia();
                $imageItem->filename = $image;
                $imageItem->vendor_package_id= $package_id;
                $imageItem->file_type = 'video';
                $imageItem->created_at = gmdate('Y-m-d H:i:s');
                $imageItem->updated_at = gmdate('Y-m-d H:i:s');
                $imageItem->save();
            }

            $status = "1";
            $message = "medias updated successfully";
            $data = VendorPackage::with(['categories','videos','images','products.product','ad_ons','ad_ons.addon','facilities'])->where(['id'=>$package_id])->get()->first();
            $o_data = convert_all_elements_to_string($data->toArray());

        }

        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function remove_media(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            PackageMedia::where(['id'=>$request->id])->delete();
            $status = "1";
            $message = "Media removed successfully";
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }


    public function get_package_categories(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            //'yatch_id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $categories = ProductCategory::orderBy('sort_order', 'asc')->where(['user_id' => $user_id, 'active' => 1])->get();
            if($categories->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($categories->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function search_products(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            //'category_id' => 'numeric',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $category_id = $request->category_id;
            $search_text = $request->search_text;
            $page = $request->page??1;
            $limit= $request->limit??10;
            $offset = ($page - 1) * $limit;
            $list = Product::where(['user_id'=>$user_id,'active'=>1]);
            if($category_id){
                $list = $list->where(['category_id'=>$category_id]);
            }
            if($search_text != ''){
                $list = $list->whereRaw("name ilike '%".strtolower($search_text)."%'");
            }
            $list  = $list->get();
            if($list->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function get_addon_categories(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            //'yatch_id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $categories = AddonCategories::with(['child'=>function($q){
                $q->select('id','name','parent_id');
            }])->select('id', 'name','parent_id')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get();
            if($categories->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($categories->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function search_addons(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            //'category_id' => 'numeric',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $category_id = $request->category_id;
            $search_text = $request->search_text;
            $page = $request->page??1;
            $limit= $request->limit??10;
            $offset = ($page - 1) * $limit;
            $list = VendorAddon::where(['user_id'=>$user_id]);
            if($category_id){
                $list = $list->whereRaw('? = ANY(string_to_array(category_ids, \',\'))', [$category_id]);
            }
            if($search_text != ''){
                $list = $list->whereRaw("name ilike '%".strtolower($search_text)."%'");
            }
            $list  = $list->get();
            if($list->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function update_product_addon(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'package_id' => 'numeric',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //PackageProduct
            //VendorPackageAddons
            $user_id =  Auth::id();
            $package_id = $request->package_id;
            $package = VendorPackage::find($package_id);
            if($package){
                $package->active= 0;
                $package->save();
                $products =  $request->product;
                if($products){
                    foreach($products as $p=>$v){
                        $check=PackageProduct::where(['package_id'=>$package_id,'product_id'=>$p])->get();
                        if($check->count() > 0){
                            $item=  PackageProduct::find($check->first()->id);
                        }else{
                            $item= new PackageProduct();
                        }

                        $item->package_id = $package_id;
                        $item->product_id = $p;
                        $item->included = $v??0;
                        $item->save();
                    }
                }else{
                    PackageProduct::where(['package_id'=>$package_id])->delete();
                }

                $addons = $request->addon;
                $addons = explode(",",$addons);
                $addons = array_filter($addons);
                if(empty($addons)){
                    VendorPackageAddons::where(['vendor_package_id'=>$package_id])->delete();
                }else{
                    foreach($addons as $k){
                        if($k){
                            $check=VendorPackageAddons::where(['vendor_package_id'=>$package_id,'addon_id'=>$k])->get();
                            if($check->count() > 0){
                                $pck=  VendorPackageAddons::find($check->first()->id);
                            }else{
                                $pck= new VendorPackageAddons();
                            }

                            $pck->vendor_package_id = $package_id;
                            $pck->addon_id = $k;
                            $pck->save();
                        }
                    }
                }
                $status = "1";
                $message = "product and addons updated successfully";
                $data = VendorPackage::with(['categories','videos','images','products.product','ad_ons','ad_ons.addon','facilities'])->where(['id'=>$package_id])->get()->first();
                $o_data = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "invalid packageid passed";
            }

        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function update_package_facility(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'package_id' => 'numeric',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //PackageProduct
            //VendorPackageAddons
            $user_id =  Auth::id();
            $package_id = $request->package_id;
            $package = VendorPackage::find($package_id);
            if($package){
                $package->active= 0;
                $package->save();
                $addons = $request->facilities;
                $addons = explode(",",$addons);
                VendorPackageFacilities::where(['vendor_package_id'=>$package_id])->delete();
                foreach($addons as $k){
                    if($k){
                        $pck = new VendorPackageFacilities();
                        $pck->vendor_package_id = $package_id;
                        $pck->facility_id = $k;
                        $pck->save();
                    }
                }
                $status = "1";
                $message = "package Facility updated successfully";
                $data = VendorPackage::with(['categories','videos','images','products.product','ad_ons','ad_ons.addon','ad_ons.addon','facilities'])->where(['id'=>$package_id])->get()->first();
                $o_data = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "invalid packageid passed";
            }

        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function remove_product(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            PackageProduct::where(['id'=>$request->id])->delete();
            $status = "1";
            $message = "product removed successfully";
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function remove_addon(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            VendorPackageAddons::where(['id'=>$request->id])->delete();
            $status = "1";
            $message = "addon removed successfully";
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function get_overview(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'package_id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $data = VendorPackage::with(['categories','videos','images','products.product','ad_ons','ad_ons.addon','facilities'])->where(['id'=>$request->package_id])->get()->first();
            if($data){
                $status = "1";
                $o_data = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "invalid package id";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function complete_data(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'package_id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $item= VendorPackage::find($request->package_id);
            $item->is_draft = 0;
            $item->updated_at = gmdate('Y-m-d H:i:s');
            $item->save();
            $data = VendorPackage::with(['categories','videos','images','products','products.product','ad_ons','ad_ons.addon','facilities'])->where(['id'=>$request->package_id])->get()->first();
            if($data){

                $status = "1";
                $message = "package made active for review";
                $o_data = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "invalid package id";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function packages_list(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;
            $data = VendorPackage::with(['categories','videos','images','products','products.product','ad_ons','ad_ons.addon','facilities'])->where(['user_id'=>$user_id]);
            if($request->yatch_id){
                $data= $data->where(['yatch_id'=>$request->yatch_id]);
            }
            $data= $data->orderBy('id','desc')->take($limit)->skip($offset)->get();
            if($data){
                $status = "1";
                $o_data['list'] = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "no data to list";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function toggle_publish(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'package_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $data = VendorPackage::where(['id'=>$request->package_id])->get();
            if($data){
                $data = $data->first();
                $status = "1";
                $pub = 1;
                if($data->is_published  == 1){
                    $pub = 0;
                }
                VendorPackage::where(['id'=>$request->package_id])->update(['is_published'=>$pub]);
                if($pub == 0){
                    $message = "package unpublished successfully";
                }else{
                    $message = "package published successfully";
                }

            }else{
                $message = "invalid package id passed";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function delete_package(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'package_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;
            $data = VendorPackage::where(['id'=>$request->package_id])->get();
            if($data){
                $status = "1";
                VendorPackage::where(['id'=>$request->package_id])->delete();
                $message = "package deleted successfully";
            }else{
                $message = "invalid package id passed";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function add_product_categories(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];
        $rules = [
            'name' => 'required',
            'status'=>'required',
            'image'=>'mimes:jpg,png,jpeg'

        ];
        if(!$request->id){
            $rules['image'] = 'required|mimes:jpg,png,jpeg';
        }
        if($request->is_remarks == 1){
            $rules['remarks_title'] = 'required';
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id =  Auth::id();
            if($request->id > 0){
                $item=ProductCategory::find($request->id);
            }else{
                $item = new ProductCategory();
                $item->created_at = gmdate('Y-m-d H:i:s');
                $item->user_id = $user_id;
            }
            $item->name = $request->name;
            $item->active = ($request->status==0)?0:1;
            $item->is_remarks = $request->is_remarks??0;
            $item->remarks_title = $request->remarks_title;
            if ($request->hasFile('image')) {
                $response = image_upload($request, 'product_category', 'image');
                if ($response['status']) {
                    $item->image = $response['link'];
                }
            }
            $item->updated_at = gmdate('Y-m-d H:i:s');
            $item->save();
            $status = "1";
            if($request->id > 0){
                $message = "Category updated successfully";
            }else{
                $message = "Category added successfully";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function get_my_product_categories(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            //'yatch_id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page -1 ) * $limit;
            $categories = ProductCategory::orderBy('id', 'desc')->where(['user_id' => $user_id])->take($limit)->skip($offset)->get();
            if($categories->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($categories->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function delete_product_categories(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];
        $rules = [
            'id' => 'required'

        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id =  Auth::id();
            $check = ProductCategory::where(['id'=>$request->id])->get();
            if($check->count() > 0){
                ProductCategory::where(['id'=>$request->id])->delete();
                $status = "1";
                $message = "category deleted successfully";
            }else{
                $message = "invalid request id passed";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function add_product(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];
        $rules = [
            'name' => 'required',
            'category_id'=>'required',
            'image'=>'mimes:jpg,png,jpeg',
            'price'=>'required'

        ];
        if(!$request->id){
            $rules['image'] = 'required|mimes:jpg,png,jpeg';
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id =  Auth::id();
            $check= Product::where(['name'=>$request->name])->where('id','!=',$request->id)->get();
            if($check->count() > 0){
                $message = "Product already added";
            }else{
                    if($request->id > 0){
                    $item=Product::find($request->id);
                }else{
                    $item = new Product();
                    $item->created_at = gmdate('Y-m-d H:i:s');
                    $item->user_id = $user_id;
                }
                $item->name = $request->name;
                $item->active = 1;
                $item->price = $request->price;
                $item->category_id = $request->category_id;
                $item->description=$request->description;
                if ($request->hasFile('image')) {
                    $response = image_upload($request, 'products', 'image');
                    if ($response['status']) {
                        $item->image = $response['link'];
                    }
                }
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
                $status = "1";
                if($request->id > 0){
                    $message = "Product updated successfully";
                }else{
                    $message = "Product added successfully";
                }

            }



        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function get_my_products(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            //'yatch_id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page -1 ) * $limit;
            $categories = Product::with('category')->orderBy('id', 'desc')->where(['user_id' => $user_id]);
            if($request->search_text){
                $categories = $categories->whereRaw("Lower(name) ilike '%".strtolower($request->search_text)."%'");
            }
            $categories = $categories->take($limit)->skip($offset)->get();
            if($categories->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($categories->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }else{
                $o_data['list'] = [];
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function delete_product(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];
        $rules = [
            'id' => 'required'

        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id =  Auth::id();
            $check = Product::where(['id'=>$request->id])->get();
            if($check->count() > 0){
                $test = PackageProduct::where(['product_id'=>$request->id])->get();
                if($test->count() > 0){
                    $message = "please remove this product from associated pakcages first";
                }else{
                    Product::where(['id'=>$request->id])->delete();
                    $status = "1";
                    $message = "product deleted successfully";
                }
            }else{
                $message = "invalid request id passed";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function add_addon_product(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];
        $rules = [
            'name' => 'required',
            'category_id'=>'required',
            'image'=>'mimes:jpg,png,jpeg',
            'price'=>'required'

        ];
        if(!$request->id){
            $rules['image'] = 'required|mimes:jpg,png,jpeg';
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id =  Auth::id();
            $check= VendorAddon::where(['name'=>$request->name])->where('id','!=',$request->id)->get();
            if($check->count() > 0){
                $message = "Product already added";
            }else{
                    if($request->id > 0){
                    $item=VendorAddon::find($request->id);
                }else{
                    $item = new VendorAddon();
                    $item->created_at = gmdate('Y-m-d H:i:s');
                    $item->user_id = $user_id;
                }
                $item->name = $request->name;
                //$item->active = 1;
                $item->price = $request->price;
                $item->category_ids = $request->category_id;
                $item->extra_info=$request->description;
                if ($request->hasFile('image')) {
                    $response = image_upload($request, 'addons', 'image');
                    if ($response['status']) {
                        $item->image = $response['link'];
                    }
                }
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
                $status = "1";
                if($request->id > 0){
                    $message = "Product updated successfully";
                }else{
                    $message = "Product added successfully";
                }

            }



        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function get_my_addon_products(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];

        $validator = Validator::make($request->all(), [
            //'yatch_id' => 'required',

        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            //VendorPackage
            $user_id =  Auth::id();
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page -1 ) * $limit;
            $categories = VendorAddon::orderBy('id', 'desc')->where(['user_id' => $user_id]);
            if($request->search_text){
                $categories = $categories->whereRaw("Lower(name) ilike '%".strtolower($request->search_text)."%'");
            }
            $categories = $categories->take($limit)->skip($offset)->get();
            if($categories->count() > 0){
                foreach($categories as $k=>$v){
                    $categories[$k]->category_list = $v->categories(explode(",",$v->category_ids));
                }
                $o_data['list'] = convert_all_elements_to_string($categories->toArray());
                $status = "1";
                $message = "data fetched successfully";
            }else{
                $o_data['list'] = [];
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function delete_addon_product(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];
        $rules = [
            'id' => 'required'

        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id =  Auth::id();
            $check = VendorAddon::where(['id'=>$request->id])->get();
            if($check->count() > 0){
                $check=VendorPackageAddons::where(['addon_id'=>$request->id])->get();
                if($check->count() > 0){
                    $message = "Please remove this product from package before deleting";
                }else{
                    VendorAddon::where(['id'=>$request->id])->delete();
                    $status = "1";
                    $message = "product deleted successfully";
                }
            }else{
                $message = "invalid request id passed";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function packages_yatch_list(Request $request)
{
    $status = "1";
    $message = "";
    $o_data = [];
    $errors = [];

    $validator = Validator::make($request->all(), [
        'access_token' => 'required',
    ]);

    if ($validator->fails()) {
        $status = "0";
        $message = "Kindly fill all the required fields";
        $errors = $validator->messages();
    } else {
        $user_id = Auth::id();
        $page = $request->page ?? 1;
        $limit = $request->limit ?? 10;
        $offset = ($page - 1) * $limit;
        $search_text = $request->search_text;

        // Fetch Yatch and VendorPackage entries
        $packages = VendorPackage::with(['images:id,vendor_package_id,filename', 'facilities'])
                                  ->orderBy('created_at', 'desc')
                                  ->where('is_published', 1)
                                  ->where(['user_id'=>$user_id])
                                  ->select(['id','name','user_id','price','offer_price','yatch_id','what_includes']);
        if($search_text){
            $packages = $packages->whereRaw("name ilike '%".strtolower($search_text)."%'");
        }
        $packages = $packages->get()
                        ->map(function($item) {
                            $item->capacity="";
                            $item->size_m2 = '';
                            $item->size_ft2 = '';
                            $item->type = 'package';
                            $item->package_id = (string)$item->id;
                            $item->photos = [];
                            return $item;
                        });

        $yatches = Yatch::with(['photos:id,yatch_id,filename', 'rates'])
        ->where('active', 1)
        ->whereHas('normal_rates')
        ->where(['user_id' => $user_id])
        ->orderBy('created_at', 'desc')
        ->select(['id', 'name', 'user_id', 'capacity', 'size_m2', 'size_ft2']);

        if($search_text){
            $yatches = $yatches->whereRaw("name ilike '%".strtolower($search_text)."%'");
        }
        $yatches = $yatches->get()
                        ->map(function($item) {
                            $item->what_includes = '';
                            $item->price = "0";
                            $item->offer_price = "0";
                            $item->type = 'yatch';
                            $item->yatch_id = (string)$item->id;
                            $item->package_id = "0";
                            $item->images = [];
                            return $item;
                        });

        // Combine and sort the data
        $combinedData = $yatches->concat($packages)->sortByDesc('created_at');

        // Apply pagination to the combined data
        $paginatedData = $combinedData->slice($offset, $limit)->values();

        if ($paginatedData->isNotEmpty()) {
            $status = "1";
            $o_data['list'] = convert_all_elements_to_string($paginatedData->toArray());
            $o_data['total'] = $combinedData->count();
            $o_data['current_page'] = $page;
            $o_data['last_page'] = ceil($combinedData->count() / $limit);
        } else {
            $message = "No data to list";
        }
    }

    return response()->json([
        'status' => (string)$status,
        'message' => $message,
        'data' => (object)$o_data,
        'errors' => (object)$errors
    ]);
}
  private function check_day_exist($yatch_data,$day){
        switch ($day) {
            case 'sun':
                return $yatch_data->is_sunday_available??0;
            case 'mon':
                return $yatch_data->is_monday_available??0;
            case 'tue':
                return $yatch_data->is_tuesday_available??0;
            case 'wed':
                return $yatch_data->is_wednesday_available??0;
            case 'thu':
                return $yatch_data->is_thursday_available??0;
            case 'fri':
                return $yatch_data->is_friday_available??0;
            case 'sat':
                return $yatch_data->is_saturday_available??0;

            default:
                return 0;
        }
    }
  public function get_yatch_day_slots(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required',
            'date' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;

            $yatch_data = Yatch::find($yatch_id);
            $date = $request->date;
            $day = date('D',strtotime($date));
            $is_available = $this->check_day_exist($yatch_data,strtolower($day));
            $o_data['is_available'] = (string)$is_available;
            if($is_available == 1){
                $rate = [];
                if($yatch_data->is_today_overrided == 1){
                    $check_today_rate = TodayRates::whereDate('date','=',$date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_today_rate->count() > 0){
                        $rate =  $check_today_rate->first();
                    }
                }
                if(empty($rate) && $yatch_data->is_special_day_overrided == 1){
                    $check_special_rate = SpecialDayRates::whereDate('date','=',$date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_special_rate->count() > 0){
                        $rate =  $check_special_rate->first();
                    }
                }

                if(empty($rate)){
                    $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                    if($normal_rates->count() > 0){
                        $rate = $normal_rates->first();
                    }
                }
                if(!empty($rate)){
                    if($rate->morning_rate > 0 || $rate->afternoon_rate > 0 || $rate->evening_rate > 0){
                        $bookings = Bookings::whereDate('booking_date','=',date('Y-m-d',strtotime($date)))->whereIn('booking_status',[config('global.order_status_accepted'),config('global.order_completed')])->where(['yatch_id'=>$yatch_id])->get();
                        $slots = YachTimeSchedules::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                        $slot_list = [];
                        if($slots->count() > 0){
                            foreach($slots as $key){
                                $slot_list[]=$key->slot;
                            }
                        }
                        $day_result=[];
                        for($i=0;$i<=23;$i++){
                            $is_available=0;
                            date_default_timezone_set('Asia/Dubai');
                            $selected_slot = date('H:i',strtotime($i.":00"));
                            $selected_slot_to = date('H:i',strtotime(($i + 1).":00"));
                            if( in_array($selected_slot.":00",$slot_list) ){
                                $is_available=1;
                                if(date('Y-m-d',strtotime($date)) == date('Y-m-d')){
                                    if(date('H:i',strtotime(($selected_slot))) < date('H:i')){
                                        $is_available=0;
                                    }
                                }
                                foreach($bookings as $b){
                                    if( date('H:i:s',strtotime($selected_slot)) >= $b->slot_from  && date('H:i:s',strtotime($selected_slot)) < $b->slot_to){
                                        $is_available=0;
                                        continue;
                                    }
                                }
                                $res = [
                                'slot_from' =>  date('H:i',strtotime(($selected_slot))),
                                'slot_to'   => $selected_slot_to,
                                'is_available'=> $is_available
                            ];
        
                            $day_result[] = $res;
                            }
        
                        }
                        $o_data['list'] = convert_all_elements_to_string($day_result);
                        $status = "1";
                        $message = "slots fetched";
                    }else{
                        $message = "No rates added for this date";
                    }
                }else{
                    $message = "No slots available";
                }
            }else{
                $message = "Sorry no slots available for this date";
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function get_yatch_day_to_slots_for_package(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required',
            'date' => 'required',
            'fromSlot' => 'nullable',
            'packageHours' => 'nullable',
            'packageId' => 'nullable'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $fromSlot = $request->fromSlot ?? null;
            $packageHours = $request->packageHours;
            $date = $request->date;
            $day = date('D', strtotime($date));

            $yatch_data = Yatch::find($yatch_id);
            $is_available = $this->check_day_exist($yatch_data, strtolower($day));
            $o_data['is_available'] = (string)$is_available;

            if ($is_available == 1) {
                $bookings = Bookings::whereDate('booking_date', '=', date('Y-m-d', strtotime($date)))
                    ->get();

                $slots = YachTimeSchedules::where(['yatch_id' => $yatch_id, 'day' => strtolower($day)])->get();
                $slot_list = $slots->pluck('slot')->toArray();

                $allSlots = $fromSlot ? $this->filterSlotsFrom($slot_list, $fromSlot) : $slot_list;

                $newAllSlots = $this->prepareNewAllSlots($allSlots, $packageHours, $bookings);

                // Sort the slots by 'slot_from' time
                usort($newAllSlots, function ($a, $b) {
                    return strtotime($a['slot_from']) - strtotime($b['slot_from']);
                });

                $o_data['list'] = convert_all_elements_to_string($newAllSlots);
                $status = "1";
                $message = "Slots fetched successfully";
            } else {
                $message = "Sorry, no slots available for this date";
            }
        }

        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }

    private function filterSlotsFrom(array $slot_list, $fromSlot)
    {
        $allSlots = [];
        $startLoad = false;

        foreach ($slot_list as $slot) {
            if ($startLoad) {
                $allSlots[] = $slot;
            } elseif ($slot === $fromSlot) {
                $startLoad = true;
                $allSlots[] = $slot;
            }
        }

        return $allSlots;
    }

    private function prepareNewAllSlots(array $allSlots, $packageHours, $bookings)
    {
        $newAllSlots = [];
        $minimumTimeDifference = intval($packageHours) * 2;

        foreach ($allSlots as $index => $slot) {
            $slotTo = $allSlots[$index + 1] ?? null;
            $isAvailable = $this->checkSlotAvailability($slot, $slotTo, $bookings);

            if ($isAvailable && (!$packageHours || $this->calculateTimeDifference($slot, $slotTo) >= $minimumTimeDifference)) {
                $newAllSlots[] = [
                    'slot_from' => $slot,
                    'slot_to' => $slotTo,
                    'is_available' => $isAvailable
                ];
            }
        }

        return $newAllSlots;
    }

    // Helper method to check slot availability
    private function checkSlotAvailability($slotFrom, $slotTo, $bookings)
    {
        foreach ($bookings as $booking) {
            if ($slotFrom >= $booking->slot_from && $slotFrom < $booking->slot_to) {
                return false; // Slot is already booked
            }
        }
        return true;
    }

    // Helper method to calculate time difference
    private function calculateTimeDifference($fromSlot, $toSlot)
    {
        $start = strtotime($fromSlot);
        $end = strtotime($toSlot);
        return abs($end - $start) / 60; // Return time difference in minutes
    }


    public function get_yatch_day_to_slots_for_package2(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $isSuccess = true;
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required',
            'date' => 'required',
            'package_id' => 'required',
            'slot_from'=>'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $yatch_id = $request->yatch_id;
            $package_id = $request->package_id;
            $package = VendorPackage::find($package_id);
            $duration = $package->duration??1;
            $slot_from = ($request->slot_from !='')?date('H:i',strtotime($request->slot_from)):0;
            $slot_to = date('H:i', strtotime('+'.$duration.' hours', strtotime($slot_from)));

            $yatch_data = Yatch::find($yatch_id);
            $date = $request->date;
            $day = date('D',strtotime($date));
            $is_available = $this->check_day_exist($yatch_data,strtolower($day));
            $o_data['is_available'] = (string)$is_available;
            if($is_available == 1){
                $bookings = Bookings::whereDate('booking_date','=',date('Y-m-d',strtotime($date)))->whereIn('booking_status',[config('global.order_status_accepted'),config('global.order_completed')])->get();
                $slots = YachTimeSchedules::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                $slot_list = [];
                if($slots->count() > 0){
                    foreach($slots as $key){
                        $slot_list[]=$key->slot;
                    }
                }
                $day_result=[];
                for($i=0;$i<=23;$i++){
                    $is_available=0;
                    date_default_timezone_set('Asia/Dubai');
                    $selected_slot = date('H:i',strtotime($i.":00"));
                    if($selected_slot > $slot_to){
                        $selected_slot_to = date('H:i',strtotime(($i + 1).":00"));
                        if( in_array($selected_slot.":00",$slot_list) ){
                            $is_available=1;
                            if(date('Y-m-d',strtotime($date)) == date('Y-m-d')){
                                if(date('H:i',strtotime(($selected_slot))) < date('H:i')){
                                    $is_available=0;
                                }
                            }
                            foreach($bookings as $b){
                                if( date('H:i:s',strtotime($selected_slot)) >= $b->slot_from  && date('H:i:s',strtotime($selected_slot)) < $b->slot_to){
                                    $is_available=0;
                                    continue;
                                }
                            }
                            $res = [
                            'slot_from' =>  date('H:i',strtotime(($selected_slot))),
                            'slot_to'   => $selected_slot_to,
                            'is_available'=> $is_available
                        ];

                        $day_result[] = $res;
                        }
                    }

                }
                $o_data['list'] = convert_all_elements_to_string($day_result);
                $status = "1";
                $message = "slots fetched";
            }else{
                $message = "Sorry no slots available for this date";
            }
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }


    private function calculatePhaseHours($start_time, $end_time,$morning_start,$morning_end,$afternoon_start,$afternoon_end,$evening_start,$evening_end) {
    // Define the phase boundaries
            $morning_start = new DateTime($morning_start);
            $morning_end = new DateTime($morning_end);
            $afternoon_start = new DateTime($afternoon_start);
            $afternoon_end = new DateTime($afternoon_end);
            $evening_start = new DateTime($evening_start);
            $evening_end = new DateTime($evening_end);

            // Convert input times to DateTime objects
            $start = new DateTime($start_time);
            $end = new DateTime($end_time);

            // Initialize hour counters
            $morning_hours = 0;
            $afternoon_hours = 0;
            $evening_hours = 0;

            // Calculate hours in each phase
            if ($start < $morning_end && $end > $morning_start) {
                $phase_start = max($start, $morning_start);
                $phase_end = min($end, $morning_end);
                $morning_interval = $phase_start->diff($phase_end);
                $morning_hours += $morning_interval->h + ($morning_interval->i / 60);
            }

            if ($start < $afternoon_end && $end > $afternoon_start) {
                $phase_start = max($start, $afternoon_start);
                $phase_end = min($end, $afternoon_end);
                $afternoon_interval = $phase_start->diff($phase_end);
                $afternoon_hours += $afternoon_interval->h + ($afternoon_interval->i / 60);
            }

            if ($start < $evening_end && $end > $evening_start) {
                $phase_start = max($start, $evening_start);
                $phase_end = min($end, $evening_end);
                $evening_interval = $phase_start->diff($phase_end);
                $evening_hours += $evening_interval->h + ($evening_interval->i / 60);
            }

            return [
                'morning_hours' => $morning_hours,
                'afternoon_hours' => $afternoon_hours,
                'evening_hours' => $evening_hours
            ];
        }

  public function get_manul_booking_overview(REQUEST $request){
    $status = "1";
    $message = "";
    $o_data = [];
    $errors = [];

    $sub_total = 0;
    $tax = 0;
    $grand_total = 0;
    $discount = 0;
    $addon_prices = 0;
    $extra_product_prices = 0;
    $package_exttra_hour_price = 0;

    $validator = Validator::make($request->all(), [
        'access_token' => 'required',
        'yatch_id' => 'required'
    ]);

    if ($validator->fails()) {
        $status = "0";
        $message = "Kindly fill all the required fields";
        $errors = $validator->messages();
    } else {
        $coupon_code = $request->coupon_code??'';
        $o_data['coupon_applied_status'] = "0";
        $o_data['coupon_message'] = "";
        $coupon_data = [];
        if($coupon_code !=''){
            $check_coupon = Coupons::where(['coupon_code'=>$coupon_code,'coupon_status'=>1])->whereDate('coupon_end_date','>=',date('Y-m-d'))->whereDate('coupon_start_date','<=',date('Y-m-d'))->get();

            if($check_coupon->count() == 0){
                $status = "4";
                $o_data['coupon_message'] = "invalid coupon code provided";
                $message = "invalid coupon code provided";
            }else{
                $coupon_data = $check_coupon->first();
            }
        }
        $tax_data = Setting::where(['meta_key'=>'tax'])->get()->first();
        $tax_percentage = $tax_data->meta_value;
        $user_id = Auth::id();
        $offer_id = $request->offer_id??0;
        $package_id = $request->package_id;
        $yatch_id = $request->yatch_id;
        $booking_date = ($request->booking_date !='')?date('Y-m-d',strtotime($request->booking_date)):date('Y-m-d');
        $day = date('D',strtotime($booking_date));
        $slot_from = ($request->slot_from !='')?date('H:i',strtotime($request->slot_from)):0;
        $slot_to = ($request->slot_to !='')?date('H:i',strtotime($request->slot_to)):0;
        $extra_products = $request->extra_products??[];
        $addons = $request->addons??[];
        $category_text = $request->category_text??[];
        $o_data['type'] = ($package_id > 0)?'pacakge':'yatch';
        $o_data['package_data'] = (object)[];
        $o_data['yatch_data'] =  (object)[];
        $o_data['booking_date'] = (string)$booking_date;
        $o_data['no_of_adults'] = (string)$request->no_of_adults??1;
        $o_data['no_of_children'] = (string)$request->no_of_children??1;

        if($package_id > 0){
            $pacakge_data = VendorPackage::with(['images:id,vendor_package_id,filename', 'facilities','ad_ons','ad_ons.addon'])
                                  ->orderBy('created_at', 'desc')
                                  ->where(['user_id'=>$user_id])
                                  ->where(['id'=>$package_id])
                                  ->select(['id','name','user_id','price','offer_price','yatch_id','location','lattitude','longitude','duration'])
                                  ->get()
                                  ->map(function($item) use($addons, &$addon_prices){
                                      $item->capacity="";

                                      $item->type = 'package';
                                      $item->package_id = (string)$item->id;
                                      $item->photos = [];
                                      foreach($item->ad_ons as $adk=>$adv){
                                        $item->ad_ons[$adk]->selected_quantity = (string)($addons[$adv->addon_id]??"0");
                                        if(isset($addons[$adv->addon_id]) && $addons[$adv->addon_id] > 0){
                                            $addon_prices+= ($addons[$adv->addon_id] * $adv->addon->price);
                                        }

                                      }

                                      return $item;
                                  });
            if($pacakge_data->count() > 0){
                $package_slot_to = date('H:i', strtotime('+'.$pacakge_data->first()->duration.' hours', strtotime($slot_from)));
                $o_data['package_data'] = convert_all_elements_to_string($pacakge_data->first()->toArray());
                $categories = ProductCategory::whereIn('id',PackageProduct::join('products','products.id','=','package_products.product_id')->where(['package_id'=>$package_id])->select('products.category_id'))->get();
                $o_data['package_data']['categories'] = [];
                if($categories->count() > 0){
                    foreach($categories as $k=> $v){
                        $categories[$k]->added_text = $category_text[$v->id]??'';
                        $prd_list= PackageProduct::with(['product'])->wherehas('product')->join('products','products.id','=','package_products.product_id')->where(['package_id'=>$package_id,'category_id'=>$v->id])->select(['package_products.*'])->get();
                        foreach($prd_list as $pk=>$pv){
                            $prd_list[$pk]->quantity_updated = (string)($extra_products[$pv->product_id]??"0");

                            if($pv->included == 0){
                                if(isset($extra_products[$pv->product_id]) && $extra_products[$pv->product_id] > 0){
                                    $extra_product_prices+= ($extra_products[$pv->product_id] * $pv->product->price);
                                }
                            }
                        }

                        $categories[$k]->product_list = $prd_list->toArray();

                    }
                    $o_data['package_data']['categories'] = convert_all_elements_to_string($categories->toArray());
                }

            }

        }
        $yatch_data = Yatch::with(['photos:id,yatch_id,filename'])
                        ->where('active', 1)
                        ->where(['user_id'=>$user_id])
                        ->where(['id'=>$yatch_id])
                        ->orderBy('created_at', 'desc')
                        ->select(['*'])
                        ->get()
                        ->map(function($item) {
                            $item->price = "0";
                            $item->offer_price = "0";
                            $item->type = 'yatch';
                            $item->yatch_id = (string)$item->id;
                            $item->package_id = "0";
                            $item->images = [];
                            return $item;
                        });

        $offers = YachtOffer::where(['yacht_id'=>$yatch_id,'package_id'=>$package_id??0])->get();
        $o_data['offers'] = convert_all_elements_to_string($offers->toArray());
        if($package_id > 0){
            $pacakge_data = $pacakge_data->first();
            $sub_total = $pacakge_data->offer_price;

            $yatch_details = $yatch_data->first();
                $rate = [];
                if($yatch_details->is_today_overrided == 1){
                    $check_today_rate = TodayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_today_rate->count() > 0){
                        $rate =  $check_today_rate->first();
                    }
                }
                if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
                    $check_special_rate = SpecialDayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_special_rate->count() > 0){
                        $rate =  $check_special_rate->first();
                    }
                }

                if(empty($rate)){
                    $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                    if($normal_rates->count() > 0){
                        $rate = $normal_rates->first();
                    }
                }
                $o_data['rates'] = (object)[];
                if(empty($rate)){
                    $status = "3";
                    $message = "No rates are added for this yatch";
                }else{
                    $o_data['rates'] = convert_all_elements_to_string($rate->toArray());
                    if($slot_to >0 && $package_slot_to > 0){
                        $morning_slot_start = $rate->morning_from??'09:00';
                        $morning_slot_end = $rate->morning_to??'12:00';
                        $afternonn_slot_from = $rate->afternoon_from??'12:00';
                        $afternonn_slot_end = $rate->afternoon_to??'15:00';
                        $evening_slot_start = $rate->evening_from??'15:00';
                        $evening_slot_end = $rate->evening_to??'21:00';

                        if($package_slot_to < $morning_slot_start){
                            $morning_slot_start = $package_slot_to;
                        }
                        if($slot_to > $evening_slot_end){
                            $evening_slot_end = $slot_to;
                        }

                        $times = $this->calculatePhaseHours($package_slot_to,$slot_to,$morning_slot_start,$morning_slot_end,$afternonn_slot_from,$afternonn_slot_end,$evening_slot_start,$evening_slot_end);

                        $morning_rate = $times['morning_hours'] * $rate->morning_rate??0;
                        $afternoon_rate = $times['afternoon_hours'] * $rate->afternoon_rate??0;
                        $evening_rate = $times['evening_hours'] * $rate->evening_rate??0;

                        // $o_data['morning_rate'] = $morning_rate;
                        // $o_data['afternoon_rate'] = $afternoon_rate;
                        // $o_data['evening_rate'] = $evening_rate;
                        // $o_data['times'] = $times;
                        $package_exttra_hour_price = $morning_rate + $afternoon_rate + $evening_rate;
                        $sub_total = $sub_total;
                        // $tax = ($sub_total * $tax_percentage) /  100;
                        // $grand_total = $sub_total + $tax;

                    }
                }
        }else{

            $yatch_details = $yatch_data->first();
            $rate = [];
            if($yatch_details->is_today_overrided == 1){
                $check_today_rate = TodayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                if($check_today_rate->count() > 0){
                    $rate =  $check_today_rate->first();
                }
            }
            if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
                $check_special_rate = SpecialDayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                if($check_special_rate->count() > 0){
                    $rate =  $check_special_rate->first();
                }
            }

            if(empty($rate)){
                $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                if($normal_rates->count() > 0){
                    $rate = $normal_rates->first();
                }
            }
            $o_data['rates'] = (object)[];
            if(empty($rate)){
                $status = "3";
                $message = "No rates are added for this yatch";
            }else{
                $o_data['rates'] = convert_all_elements_to_string($rate->toArray());
                if($slot_to >0 && $slot_from > 0){
                    $morning_slot_start = $rate->morning_from??'09:00';
                    $morning_slot_end = $rate->morning_to??'12:00';
                    $afternonn_slot_from = $rate->afternoon_from??'12:00';
                    $afternonn_slot_end = $rate->afternoon_to??'15:00';
                    $evening_slot_start = $rate->evening_from??'15:00';
                    $evening_slot_end = $rate->evening_to??'21:00';

                    if($slot_from < $morning_slot_start){
                        $morning_slot_start = $slot_from;
                    }
                    if($slot_to > $evening_slot_end){
                        $evening_slot_end = $slot_to;
                    }

                    $times = $this->calculatePhaseHours($slot_from,$slot_to,$morning_slot_start,$morning_slot_end,$afternonn_slot_from,$afternonn_slot_end,$evening_slot_start,$evening_slot_end);

                    $morning_rate = $times['morning_hours'] * $rate->morning_rate??0;
                    $afternoon_rate = $times['afternoon_hours'] * $rate->afternoon_rate??0;
                    $evening_rate = $times['evening_hours'] * $rate->evening_rate??0;

                    // $o_data['morning_rate'] = $morning_rate;
                    // $o_data['afternoon_rate'] = $afternoon_rate;
                    // $o_data['evening_rate'] = $evening_rate;
                    // $o_data['times'] = $times;
                    $sub_total = $morning_rate + $afternoon_rate + $evening_rate;
                    // $tax = ($sub_total * $tax_percentage) /  100;
                    // $grand_total = $sub_total + $tax;

                }
            }


        }

        $amount_total = $sub_total + $addon_prices + $extra_product_prices + (float) $package_exttra_hour_price;
        if($offer_id > 0){
            $offer_data = YachtOffer::where(['id'=>$offer_id])->get()->first();
            if($offer_data){
                if($offer_data->offer_type == 'percentage'){
                    $percentage = $offer_data->price;
                    $discount  = ($amount_total * $percentage) / 100;
                }else{
                    if($offer_data->price <= $amount_total){
                        $discount = $offer_data->price;
                    }else{
                        $discount = $amount_total;
                    }
                }
            }
        }

        $tax = ( ($amount_total - $discount) * $tax_percentage) /  100;
        $grand_total = $amount_total + $tax - $discount;
        $coupon_discount = 0;
        if(!empty($coupon_data)){
            //$ret = $this->processCouponData($coupon_data,(($amount_total+(float)$package_exttra_hour_price) - $discount),$user_id,$request);
            $ret = $this->processCouponData($coupon_data,(($amount_total) - $discount),$user_id,$request);
            if($ret['status'] == 1){
                $o_data['coupon_applied_status'] = (string)$ret['status'];
                $o_data['coupon_message'] = "coupon applied successfully";
                $coupon_discount = $ret['coupon_discount'];
                $tax = ( ($amount_total - $discount - $coupon_discount) * $tax_percentage) /  100;
                $grand_total = $amount_total + $tax - $discount - $coupon_discount;
            }else{
                $o_data['coupon_message'] = $ret['coupon_message'];
            }
        }

        $o_data['sub_total'] = (string)$sub_total;
        $o_data['amount_total'] = (string)$amount_total;
        $o_data['addon_prices'] = (string)$addon_prices;
        $o_data['extra_product_prices'] = (string)$extra_product_prices;
        $o_data['discount'] = (string)$discount;
        $o_data['coupon_discount']= (string)$coupon_discount ?? 0;
        $o_data['tax'] = (string)$tax;
        $o_data['tax_percentage'] = (string)$tax_percentage;
        $o_data['grand_total'] = (string)((float)$grand_total);
        $o_data['slot_from'] = (string)$slot_from;
        $o_data['slot_to'] = (string)$slot_to;
        $o_data['package_exttra_hour_price'] = (string)$package_exttra_hour_price;
        if($yatch_data->count() > 0){
            $o_data['yatch_data'] = convert_all_elements_to_string($yatch_data->first()->toArray());
        }
    }
    return response()->json([
        'status' => (string)$status,
        'message' => $message,
        'data' => (object)$o_data,
        'errors' => (object)$errors
    ]);
  }

  public function dashboard_finance()
  {
      $user_id = Auth::id();
      $totalBookingPrice = 0;
      $yearlyBookingPrice = 0;
      $monthlyBookingPrice = 0;
      $weeklyBookingPrice = 0;
      $dailyBookingPrice = 0;
      $hourlyBookingPrice = 0;
  
      $bookings = Bookings::where('provider_user_id', $user_id)->where('booking_status','!=','10')->get();
  
      $currentDate = date('Y-m-d');
      $currentHour = date('H:00:00');
      $startOfDay = "$currentDate 00:00:00";
  
      foreach ($bookings as $booking) {
          $totalBookingPrice += $booking->grand_total;
  
          $bookingDate = date('Y-m-d', strtotime($booking->created_at));
          $bookingYear = date('Y', strtotime($booking->created_at));
          $bookingMonth = date('m', strtotime($booking->created_at));
          $bookingWeek = date('W', strtotime($booking->created_at));
          $slotFrom = date('H:i:s', strtotime($booking->slot_from));
  
          if ($bookingYear == date('Y')) {
              $yearlyBookingPrice += $booking->grand_total;
  
              if ($bookingMonth == date('m')) {
                  $monthlyBookingPrice += $booking->grand_total;
  
                  if ($bookingWeek == date('W')) {
                      $weeklyBookingPrice += $booking->grand_total;
  
                      if ($bookingDate == $currentDate) {
                          $dailyBookingPrice += $booking->grand_total;
  
                          // Include bookings from current hour to the end of the day
                          if ($slotFrom <= $currentHour) {
                              $hourlyBookingPrice += $booking->grand_total;
                          }
                      }
                  }
              }
          }
      }
  
      $totalBookingPrice = number_format($totalBookingPrice, 2, '.', '');
      $yearlyBookingPrice = number_format($yearlyBookingPrice, 2, '.', '');
      $monthlyBookingPrice = number_format($monthlyBookingPrice, 2, '.', '');
      $weeklyBookingPrice = number_format($weeklyBookingPrice, 2, '.', '');
      $dailyBookingPrice = number_format($dailyBookingPrice, 2, '.', '');
      $hourlyBookingPrice = number_format($hourlyBookingPrice, 2, '.', '');
  
      return response()->json([
          'status' => (string) 1,
          'message' => "Successfully retrieved the data",
          'data' => (object)[
              'total_booking_price' => $totalBookingPrice,
              'yearly_booking_price' => $yearlyBookingPrice,
              'monthly_booking_price' => $monthlyBookingPrice,
              'weekly_booking_price' => $weeklyBookingPrice,
              'daily_booking_price' => $dailyBookingPrice,
              'hourly_booking_price' => $hourlyBookingPrice,
              'bookings_count' => (string) $bookings->count(),
          ],
          'errors' => (object)[]
      ]);
  }
  

  public function dashboard_customer()
  {
      // Get the provider user ID
      $user_id = Auth::id();
  
      // Get all unique user IDs who have made bookings with this provider
      $bookedUserIds = Bookings::where('provider_user_id', $user_id)
      ->where('booking_status','!=','10')
                              ->select('user_id')
                              ->distinct()
                              ->pluck('user_id')
                              ->toArray();
  
      // Total customers who have made bookings
      $totalCustomers = User::whereIn('id', $bookedUserIds)->count();
  
      // Age groups based on booked customers using date_of_birth from CustomerUserDetail
      $age18_30 = CustomerUserDetail::whereIn('user_id', $bookedUserIds)
                      ->whereRaw('EXTRACT(YEAR FROM AGE(date_of_birth)) BETWEEN 18 AND 30')
                      ->count();
  
      $age31_50 = CustomerUserDetail::whereIn('user_id', $bookedUserIds)
                      ->whereRaw('EXTRACT(YEAR FROM AGE(date_of_birth)) BETWEEN 31 AND 50')
                      ->count();
  
      $age50Plus = CustomerUserDetail::whereIn('user_id', $bookedUserIds)
                      ->whereRaw('EXTRACT(YEAR FROM AGE(date_of_birth)) > 50')
                      ->count();
  
      // Gender counts based on booked customers' gender from CustomerUserDetail using bookedUserIds
      $maleCount = CustomerUserDetail::whereIn('user_id', $bookedUserIds)
                                     ->where('gender', 'male')
                                     ->count();
  
      $femaleCount = CustomerUserDetail::whereIn('user_id', $bookedUserIds)
                                       ->where('gender', 'female')
                                       ->count();
  
      // Weekly booking data (count bookings per day and calculate total_hours for the current week)
      $startOfWeek = Carbon::now()->startOfWeek();
      $endOfWeek = Carbon::now()->endOfWeek();
  
      // Fetch weekly bookings including slot_from and slot_to for calculating total_hours
      $bookings = Bookings::where('provider_user_id', $user_id)
                          ->whereIn('bookings.user_id', $bookedUserIds)  
                          ->whereBetween('booking_date', [$startOfWeek, $endOfWeek])
                          ->select('booking_date', 'slot_from', 'slot_to') // Fetch slot_from and slot_to
                          ->get();
  
      // Prepare weekly data for overall bookings
      $weeklyBookings = [];
      $daysOfWeek = collect();
      
      for ($day = 0; $day < 7; $day++) {
          $currentDay = $startOfWeek->copy()->addDays($day);
          $formattedDate = $currentDay->format('Y-m-d');
          $year = $currentDay->format('Y');
  
          // Initialize with zero bookings and total_hours for each day
          $daysOfWeek->put($formattedDate, [
              'date' => $formattedDate,
              'year' => $year,
              'total_bookings' => (string) 0,
              'total_hours' => (string) 0, // Initialize total_hours
          ]);
      }
  
      // Calculate total bookings and total_hours for each day
      foreach ($bookings as $booking) {
          $bookingDate = Carbon::parse($booking->booking_date)->format('Y-m-d');
          $existingData = $daysOfWeek->get($bookingDate);
  
          // Increment total bookings for the day
          $existingData['total_bookings'] = (string) ((int)$existingData['total_bookings'] + 1);
  
          // Calculate total hours for the booking using Carbon, ensuring valid values for slot_from and slot_to
          if (!empty($booking->slot_from) && !empty($booking->slot_to)) {
              $startTime = Carbon::parse($booking->slot_from);
              $endTime = Carbon::parse($booking->slot_to);
  
              // Ensure endTime is after startTime before calculating duration
              if ($endTime->greaterThan($startTime)) {
                  $durationInHours = $endTime->diffInHours($startTime);
                  $existingData['total_hours'] = (string) abs((int)$existingData['total_hours'] + $durationInHours);
              }
          }
  
          $daysOfWeek->put($bookingDate, $existingData);
      }
  
      $weeklyBookings = $daysOfWeek->values()->toArray(); // Convert the collection to array
  
      // Get data for the last 6 months
      $startDate = Carbon::now()->subMonths(6)->startOfMonth();
      $endDate = Carbon::now()->endOfMonth();
  
      // Fetch monthly gender data for the last 6 months, filtering by bookedUserIds
      $genderData = Bookings::where('provider_user_id', $user_id)
                            ->whereBetween('booking_date', [$startDate, $endDate])
                            ->whereIn('bookings.user_id', $bookedUserIds)  
                            ->join('customer_user_details', 'bookings.user_id', '=', 'customer_user_details.user_id')
                            ->selectRaw('DATE_TRUNC(\'month\', booking_date) as month, customer_user_details.gender, COUNT(*) as count')
                            ->groupBy('month', 'gender')
                            ->orderBy('month')
                            ->get();
  
      // Prepare monthly gender data for the last 6 months
      $monthlyGenderReport = [];
      for ($i = 0; $i < 6; $i++) {
          $currentMonth = Carbon::now()->subMonths(6 - $i)->startOfMonth();
          $formattedMonth = $currentMonth->format('Y-m');
          $year = $currentMonth->format('Y');
  
          // Initialize with zero gender bookings for each month
          $monthlyGenderReport[$formattedMonth] = [
              'month' => $formattedMonth,
              'year' => $year,
              'male' => (string) 0,
              'female' => (string) 0,
          ];
      }
  
      // Update gender data for each month
      foreach ($genderData as $data) {
          $formattedMonth = Carbon::parse($data->month)->format('Y-m');
  
          // Ensure the month exists in the array before updating
          if (!isset($monthlyGenderReport[$formattedMonth])) {
              $monthlyGenderReport[$formattedMonth] = [
                  'month' => $formattedMonth,
                  'year' => Carbon::parse($data->month)->format('Y'),
                  'male' => (string) 0,
                  'female' => (string) 0,
              ];
          }
  
          // Update gender count for each month
          if ($data->gender === 'male') {
              $monthlyGenderReport[$formattedMonth]['male'] = (string) ((int)$monthlyGenderReport[$formattedMonth]['male'] + $data->count);
          } else if ($data->gender === 'female') {
              $monthlyGenderReport[$formattedMonth]['female'] = (string) ((int)$monthlyGenderReport[$formattedMonth]['female'] + $data->count);
          }
      }
  
      $monthlyGenderReport = array_values($monthlyGenderReport); // Convert to indexed array
  
      return response()->json([
          'status' => (string) 1,
          'message' => "Successfully retrieved data",
          'data' => (object)[
              'total_customers' => (string) $totalCustomers,
              'age_groups' => [
                  '18-30' => (string) $age18_30,
                  '31-50' => (string) $age31_50,
                  '50+' => (string) $age50Plus,
              ],
              'weekly_bookings' => $weeklyBookings,
              'monthly_gender_report' => $monthlyGenderReport, // Last 6 months gender data
          ],
          'errors' => (object)[],
      ]);
  }  
  
    public function dashboard_bookings()
    {
        // Get the provider user ID
        $user_id = Auth::id();

        // Total bookings for this provider
        $totalBookings = Bookings::where('provider_user_id', $user_id)
        ->where('booking_status','!=','10')->count();

        // Completed bookings (assuming 'completed' status is stored in the booking_status column)
        $completedBookings = Bookings::where('provider_user_id', $user_id)
                                    ->where('booking_status', config('global.order_completed'))
                                    ->count();

        // Canceled bookings (assuming 'canceled' status is stored in the booking_status column)
        $canceledBookings = Bookings::where('provider_user_id', $user_id)
                                    ->where('booking_status', config('global.order_status_cancelled'))
                                    ->count();

        $acceptedBookings = Bookings::where('provider_user_id', $user_id)
                                    ->where('booking_status', config('global.order_status_accepted'))
                                    ->count();

        // Upcoming bookings (assuming bookings with a future date are considered upcoming)
        $upcomingBookings = Bookings::where('provider_user_id', $user_id)
        ->where('booking_status','!=','10')
                                    ->where('booking_date', '>=', now())
                                    ->count();

        // Package bookings (where booking_type is 'package')
        $packageBookings = Bookings::where('provider_user_id', $user_id)
                                    ->where('booking_status','!=','10')
                                    ->where('booking_type', 'pacakge')
                                    ->count();

        // Yacht bookings (where booking_type is 'yatch')
        $yachtBookings = Bookings::where('provider_user_id', $user_id)
                                    ->where('booking_status','!=','10')
                                    ->where('booking_type', 'yatch')
                                    ->count();

        return response()->json([
            'status' => (string) 1,
            'message' => "Successfully get the data",
            'data' => (object)[
                'total_bookings' => (string) $totalBookings,
                'completed_bookings' => (string) $completedBookings,
                'canceled_bookings' => (string) $canceledBookings,
                'accepted_bookings' => (string) $acceptedBookings,
                'upcoming_bookings' => (string) $upcomingBookings,
                'package_bookings' => (string) $packageBookings,
                'yacht_bookings' => (string) $yachtBookings,
            ],
            'errors' => (object)[]
        ]);
    }


    public function sendMessage($phone_number, $message)
    {
        $phoneNumber = $phone_number;
        $message = $message;

        $response = $this->whatsAppService->sendMessage($phoneNumber, $message);

        return response()->json($response);
    }

  public function complete_manual_booking(REQUEST $request){
    $status = "1";
    $message = "";
    $o_data = [];
    $errors = [];

    $sub_total = 0;
    $tax = 0;
    $grand_total = 0;
    $discount = 0;
    $addon_prices = 0;
    $extra_product_prices = 0;
    $package_exttra_hour_price = 0;

    $validator = Validator::make($request->all(), [
        'access_token' => 'required',
        'yatch_id' => 'required',
        'profile_title'=>'required',
        'first_name'=>'required',
        'last_name'=>'required',
        'email'=>'required',
        'dial_code'=>'required',
        'phone'=>'required'
    ]);

    if ($validator->fails()) {
        $status = "0";
        $message = "Kindly fill all the required fields";
        $errors = $validator->messages();
    } else {

        $tax_data = Setting::where(['meta_key'=>'tax'])->get()->first();
        $tax_percentage = $tax_data->meta_value;
        $user_id = Auth::id();
        $offer_id = $request->offer_id??0;
        $package_id = $request->package_id;
        $yatch_id = $request->yatch_id;
        $booking_date = ($request->booking_date !='')?date('Y-m-d',strtotime($request->booking_date)):date('Y-m-d');
        $day = date('D',strtotime($booking_date));
        $slot_from = ($request->slot_from !='')?date('H:i',strtotime($request->slot_from)):0;
        $slot_to = ($request->slot_to !='')?date('H:i',strtotime($request->slot_to)):0;
        $type = ($package_id > 0)?'pacakge':'yatch';
        $extra_products = $request->extra_products??[];
        $addons = $request->addons??[];
        $category_text = $request->category_text??[];
        $coupon_code = $request->coupon_code??'';
        $o_data['coupon_applied_status'] = "0";
        $o_data['coupon_message'] = "";
        $coupon_data = [];
        if($coupon_code !=''){
            $check_coupon = Coupons::where(['coupon_code'=>$coupon_code,'coupon_status'=>1])->whereDate('coupon_end_date','>=',date('Y-m-d'))->whereDate('coupon_start_date','<=',date('Y-m-d'))->get();

            if($check_coupon->count() == 0){
                $status = "4";
                $o_data['coupon_message'] = "invalid coupon code provided";
                $message = "invalid coupon code provided";
            }else{
                $coupon_data = $check_coupon->first();
            }
        }

        if($package_id > 0){
            $pacakge_data = VendorPackage::with(['images:id,vendor_package_id,filename', 'facilities','ad_ons','ad_ons.addon'])
            ->orderBy('created_at', 'desc')
            ->where(['user_id'=>$user_id])
            ->where(['id'=>$package_id])
            ->select(['id','name','user_id','price','offer_price','yatch_id','location','lattitude','longitude','duration'])
            ->get()
            ->map(function($item) use($addons, &$addon_prices){
                $item->capacity="";

                $item->type = 'package';
                $item->package_id = (string)$item->id;
                $item->photos = [];
                foreach($item->ad_ons as $adk=>$adv){
                $item->ad_ons[$adk]->selected_quantity = (string)($addons[$adv->addon_id]??"0");
                if(isset($addons[$adv->addon_id]) && $addons[$adv->addon_id] > 0){
                    $addon_prices+= ($addons[$adv->addon_id] * $adv->addon->price);
                }

                }

                return $item;
            });
            if($pacakge_data->count() > 0){
                $package_slot_to = date('H:i', strtotime('+'.$pacakge_data->first()->duration.' hours', strtotime($slot_from)));
                $o_data['package_data'] = convert_all_elements_to_string($pacakge_data->first()->toArray());
                $categories = ProductCategory::whereIn('id',PackageProduct::join('products','products.id','=','package_products.product_id')->where(['package_id'=>$package_id])->select('products.category_id'))->get();
                if($categories->count() > 0){
                    foreach($categories as $k=> $v){
                        $categories[$k]->added_text = $category_text[$v->id]??'';
                        $prd_list= PackageProduct::with(['product'])->wherehas('product')->join('products','products.id','=','package_products.product_id')->where(['package_id'=>$package_id,'category_id'=>$v->id])->select(['package_products.*'])->get();
                        foreach($prd_list as $pk=>$pv){
                            $prd_list[$pk]->quantity_updated = (string)($extra_products[$pv->product_id]??"0");

                            if($pv->included == 0){
                                if(isset($extra_products[$pv->product_id]) && $extra_products[$pv->product_id] > 0){
                                    $extra_product_prices+= ($extra_products[$pv->product_id] * $pv->product->price);
                                }
                            }
                        }

                        $categories[$k]->product_list = $prd_list->toArray();

                    }
                    $o_data['package_data']['categories'] = convert_all_elements_to_string($categories->toArray());
                }

            }

        }
        $yatch_data = Yatch::with(['photos:id,yatch_id,filename'])
                        ->where('active', 1)
                        ->where(['user_id'=>$user_id])
                        ->where(['id'=>$yatch_id])
                        ->orderBy('created_at', 'desc')
                        ->select(['*'])
                        ->get()
                        ->map(function($item) {
                            $item->price = "0";
                            $item->offer_price = "0";
                            $item->type = 'yatch';
                            $item->yatch_id = (string)$item->id;
                            $item->package_id = "0";
                            $item->images = [];
                            return $item;
                        });


        if($package_id > 0 && $pacakge_data->count() > 0){
            $pacakge_data = $pacakge_data->first();
            $sub_total = $pacakge_data->offer_price ?? 0;

            $yatch_details = $yatch_data->first();
                $rate = [];
                if($yatch_details->is_today_overrided == 1){
                    $check_today_rate = TodayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_today_rate->count() > 0){
                        $rate =  $check_today_rate->first();
                    }
                }
                if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
                    $check_special_rate = SpecialDayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_special_rate->count() > 0){
                        $rate =  $check_special_rate->first();
                    }
                }

                if(empty($rate)){
                    $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                    if($normal_rates->count() > 0){
                        $rate = $normal_rates->first();
                    }
                }
                $o_data['rates'] = (object)[];
                if(empty($rate)){
                    $status = "3";
                    $message = "No rates are added for this yatch";
                }else{
                    $o_data['rates'] = convert_all_elements_to_string($rate->toArray());
                    if($slot_to >0 && $package_slot_to > 0){
                        $morning_slot_start = $rate->morning_from??'09:00';
                        $morning_slot_end = $rate->morning_to??'12:00';
                        $afternonn_slot_from = $rate->afternoon_from??'12:00';
                        $afternonn_slot_end = $rate->afternoon_to??'15:00';
                        $evening_slot_start = $rate->evening_from??'15:00';
                        $evening_slot_end = $rate->evening_to??'21:00';

                        if($package_slot_to < $morning_slot_start){
                            $morning_slot_start = $package_slot_to;
                        }
                        if($slot_to > $evening_slot_end){
                            $evening_slot_end = $slot_to;
                        }

                        $times = $this->calculatePhaseHours($package_slot_to,$slot_to,$morning_slot_start,$morning_slot_end,$afternonn_slot_from,$afternonn_slot_end,$evening_slot_start,$evening_slot_end);

                        $morning_rate = $times['morning_hours'] * $rate->morning_rate??0;
                        $afternoon_rate = $times['afternoon_hours'] * $rate->afternoon_rate??0;
                        $evening_rate = $times['evening_hours'] * $rate->evening_rate??0;

                        // $o_data['morning_rate'] = $morning_rate;
                        // $o_data['afternoon_rate'] = $afternoon_rate;
                        // $o_data['evening_rate'] = $evening_rate;
                        // $o_data['times'] = $times;
                        $package_exttra_hour_price = $morning_rate + $afternoon_rate + $evening_rate;
                        $sub_total = $sub_total;
                        // $tax = ($sub_total * $tax_percentage) /  100;
                        // $grand_total = $sub_total + $tax;

                    }
                }


        }else{

            $yatch_details = $yatch_data->first();
            if($yatch_details){
                $rate = [];
                if($yatch_details->is_today_overrided == 1){
                    $check_today_rate = TodayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_today_rate->count() > 0){
                        $rate =  $check_today_rate->first();
                    }
                }
                if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
                    $check_special_rate = SpecialDayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                    if($check_special_rate->count() > 0){
                        $rate =  $check_special_rate->first();
                    }
                }

                if(empty($rate)){
                    $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                    if($normal_rates->count() > 0){
                        $rate = $normal_rates->first();
                    }
                }
                $o_data['rates'] = (object)[];
                if(empty($rate)){
                    $status = "3";
                    $message = "No rates are added for this yatch";
                }else{

                    if($slot_to >0 && $slot_from > 0){
                        $morning_slot_start = $rate->morning_from??'09:00';
                        $morning_slot_end = $rate->morning_to??'12:00';
                        $afternonn_slot_from = $rate->afternoon_from??'12:00';
                        $afternonn_slot_end = $rate->afternoon_to??'15:00';
                        $evening_slot_start = $rate->evening_from??'15:00';
                        $evening_slot_end = $rate->evening_to??'21:00';

                        if($slot_from < $morning_slot_start){
                            $morning_slot_start = $slot_from;
                        }
                        if($slot_to > $evening_slot_end){
                            $evening_slot_end = $slot_to;
                        }

                        $times = $this->calculatePhaseHours($slot_from,$slot_to,$morning_slot_start,$morning_slot_end,$afternonn_slot_from,$afternonn_slot_end,$evening_slot_start,$evening_slot_end);

                        $morning_rate = $times['morning_hours'] * $rate->morning_rate??0;
                        $afternoon_rate = $times['afternoon_hours'] * $rate->afternoon_rate??0;
                        $evening_rate = $times['evening_hours'] * $rate->evening_rate??0;
                        $sub_total = $morning_rate + $afternoon_rate + $evening_rate;
                    }
                }
            }


        }
        $amount_total = $sub_total + $addon_prices + $extra_product_prices;
        if($offer_id > 0){
            $offer_data = YachtOffer::where(['id'=>$offer_id])->get()->first();
            if($offer_data){
                if($offer_data->offer_type == 'percentage'){
                    $percentage = $offer_data->price;
                    $discount  = ($amount_total * $percentage) / 100;
                }else{
                    if($offer_data->price <= $amount_total){
                        $discount = $offer_data->price;
                    }else{
                        $discount = $amount_total;
                    }
                }
            }
        }

        $tax = ( ($amount_total - $discount + (float)$package_exttra_hour_price) * $tax_percentage) /  100;
        $grand_total = $amount_total + $tax - $discount;
        if(!empty($coupon_data)){
            $ret = $this->processCouponData($coupon_data,(($amount_total+(float)$package_exttra_hour_price) - $discount),$user_id,$request);
            if($ret['status'] == 1){
                $o_data['coupon_applied_status'] = (string)$ret['status'];
                $o_data['coupon_message'] = "coupon applied successfully";
                $coupon_discount = $ret['coupon_discount'];
                $tax = ( ($amount_total - $discount - $coupon_discount + (float)$package_exttra_hour_price) * $tax_percentage) /  100;
                $grand_total = $amount_total + $tax - $discount - $coupon_discount;
            }else{
                $o_data['coupon_message'] = $ret['coupon_message'];
            }
        }

        $o_data['sub_total'] = (string)$sub_total;
        $o_data['discount'] = (string)$discount;
        $o_data['tax'] = (string)$tax;
        $o_data['tax_percentage'] = (string)$tax_percentage;
        $o_data['grand_total'] = (string)((int)$grand_total+(int)$package_exttra_hour_price);
        
        $booked_for = 0;
        $user_check= User::where(['email'=>$request->email])->get();
        if($user_check->count() > 0){
            $booked_for = $user_check->first()->id;
        }

        $booking= new Bookings();
        $booking->provider_user_id = $user_id;
        $booking->is_manual = 1;
        $booking->booking_type = $type;
        $booking->user_id = $booked_for;
        $booking->created_for = $booked_for;
        $booking->booking_id = "BL-".time();
        $booking->yatch_id = $yatch_id;
        $booking->package_extra_hours = $package_exttra_hour_price;
        $booking->package_id = $package_id??0;
        $booking->booking_date = $booking_date;
        $booking->slot_from = $slot_from;
        $booking->slot_to   = $slot_to;
        $booking->no_of_adults = $request->no_of_adults??1;
        $booking->no_of_children = $request->no_of_children??0;
        $booking->special_requests = $request->special_requests??'';
        $booking->sub_total = $sub_total;
        $booking->discount= $discount;
        $booking->tax = $tax;
        $booking->coupon_id = $coupon_data->id??0;
        $booking->tax_percentage= $tax_percentage;
        $booking->grand_total = (float)$grand_total+(float)$package_exttra_hour_price;
        $booking->extra_product_prices = $extra_product_prices;
        $booking->add_on_total = $addon_prices;
        $booking->need_update_on_email_whatsap = $request->need_update_on_email_whatsap??0;
        $booking->created_by =$user_id;
        $booking->offer_id = $request->offer_id;
        $booking->profile_title = $request->profile_title;
        $booking->first_name = $request->first_name;
        $booking->last_name = $request->last_name;
        $booking->email = strtolower($request->email);
        $booking->dial_code = $request->dial_code;
        $booking->phone_number = $request->phone;
        $booking->booking_status = config('global.order_status_accepted');
        $booking->created_at = gmdate('Y-m-d H:i:s');
        $booking->updated_at = gmdate('Y-m-d H:i:s');
        $booking->save();

        foreach($category_text as $t => $v){
            $ct = new CategoryTexts();
            $ct->category_id = $t;
            $ct->booking_id = $booking->id;
            $ct->description = $v;
            $ct->created_at  = gmdate('Y-m-d H:i:s');
            $ct->updated_at = gmdate('Y-m-d H:i:s');
            $ct->save();
        }

        foreach($extra_products as $et => $ev){
            $ct = new BookingProducts();
            $ct->product_id = $et;
            $ct->booking_id = $booking->id;
            $ct->quantity = $ev;
            $ct->created_at  = gmdate('Y-m-d H:i:s');
            $ct->updated_at = gmdate('Y-m-d H:i:s');
            $ct->save();
        }

        foreach($addons as $et => $ev){
            $ct = new BookingAddons();
            $ct->addon_id = $et;
            $ct->booking_id = $booking->id;
            $ct->quantity = $ev;
            $ct->created_at  = gmdate('Y-m-d H:i:s');
            $ct->updated_at = gmdate('Y-m-d H:i:s');
            $ct->save();
        }

        $status = "1";
        $message = "booking created successfully";
        $user=User::find($user_id);
        $yatch = Yatch::find($booking->yatch_id);
        if (!empty($booking->package_id)) {
            $package = VendorPackage::find($booking->package_id);
            $booking_list = $booking;

            $mailbody =  view("emails.booking-package",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
            send_email($user->email,'New Booking',$mailbody);
            
            $mailbody =  view("emails.booking-package-provider",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
            send_email(User::find($booking->provider_user_id)->email,'New Booking',$mailbody);
        
        } else {
            $mailbody =  view("emails.booking-yatch",compact('booking', 'user', 'package_exttra_hour_price'));
            send_email($user->email,'New Booking',$mailbody);
            
            $mailbody =  view("emails.booking-yatch-provider",compact('booking', 'user', 'package_exttra_hour_price'));
            send_email(User::find($booking->provider_user_id)->email,'New Booking',$mailbody);
        
        }
        
        if($booking->user_id > 0){

            // send_booking_email($booking->id);
            
            exec("php " . base_path() . "/artisan app:send-booking-notification " . $booking->id . " > /dev/null 2>&1 & ");

        }

        try{
                       
            if (!empty($booking->package_id)) {
                $package = VendorPackage::find($booking->package_id);
                $total = (string) ((float)$booking->grand_total);
                $wp_message = "Dear {$user->first_name} {$user->last_name},
                
                Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:
                
                Booking Details:
                
                Package Name: {$package->name}
                Yacht Name: {$yatch->name}
                Location: {$package->location}
                Number of Guests: {$yatch->capacity}
                Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
                Package Price: AED {$booking->sub_total}
                Addons: AED {$booking->add_on_total}
                Extra Products: AED {$booking->extra_product_prices}
                Discount: AED {$booking->discount}";
                // Add Extra Products if applicable
                if (!empty($booking->coupon_discount) && $booking->coupon_discount != 0) {
                    $wp_message .= "Coupon Discount: AED {$booking->coupon_discount}";
                }
                $wp_message .= "VAT: AED {$booking->tax}
                Extra Hours: {$package_exttra_hour_price}
                Grand Total: AED {$total}
                
                Captain Details:
                
                Captain Name: {$yatch->captain_name}
                Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}
                
                Best regards,
                Beljwar Team";
                
            } else{
                $name = $user->name ?? $user->first_name . ' ' . $user->last_name;
                $wp_message = "Dear {$name},

                Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:
                
                Booking Details:
                
                Yacht Name: {$yatch->name}
                Location: {$yatch->location}
                Number of Guests: {$yatch->capacity}
                Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
                Yacht Price: AED {$booking->sub_total}
                Extra Products: AED {$booking->extra_product_prices}
                Discount: AED {$booking->discount}";
                // Add Extra Products if applicable
                if (!empty($booking->coupon_discount) && $booking->coupon_discount != 0) {
                    $wp_message .= "
                    Coupon Discount: AED {$booking->coupon_discount}";
                }
                $wp_message .= "
                VAT: AED {$booking->tax}
                Grand Total: AED {$booking->grand_total}
                
                Captain Details:
                
                Captain Name: {$yatch->captain_name}
                Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}
                
                Best regards,
                Beljwar Team";
            }
                
            // Now send the message using sendMessage function
            $response = $this->sendMessage('+'. $booking->dial_code . $booking->phone_number, $wp_message);
            Log::error('General Exception', [
                'message' => $response
            ]);
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Catch and log Guzzle HTTP request exceptions
            Log::error('Guzzle Request Exception', [
                'message' => $e->getMessage(),
                'request' => $e->getRequest(),
                'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null
            ]);
        } catch (\Exception $e) {
            // Catch all other exceptions and log them
            Log::error('General Exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        send_booking_email_provider($booking->id);
        exec("php " . base_path() . "/artisan app:send-booking-notification-provider " . $booking->id . " > /dev/null 2>&1 & ");

    }
    return response()->json([
        'status' => (string)$status,
        'message' => $message,
        'data' => (object)$o_data,
        'errors' => (object)$errors
    ]);
  }

    private function processCouponData($coupon_data,$amount,$user_id,$request){
        $coupon_discount = 0;
        $status = "0";
        $coupon_message = 'Invalid coupon code';
        if($coupon_data->applied_to == 'package'){
            $check_valid = CouponPackages::where(['coupon_id'=>$coupon_data->id,'package_id'=>$request->package_id])->get();
            // if($check_valid->count() > 0){
            //     if($coupon_data->coupon_minimum_spend > $amount ){
            //         $status = "4";
            //         $coupon_message = "You need to spend a minimum of ".$coupon_data->coupon_minimum_spend." after offer discount to avail this code";
            //     }else{
                    $used_count = Bookings::where(['coupon_id'=>$coupon_data->id])->count();
                    if($used_count >= $coupon_data->usage_per_coupon){
                        $status = "4";
                        $coupon_message = "Coupon expired";
                    }else{
                        $used_count = Bookings::where(['coupon_id'=>$coupon_data->id,'user_id'=>$user_id])->count();
                        if($used_count >= $coupon_data->usage_per_user){
                            $status = "4";
                            $coupon_message = "You have used mnaximum limit for this coupon";
                        }else{
                            if($coupon_data->amount_type == 1){
                                //percentage
                                $percentage = $coupon_data->coupon_amount;
                                $coupon_discount = ($amount * $percentage)/100;
                                if($coupon_discount > $coupon_data->coupon_maximum_spend){
                                    $coupon_discount = $coupon_data->coupon_maximum_spend;
                                }
                            }else{
                                if($amount < $coupon_data->coupon_amount){
                                    $coupon_discount = $amount;
                                }else{
                                    $coupon_discount = $coupon_data->coupon_amount;
                                }
                            }
                            $status = "1";
                        }
                    }
            //     }
            // }else{
            //     $status = "4";
            //     $coupon_message = "invalid coupon code";
            // }
        }else if($coupon_data->applied_to == 'yatch'){
            $check_valid = CouponYatches::where(['coupon_id'=>$coupon_data->id,'yatch_id'=>$request->yatch_id])->get();
            if($check_valid->count() > 0){
                if($coupon_data->coupon_minimum_spend > $amount ){
                    $status = "4";
                    $coupon_message = "You need to spend a minimum of ".$coupon_data->coupon_minimum_spend." after offer discount to avail this code";
                }else{
                    $used_count = Bookings::where(['coupon_id'=>$coupon_data->id])->count();
                    if($used_count >= $coupon_data->usage_per_coupon){
                        $status = "4";
                        $coupon_message = "Coupon expired";
                    }else{
                        $used_count = Bookings::where(['coupon_id'=>$coupon_data->id,'user_id'=>$user_id])->count();
                        if($used_count >= $coupon_data->usage_per_user){
                            $status = "4";
                            $coupon_message = "You have used mnaximum limit for this coupon";
                        }else{
                            if($coupon_data->amount_type == 1){
                                //percentage
                                $percentage = $coupon_data->coupon_amount;
                                $coupon_discount = ($amount * $percentage)/100;
                                if($coupon_discount > $coupon_data->coupon_maximum_spend){
                                    $coupon_discount = $coupon_data->coupon_maximum_spend;
                                }
                            }else{
                                if($amount < $coupon_data->coupon_amount){
                                    $coupon_discount = $amount;
                                }else{
                                    $coupon_discount = $coupon_data->coupon_amount;
                                }
                            }
                            $status = "1";
                        }
                    }
                }
            }else{
                $status = "4";
                $coupon_message = "invalid coupon code";
            }
        }else if($coupon_data->applied_to == 'package_category'){
            $pack_cats= VendorPackageCategories::where(['vendor_package_id'=>$request->package_id])->get()->toArray();
            $coupon_cats = CouponCategories::where(['coupon_id'=>$coupon_data->id])->get()->toArray();
            $coupon_cats = array_column($coupon_cats,'category_id');
            $pack_cats = array_column($pack_cats,'category_id');
            //printr($pack_cats);
            if(array_intersect($coupon_cats,$pack_cats)){
                if($coupon_data->coupon_minimum_spend > $amount ){
                    $status = "4";
                    $coupon_message = "You need to spend a minimum of ".$coupon_data->coupon_minimum_spend." after offer discount to avail this code";
                }else{
                    $used_count = Bookings::where(['coupon_id'=>$coupon_data->id])->count();
                    if($used_count >= $coupon_data->usage_per_coupon){
                        $status = "4";
                        $coupon_message = "Coupon expired";
                    }else{
                        $used_count = Bookings::where(['coupon_id'=>$coupon_data->id,'user_id'=>$user_id])->count();
                        if($used_count >= $coupon_data->usage_per_user){
                            $status = "4";
                            $coupon_message = "You have used mnaximum limit for this coupon";
                        }else{
                            if($coupon_data->amount_type == 1){
                                //percentage
                                $percentage = $coupon_data->coupon_amount;
                                $coupon_discount = ($amount * $percentage)/100;
                                if($coupon_discount > $coupon_data->coupon_maximum_spend){
                                    $coupon_discount = $coupon_data->coupon_maximum_spend;
                                }
                            }else{
                                if($amount < $coupon_data->coupon_amount){
                                    $coupon_discount = $amount;
                                }else{
                                    $coupon_discount = $coupon_data->coupon_amount;
                                }
                            }
                            $status = "1";
                        }
                    }
                }
            }else{
                $status = "4";
                $coupon_message = "invalid coupon code";
            }
        }

        return ['status'=>$status,'coupon_message'=>$coupon_message,'coupon_discount'=>$coupon_discount];
    }

  public function complete_manual_booking_old(REQUEST $request){
    $status = "1";
    $message = "";
    $o_data = [];
    $errors = [];

    $sub_total = 0;
    $tax = 0;
    $grand_total = 0;
    $discount = 0;

    $validator = Validator::make($request->all(), [
        'access_token' => 'required',
        'yatch_id' => 'required',
        'profile_title'=>'required',
        'first_name'=>'required',
        'last_name'=>'required',
        'email'=>'required',
        'dial_code'=>'required',
        'phone'=>'required'
    ]);

    if ($validator->fails()) {
        $status = "0";
        $message = "Kindly fill all the required fields";
        $errors = $validator->messages();
    } else {

        $tax_data = Setting::where(['meta_key'=>'tax'])->get()->first();
        $tax_percentage = $tax_data->meta_value;
        $user_id = Auth::id();
        $offer_id = $request->offer_id??0;
        $package_id = $request->package_id;
        $yatch_id = $request->yatch_id;
        $booking_date = ($request->booking_date !='')?date('Y-m-d',strtotime($request->booking_date)):date('Y-m-d');
        $day = date('D',strtotime($booking_date));
        $slot_from = ($request->slot_from !='')?date('H:i',strtotime($request->slot_from)):0;
        $slot_to = ($request->slot_to !='')?date('H:i',strtotime($request->slot_to)):0;
        $type = ($package_id > 0)?'pacakge':'yatch';

        if($package_id > 0){
            $pacakge_data = VendorPackage::with(['images:id,vendor_package_id,filename', 'facilities'])
                                  ->orderBy('created_at', 'desc')
                                  ->where(['user_id'=>$user_id])
                                  ->where(['id'=>$package_id])
                                  ->select(['id','name','user_id','price','offer_price','yatch_id','location','lattitude','longitude'])
                                  ->get()
                                  ->map(function($item) {
                                      $item->capacity="";

                                      $item->type = 'package';
                                      $item->package_id = (string)$item->id;
                                      $item->photos = [];
                                      return $item;
                                  });
            if($pacakge_data->count() > 0){
                $o_data['package_data'] = convert_all_elements_to_string($pacakge_data->first()->toArray());
            }

        }
        $yatch_data = Yatch::with(['photos:id,yatch_id,filename'])
                        ->where('active', 1)
                        ->where(['user_id'=>$user_id])
                        ->where(['id'=>$yatch_id])
                        ->orderBy('created_at', 'desc')
                        ->select(['id','name','user_id','capacity','location','latitude','longitude'])
                        ->get()
                        ->map(function($item) {
                            $item->price = "0";
                            $item->offer_price = "0";
                            $item->type = 'yatch';
                            $item->yatch_id = (string)$item->id;
                            $item->package_id = "0";
                            $item->images = [];
                            return $item;
                        });


        if($package_id > 0){
            $pacakge_data = $pacakge_data->first();
            $sub_total = $pacakge_data->offer_price;


        }else{

            $yatch_details = $yatch_data->first();
            $rate = [];
            if($yatch_details->is_today_overrided == 1){
                $check_today_rate = TodayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                if($check_today_rate->count() > 0){
                    $rate =  $check_today_rate->first();
                }
            }
            if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
                $check_special_rate = SpecialDayRates::whereDate('date','=',$booking_date)->where(['yatch_id'=>$yatch_id])->get();
                if($check_special_rate->count() > 0){
                    $rate =  $check_special_rate->first();
                }
            }

            if(empty($rate)){
                $normal_rates = YatchNormalRates::where(['yatch_id'=>$yatch_id,'day'=>strtolower($day)])->get();
                if($normal_rates->count() > 0){
                    $rate = $normal_rates->first();
                }
            }
            $o_data['rates'] = (object)[];
            if(empty($rate)){
                $status = "3";
                $message = "No rates are added for this yatch";
            }else{

                if($slot_to >0 && $slot_from > 0){
                    $morning_slot_start = $rate->morning_from??'09:00';
                    $morning_slot_end = $rate->morning_to??'12:00';
                    $afternonn_slot_from = $rate->afternoon_from??'12:00';
                    $afternonn_slot_end = $rate->afternoon_to??'15:00';
                    $evening_slot_start = $rate->evening_from??'15:00';
                    $evening_slot_end = $rate->evening_to??'21:00';

                    if($slot_from < $morning_slot_start){
                        $morning_slot_start = $slot_from;
                    }
                    if($slot_to > $evening_slot_end){
                        $evening_slot_end = $slot_to;
                    }

                    $times = $this->calculatePhaseHours($slot_from,$slot_to,$morning_slot_start,$morning_slot_end,$afternonn_slot_from,$afternonn_slot_end,$evening_slot_start,$evening_slot_end);

                    $morning_rate = $times['morning_hours'] * $rate->morning_rate??0;
                    $afternoon_rate = $times['afternoon_hours'] * $rate->afternoon_rate??0;
                    $evening_rate = $times['evening_hours'] * $rate->evening_rate??0;
                    $sub_total = $morning_rate + $afternoon_rate + $evening_rate;
                }
            }


        }
        if($offer_id > 0){
            $offer_data = YachtOffer::where(['id'=>$offer_id])->get()->first();
            if($offer_data){
                if($offer_data->offer_type == 'percentage'){
                    $percentage = $offer_data->price;
                    $discount  = ($sub_total * $percentage) / 100;
                }else{
                    if($offer_data->price <= $sub_total){
                        $discount = $offer_data->price;
                    }else{
                        $discount = $sub_total;
                    }
                }
            }
        }

        $tax = ( ($sub_total - $discount) * $tax_percentage) /  100;
        $grand_total = $sub_total + $tax - $discount;

        $o_data['sub_total'] = (string)$sub_total;
        $o_data['discount'] = (string)$discount;
        $o_data['tax'] = (string)$tax;
        $o_data['tax_percentage'] = (string)$tax_percentage;
        $o_data['grand_total'] = (string)((int)$grand_total);
        
        $booked_for = 0;
        $user_check= User::where(['email'=>$request->email])->get();
        if($user_check->count() > 0){
            $booked_for = $user_check->first()->id;
        }

        $booking= new Bookings();
        $booking->provider_user_id = $user_id;
        $booking->is_manual = 1;
        $booking->booking_type = $type;
        $booking->user_id = $booked_for;
        $booking->created_for = $booked_for;
        $booking->booking_id = "BL-".time();
        $booking->yatch_id = $yatch_id;
        $booking->package_id = $package_id??0;
        $booking->booking_date = $booking_date;
        $booking->slot_from = $slot_from;
        $booking->slot_to   = $slot_to;
        $booking->no_of_adults = $request->no_of_adults;
        $booking->no_of_children = $request->no_of_children;
        $booking->special_requests = $request->special_requests??'';
        $booking->sub_total = $sub_total;
        $booking->discount= $discount;
        $booking->tax = $tax;
        $booking->tax_percentage= $tax_percentage;
        $booking->grand_total = $grand_total;
        $booking->need_update_on_email_whatsap = $request->need_update_on_email_whatsap??0;
        $booking->created_by =$user_id;
        $booking->offer_id = $request->offer_id;
        $booking->profile_title = $request->profile_title;
        $booking->first_name = $request->first_name;
        $booking->last_name = $request->last_name;
        $booking->email = strtolower($request->email);
        $booking->dial_code = $request->dial_code;
        $booking->phone_number = $request->phone;
        $booking->created_at = gmdate('Y-m-d H:i:s');
        $booking->updated_at = gmdate('Y-m-d H:i:s');
        $booking->save();
        $status = "1";
        $message = "booking created successfully";
        $o_data = [];

    }
    return response()->json([
        'status' => (string)$status,
        'message' => $message,
        'data' => (object)$o_data,
        'errors' => (object)$errors
    ]);
  }

  public function notify(REQUEST $request){
  
    $booking = Bookings::find($request->booking_id);

    $user=User::find($booking->user_id);
    if (!empty($booking->package_id)) {
        $package = VendorPackage::find($booking->package_id);
        $booking_list = $booking;

        $package_exttra_hour_price = 0;

        $mailbody =  view("emails.booking-package",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
        if (!is_null($user->email)) {
            send_email($user->email, 'New Booking', $mailbody);
        }
        
        $mailbody =  view("emails.booking-package-provider",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
        $provider = User::find($booking->provider_user_id);

        if (!is_null($provider->email)) {
            send_email($provider->email, 'New Booking', $mailbody);
        }

    } else {
        $mailbody =  view("emails.booking-yatch",compact('booking', 'user'));
        
        if (!is_null($user->email)) {
            send_email($user->email, 'New Booking', $mailbody);
        }
        
        $mailbody =  view("emails.booking-yatch-provider",compact('booking', 'user'));
        $provider = User::find($booking->provider_user_id);

        if (!is_null($provider->email)) {
            send_email($provider->email, 'New Booking', $mailbody);
        }

    }

    try{
                       
        $yatch = Yatch::find($booking->yatch_id);
        $name = $user->name ?? $user->first_name . ' ' . $user->last_name;
                          
        if (!empty($booking->package_id)) {
            $package = VendorPackage::find($booking->package_id);

            $wp_message = "Dear {$name},
            
            Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:
            
            Booking Details:
            
            Package Name: {$package->name}
            Yacht Name: {$yatch->name}
            Location: {$package->location}
            Number of Guests: {$yatch->capacity}
            Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
            Package Price: AED {$booking->sub_total}
            Addons: AED {$booking->add_on_total}
            Extra Products: AED {$booking->extra_product_prices}
            Discount: AED {$booking->discount}
            ";
            // Add Extra Products if applicable
            if (!empty($booking->coupon_discount) && $booking->coupon_discount != 0) {
                $wp_message .= "
                Coupon Discount: AED {$booking->coupon_discount}";
            }
            $wp_message .= "
            VAT: AED {$booking->tax}
            Grand Total: AED {$booking->grand_total}
            
            Captain Details:
            
            Captain Name: {$yatch->captain_name}
            Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}
            
            Best regards,
            Beljwar Team";
            
        } else{
            $wp_message = "Dear {$name},

            Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:
            
            Booking Details:
            
            Yacht Name: {$yatch->name}
            Location: {$yatch->location}
            Number of Guests: {$yatch->capacity}
            Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
            Yacht Price: AED {$booking->sub_total}
            Extra Products: AED {$booking->extra_product_prices}
            Discount: AED {$booking->discount}";
            // Add Extra Products if applicable
            if (!empty($booking->coupon_discount) && $booking->coupon_discount != 0) {
                $wp_message .= "
                Coupon Discount: AED {$booking->coupon_discount}";
            }
            $wp_message .= "
            VAT: AED {$booking->tax}
            Grand Total: AED {$booking->grand_total}
            
            Captain Details:
            
            Captain Name: {$yatch->captain_name}
            Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}
            
            Best regards,
            Beljwar Team";
        }
            
        // Now send the message using sendMessage function
        $response = $this->sendMessage('+'. $booking->dial_code . $booking->phone_number, $wp_message);
        Log::error('General Exception', [
            'message' => $response
        ]);
    } catch (\GuzzleHttp\Exception\RequestException $e) {
        // Catch and log Guzzle HTTP request exceptions
        Log::error('Guzzle Request Exception', [
            'message' => $e->getMessage(),
            'request' => $e->getRequest(),
            'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null
        ]);
    } catch (\Exception $e) {
        // Catch all other exceptions and log them
        Log::error('General Exception', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }

    return response()->json([
        'status' => (string) 1,
        'message' => "Notified successfully",
        'data' => (object) [],
        'errors' => (object) []
    ]);
  }

    public function get_bookings(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id = Auth::id();
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset =  ($page -1 ) * $limit;

            $settinngs = Setting::where(['meta_key'=>'call_number'])->get()->first();
            $call_number = $settinngs->meta_value??'';

            $list = Bookings::with(['package','yatch'])->where(['provider_user_id'=>$user_id]);

            if($request->status != ''){
                $list = $list->where(['booking_status'=>$request->status]);
            }

            if($request->from_date != ''){
                $list= $list->whereDate('booking_date','>=',date('Y-m-d',strtotime($request->from_date)));
            }
            if($request->to_date != ''){
                $list= $list->whereDate('booking_date','<=',date('Y-m-d',strtotime($request->to_date)));
            }

            $list=$list->orderBy('id','desc')->take($limit)->skip($offset)->get()->map(function($item) use($call_number){
                $item->call_number = $call_number;
                $item->booking_status_text =  get_booking_status_text($item->booking_status);
                
                $item->is_modify_request = ModifyRequest::where('booking_id', $item->id)->exists() ? 1 : 0;

                return $item;
            });
            $o_data['list'] = convert_all_elements_to_string($list->toArray());
            foreach($o_data['list']  as $k=>$v){
                if(empty($v['package'])){
                    $o_data['list'][$k]['package'] = (object)[];
                }

                if(empty($v['yatch'])){
                    $o_data['list'][$k]['yatch'] = (object)[];
                }
            }
        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }

    public function getProviders()
    {
        // Fetch all yatch providers
        $providers = Yatch::with('user')->get();

        // Format the response
        $formattedProviders = $providers->map(function ($yatch) {
            return [
                'id' => $yatch->id,
                'name' => $yatch->name . ' (' . $yatch->user->name . ')'
            ];
        });

        // Return the response as JSON
        return response()->json(['providers' => $formattedProviders]);
    }


    public function get_booking_details(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id = Auth::id();
            $booking_id = $request->booking_id;
            $settinngs = Setting::where(['meta_key'=>'call_number'])->get()->first();
            $call_number = $settinngs->meta_value??'';

            $list = Bookings::with(['package','package.images','yatch','yatch.photos','booking_addons','booking_addons.addon_product','booking_products','booking_products.product','category_texts','category_texts.category'=>function($q){
                $q->select(['id','name','image','remarks_title']);
            }])->where(['provider_user_id'=>$user_id,'id'=>$booking_id]);


            $list=$list->orderBy('id','desc')->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $data = $list->first();
                $data->call_number = $call_number;
                $data->booking_status_text =  get_booking_status_text($data->booking_status);
                $time1 = strtotime($data->slot_from);
                $time2 = strtotime($data->slot_to);
                if($data->slot_to == "00:00:00"){
                    $time2 = strtotime("23:59:59");
                }
                $difference = round(abs($time2 - $time1) / 3600,2);
                $data->hours = $difference;

                $data->is_modify_request = ModifyRequest::where('booking_id', $booking_id)->exists() ? 1 : 0;

                $o_data = convert_all_elements_to_string($data->toArray());
                if(empty($o_data['package'])){
                    $o_data['package'] = (object)[];
                }
                if(empty($o_data['yatch'])){
                    $o_data['yatch'] = (object)[];
                }
            }else{
                $message = "invalid booking id";
            }
        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }

    public function modify_request(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required',
            'request_title' =>'required',
            'remark'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id = Auth::id();
            $booking_id = $request->booking_id;
            $item = new ModifyRequest();
            $item->booking_id = $booking_id;
            $item->request_title = $request->request_title;
            $item->remark = $request->remark;
            $item->created_at= gmdate('Y-m-d H:i:s');
            $item->updated_at = gmdate('Y-m-d H:i:s');
            $item->save();
            $status = "1";
            $message =" modify request placed wait for admin review";
        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }

    public function delete_yatch(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data =[];
        $errors = [];
        $rules = [
            'id' => 'required'

        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id =  Auth::id();
            $check = Yatch::where(['id'=>$request->id])->get();
            if($check->count() > 0){
                $check=VendorPackage::where(['yatch_id'=>$request->id])->get();
                if($check->count() > 0){
                    $message = "Please remove the packages associated with this yatch first";
                }else{
                    Yatch::where(['id'=>$request->id])->delete();
                    $status = "1";
                    $message = "yatch deleted successfully";
                }
            }else{
                $message = "invalid request id passed";
            }


        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'data'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function getAllYachts()
    {

        $yatchtes = Yatch::get();

        $yachts = $yatchtes->map(function ($yacht) {
            return [
                'id' => $yacht->id,
                'name' => $yacht->name,
            ];
        });

        return response()->json($yachts);
    }

    public function getYachtsByUser($userId)
    {

        $yatchtes = Yatch::where('user_id', $userId)->get();

        if (!$yatchtes) {
            return response()->json(['error' => 'User not found'], 404);
        }

        $yachts = $yatchtes->map(function ($yacht) {
            return [
                'id' => $yacht->id,
                'name' => $yacht->name,
            ];
        });

        return response()->json($yachts);
    }
}
