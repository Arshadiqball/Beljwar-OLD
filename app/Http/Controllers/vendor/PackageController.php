<?php

namespace App\Http\Controllers\vendor;

use App\Models\Vendor\VendorPackage;
use App\Http\Controllers\Controller;
use App\Http\Middleware\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Vendor\VendorAddon;
use App\Models\Categories;
use App\Models\Vendor\Yatch;
use  App\Models\Facility;
use App\Models\Vendor\PackageProduct;
use App\Models\Vendor\Product;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\VendorPackageInclude;
use App\Models\Vendor\VendorUserDetail;
use Exception;
use Illuminate\Database\QueryException;

class PackageController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request , $type, $user_id)
    {
        // if (!get_user_permission('categories','r')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $name = $request->name ?? null;
        $sub_title = $request->sub_title ?? null;
        $vendor_id = $request->vendor_id ?? null;
        $yatch_id = $request->yatch_id ?? null;
        $price = $request->price ?? null;
        $offer_price = $request->offer_price ?? null;
        $categories = $request->categories ?? null;
        $addons = $request->addons ?? null;
        $facilities = $request->facilities ?? null;

        $page_heading = "Package";


        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }

        // Retrieve all package belonging to the logged-in user
        $packages_query = VendorPackage::with('user.vendor_details')->orderBy('id', 'desc');


        // if !isAdmin or the !$user_id is not all then add the user_id
        if (!isAdmin() || $user_id !== 'all') {

            $iUserId = isAdmin() ? $user_id : Auth::id();

            $packages_query->where('user_id', $iUserId);
        }



        if($user_id == 'all'){
            $vendors = VendorUserDetail::all();
            // get the addons
            $addons_master = collect([]);
            // Get the yatches data
            $yatches = collect([]);
            // Get product categories and their attached products
            $productCategories = collect([]);
            // Get the package includes for the user_id
            $package_includes = collect([]);
        }else{
            $vendors = [];
            // get the addons
            $addons_master = VendorAddon::where('user_id', $user_id)->get()->toArray();
            // Get the yatches data
            $yatches = Yatch::where('user_id', $user_id)->get();
            // Get product categories and their attached products
            $productCategories = $productCategoriesWithProducts = ProductCategory::with('products')->where('user_id', $user_id)->get();
            // Get the package includes for the user_id
            $package_includes = VendorPackageInclude::where('vendor_user_id', $user_id)->get();
        }

        $package_categories = Categories::GetFormatedCategories();

        // get the facility
        $facilities_master = Facility::get();

        if($name){
            $packages_query->where('name', 'like', '%' . $name . '%');
        }

        if($sub_title){
            $packages_query->where('captain_name', 'like', '%' . $sub_title . '%');
        }

        if($yatch_id){
            $packages_query->where('yatch_id', $yatch_id);
        }

        if($price){
            $packages_query->where('price', $price);
        }

        if($offer_price){
            $packages_query->where('offer_price', $offer_price);
        }

        if($categories){
            $packages_query->whereHas('categories', function($q) use ($categories){
                $q->where('category_id', $categories);
            });
        }
        if($addons){
            $packages_query->whereHas('addons', function($q) use ($addons){
                $q->where('addon_id', $addons);
            });
        }

        if($facilities){
            $packages_query->whereHas('facilities', function($q) use ($facilities){
                $q->where('facility_id', $facilities);
            });
        }

        $packages = $packages_query->paginate(10);

        // Calculate completion percentage for each package
        $packages->getCollection()->transform(function ($package) {
            // These are the fields that should not be nullable or empty
            $required_fields = [
                'name',
                'price',
                'category',
                'what_includes',
                'package_details',
                'departure_info',
                'return_info',
                'additional_info',
                'cancellation_policy',
                'faq_info',
                'help_info',
                'location',
                'starting_point',
                'duration',
                'start_date',
                'end_date',
                'start_time',
                'end_time',
                'yatch_id',
                'active' // Include the 'active' field in the required fields list
            ];

            $filled_fields = 0;

            // Check if required fields are filled and price is greater than 0
            foreach ($required_fields as $field) {
                if ($field === 'price') {
                    // Check if the price is not null, not empty, and greater than 0
                    if ($package->price && $package->price > 0) {
                        $filled_fields++;
                    }
                } elseif ($field === 'active') {
                    // If 'active' is 1, count it as filled
                    if ($package->active == 1) {
                        $filled_fields++;
                    }
                } elseif ($package->{$field} && !empty($package->{$field})) {
                    // Check all other fields for being filled and not empty
                    $filled_fields++;
                }
            }

            // Calculate the percentage based on how many fields are filled
            $total_fields = count($required_fields); // Total number of required fields
            $package->completion_percentage = ($filled_fields / $total_fields) * 100;

            return $package;
        });


        // Pass the yachts data to the view
        return view('vendor.package.list', compact('page_heading', 'packages', 'type', 'user_id', 'name' , 'sub_title' ,
        'vendor_id' , 'yatch_id' ,'price' , 'offer_price' ,'categories' , 'addons' , 'facilities' , 'vendors' , 'addons_master' , 'yatches' , 'package_categories' , 'productCategories' , 'package_includes', 'facilities_master'));
    }




    public function create($type, $user_id)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }
        $page_heading = "Add Package";
        $id = "";
        $name = "";
        $sub_title = "";
        $price = "";
        $offer_price = "";
        $addons = [];
        $categories = [];
        $facilities = [];
        $includes = [];
        $what_includes = "";
        $package_details = "";
        $departure_info = "";
        $return_info = "";
        $additional_info = "";
        $cancellation_policy = "";
        $faq_info = "";
        $help_info = "";
        $location = "";
        $starting_point = "";
        $yatch_id = "";
        $medias = [];
        $videos = [];
        $lattitude = null;
        $longitude = null;

        // get the package categories where deleted is 0
        $package_categories = Categories::GetFormatedCategories();

        if($user_id == 'all'){
            $vendors = VendorUserDetail::all();
            // get the addons
            $addons_master = collect([]);
            // Get the yatches data
            $yatches = collect([]);
            // Get product categories and their attached products
            $productCategories = collect([]);
            // Get the package includes for the user_id
            $package_includes = collect([]);
        }else{
            $vendors = [];
            // get the addons
            $addons_master = VendorAddon::where('user_id', $user_id)->get()->toArray();
            // Get the yatches data
            $yatches = Yatch::where('user_id', $user_id)->get();
            // Get product categories and their attached products
            $productCategories = $productCategoriesWithProducts = ProductCategory::with('products')->where('user_id', $user_id)->get();
            // Get the package includes for the user_id
            $package_includes = VendorPackageInclude::where('vendor_user_id', $user_id)->get();
        }

        // get the facility
        $facilities_master = Facility::get();

        $products = [];

        return view('vendor.package.create', compact('vendors', 'page_heading', 'id', 'categories', 'name', 'sub_title', 'price', 'offer_price', 'what_includes', 'package_details', 'departure_info', 'return_info', 'additional_info', 'cancellation_policy', 'faq_info', 'help_info', 'location', 'starting_point', 'yatch_id', 'medias', 'package_categories', 'user_id', 'type', 'addons', 'yatches', 'facilities', 'facilities_master', 'addons_master', 'productCategories', 'products', 'lattitude', 'longitude', 'videos', 'package_includes', 'includes'));
    }


    public function get_package_related_by_user_id($userId){
        $yatches = Yatch::where('user_id', $userId)->get();
        $addons_master = VendorAddon::where('user_id', $userId)->get()->toArray();
        $productCategories = $productCategoriesWithProducts = ProductCategory::with('products')->where('user_id', $userId)->get();
        $package_includes = VendorPackageInclude::where('vendor_user_id', $userId)->get();

        return response(compact('yatches','addons_master', 'productCategories'  , 'package_includes'));
    }


    public function edit($type, $user_id, $packageId)
    {
        // if (!get_user_permission('categories','c')) {
        //     return redirect()->route('admin.restricted_page');
        // }

        // if user id is not equals to the current logged-in user id, then check if it's not admin then redirect to restricted page
        if ($user_id != Auth::id() && Auth::user()->user_type_id !== 1) {
            return redirect()->route('admin.restricted_page');
        }


        // get the package by the id
        $package = VendorPackage::with(['products', 'categories'])->where('user_id', $user_id)->find($packageId);

        // Ready the $package->categories array id
        $package->categories = $package->categories->pluck('id')->toArray();

        // facility array id
        $package->facilities = $package->facilities->pluck('id')->toArray();

        // addons array id
        $package->addons = $package->addons->pluck('id')->toArray();

        // includes array id
        $package->includes = $package->includes->pluck('id')->toArray();

        $page_heading = "Edit Package";
        $id = $package->id;
        $name = $package->name;
        $sub_title = $package->sub_title;
        $price = $package->price;
        $offer_price = $package->offer_price;
        $categories = $package->categories;
        $facilities = $package->facilities;
        $products = $this->formatProductsArray($package->products);
        $addons = $package->addons;
        $what_includes = $package->what_includes;
        $package_details = $package->package_details;
        $departure_info = $package->departure_info;
        $return_info = $package->return_info;
        $additional_info = $package->additional_info;
        $cancellation_policy = $package->cancellation_policy;
        $faq_info = $package->faq_info;
        $help_info = $package->help_info;
        $location = $package->location;
        $lattitude = $package->lattitude;
        $longitude = $package->longitude;
        $starting_point = $package->starting_point;
        $yatch_id = $package->yatch_id;

        $includes = $package->includes;

        // Get images and videos media from static function
        $allMedias = PackageController::getImagesAndVideos($package->medias);

        $medias = $allMedias['images'];
        $videos = $allMedias['videos'];


        //dd($allMedias);


        // get the package categories where deleted is 0
        $package_categories = Categories::GetFormatedCategories();

        // get the addons
        $addons_master = VendorAddon::where('user_id', $user_id)->get()->toArray();

        // Get the yatches data
        $yatches = Yatch::where('user_id', $user_id)->get();

        // get the facility
        $facilities_master = Facility::get();

        // Get product categories and their attached products
        $productCategories = $productCategoriesWithProducts = ProductCategory::with('products')->where('user_id', $user_id)->get();

        // Get the package includes for the user_id
        $package_includes = VendorPackageInclude::where('vendor_user_id', $user_id)->get();

        $vendors = VendorUserDetail::all();
        $vendor_id = $user_id;

        return view('vendor.package.create', compact('page_heading', 'id', 'categories', 'name', 'sub_title', 'price', 'what_includes', 'package_details', 'departure_info', 'return_info', 'additional_info', 'cancellation_policy', 'faq_info', 'help_info', 'location', 'starting_point', 'yatch_id', 'medias', 'package_categories', 'user_id', 'type', 'addons', 'yatches', 'facilities', 'facilities_master', 'addons_master', 'products', 'productCategories', 'offer_price', 'lattitude', 'longitude', 'videos', 'includes', 'package_includes','vendors','vendor_id'));
    }


    private function formatProductsArray($products)
    {
        $formattedProducts = [];
        foreach ($products as $product) {
            $formattedProducts[$product->product_id] = [
                'included' => $product->included,
                'product_id' => $product->product_id
            ];
        }
        return $formattedProducts;
    }

    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        /**
         * Array containing uploaded media files.
         *
         * Example structure of each element:
         * [
         *     'name' => 'example.mp4', // Name of the uploaded file
         *     'type' => 'image' | 'video',    // media type
         * ]
         *
         * @var array
         */
        $newUploadedMedias = [];

        // Function to delete the new uploaded media
        $deleteNewUploadedMedias = function () use ($newUploadedMedias) {
            foreach ($newUploadedMedias as $media) {
                deleteFileNew($media['name'], 'packages');
            }
        };

        $returnResponse = function ($status, $message, $errors = [], $data = null) {

            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };


        try {

            $rules = [
                'name' => 'required',
                'categories' => 'required',
                'facilities' => 'required',
                'price' => 'required',
                'what_includes' => 'required',
                'package_details' => 'required',
                'departure_info' => 'required',
                'return_info' => 'required',
                'additional_info' => 'required',
                'cancellation_policy' => 'required',
                'faq_info' => 'required',
                'help_info' => 'required',
                'txt_location' => 'required',
                'location' => 'required',
                'yatch_id' => 'required',
                'user_id' => 'required',
                'newMedias.*' => 'image|mimes:jpeg,png,jpg',
                'newVidMedias.*' => 'mimes:mp4'

            ];

            if($request->user_id == 'all'){
                $rules['vendor_id'] = 'required';
            }

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                $status = "0";
                $message = "Validation error occurred";
                $errors = $validator->messages();
            } else {




                $package = null;
                $userId = $request->user_id;
                if($userId === 'all'){
                    $userId = $request->vendor_id;
                }

                if ($request->id) {
                    // Update existing package
                    $package = VendorPackage::where('user_id', $userId)->find($request->id);
                    if (!$package) {
                        $status = "0";
                        $message = "Package not found";
                        return $returnResponse($status, $message);
                    }
                }



                // ------------ Upload media, we are doing outside the transaction so save the db lock time to increase the performance ----------


                // if package is found then loop through the $package->medias and detect if the media is image or vide by the filename and ready the video and images count

                $dbVideoCount = 0;
                $dbImageCount = 0;


                // If package is found then get the images and videos count
                if ($package) {

                    $allMedias  = PackageController::getImagesAndVideos($package->medias);
                    $dbVideoCount = count($allMedias['videos']);
                    $dbImageCount = count($allMedias['images']);
                }


                // If have the new images then Process and store images and save to the array
                if ($request->hasFile('newMedias')) {
                    $maxImages = 5;

                    foreach ($request->file('newMedias') as $photo) {
                        if ($dbImageCount < $maxImages) {
                            $response = single_image_upload($photo, 'packages', 'image');
                            if ($response['status']) {

                                $newUploadedMedias[] = [
                                    'name' => $response['link'],
                                    'file_type' => 'image'
                                ];

                                $dbImageCount++;
                            }
                        } else {
                            break;
                        }
                    }
                }

                // If have the new videos then Process and store medias and save to the array
                if ($request->hasFile('newVidMedias')) {
                    $maxImages = 5;

                    foreach ($request->file('newVidMedias') as $video) {
                        if ($dbVideoCount < $maxImages) {
                            $response = single_image_upload($video, 'packages', 3000); // specified the max allowed mb
                            if ($response['status']) {

                                $newUploadedMedias[] = [
                                    'name' => $response['link'],
                                    'file_type' => 'video'
                                ];

                                $dbVideoCount++;
                            }
                        } else {
                            break;
                        }
                    }
                }

                // -----------------------------------------------------------------------------


                // Start the transaction
                DB::beginTransaction();


                // If the $package is not found then create a new package
                if (!$package) {
                    $package = new VendorPackage();
                    $package->user_id = $userId;
                }


                // Extract the long and lat from the location
                $lat = "";
                $long = "";
                if ($request->location) {
                    $location = explode(",", $request->location);
                    $lat = $location[0];
                    $long = $location[1];
                }

                // Set the attributes
                $package->name = $request->name;
                $package->price = $request->price;
                $package->offer_price = $request->offer_price;
                // $package->categories = implode(",", $request->categories);
                // $package->facilities = implode(",", $request->facilities);
                // $package->addons = implode(",", $request->addons);
                $package->what_includes = $request->what_includes;
                $package->package_details = $request->package_details;
                $package->departure_info = $request->departure_info;
                $package->return_info = $request->return_info;
                $package->additional_info = $request->additional_info;
                $package->cancellation_policy = $request->cancellation_policy;
                $package->faq_info = $request->faq_info;
                $package->help_info = $request->help_info;
                $package->location = $request->txt_location;
                $package->lattitude = $lat;
                $package->longitude = $long;
                $package->starting_point = $request->txt_starting_point;
                $package->yatch_id = $request->yatch_id;
                $package->sub_title = $request->sub_title ?? "";

                // Save the package to the database
                $package->save();


                // Sync the attached data
                $package->categories()->sync($request->categories);
                $package->facilities()->sync($request->facilities);
                $package->addons()->sync($request->addons);
                $package->includes()->sync($request->includes);



                // if products_changed and have the products Loop through the $request->products and save them to the database
                if ($request->products_changed && $request->products) {

                    // Delete all associated products from the package
                    $package->products()->delete();


                    foreach ($request->products as $prodId => $product) {

                        // If the product active value is 1 then the product is included in the package
                        if ($product['active'] == 1) {

                            // Create and save new product instance
                            $newProduct = new PackageProduct();
                            $newProduct->included = $product['included'];
                            $newProduct->product_id = $prodId;
                            $newProduct->package_id = $package->id;

                            // Save the package product to the database
                            $newProduct->save();
                        }
                    }
                }


                // If have the upload medias then Loop through the $newUploadedMedias and save them to the database
                if ($newUploadedMedias) {
                    foreach ($newUploadedMedias as $media) {
                        $package->medias()->create(['filename' => $media['name'],'file_type'=>$media['file_type']]);
                    }
                }


                $status = "1";
                $message = "Packages " . ($request->id ? "updated" : "added") . " successfully";

                DB::commit();

                return $returnResponse($status, $message);
            }

            echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
        } catch (QueryException $e) {
            Db::rollBack();
            $deleteNewUploadedMedias();
            return response()->error("SQL Error", $e);
        } catch (Exception $e) {
            DB::rollBack();
            $deleteNewUploadedMedias();
            return response()->error("Some Error accured", $e->getMessage());
        }
    }


    public function delete_image(Request $request)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };

        $validator = Validator::make($request->all(), [
            'imageId' => 'required',
            'packageId' => 'required',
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

            // Find the package by the id and user_id
            $package = VendorPackage::where('id', $request->packageId)
                ->where('user_id', $userId)
                ->first();

            $media = $package->medias()->find($request->imageId);

            if ($media) {

                if ($media->delete()) {
                    deleteFileNew($media->filename, 'packages');
                };


                $status = "1";
                $message = "Media deleted successfully";
            } else {
                $status = "0";
                $message = "Media not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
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
        if (VendorPackage::where('id', $request->id)->where('user_id', $user_id)->update(['active' => $request->status])) {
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


    // Delete the package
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

            // Find the package by the id and user_id
            $package = VendorPackage::where('id', $request->itemId)
                ->where('user_id', $userId)
                ->first();

            if ($package) {
                $package->delete();
                $status = "1";
                $message = "Package deleted successfully";
            } else {
                $status = "0";
                $message = "Package not found";
            }
        }

        echo $returnResponse($status, $message, $errors);
    }

    // helping function on which we pass the package->medias and get the array for the images and videos
    public static function getImagesAndVideos($medias)
    {
        $images = [];
        $videos = [];
        foreach ($medias as $media) {
            $ext = pathinfo($media->filename, PATHINFO_EXTENSION);
            if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $images[] = $media;
            } else if (in_array($ext, ['mp4'])) {
                $videos[] = $media;
            }
        }

        return ['images' => $images, 'videos' => $videos];
    }


    // api get packages by the category id, the colun categories in the database is a comma separated string so search all possible categories
    public function apiGetPackagesByCategory(Request $request)
    {

         // validate the id
         $validator = Validator::make($request->all(), [
            'category_id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->error("Validation error occurred", $validator->messages());
        }

        $categoryId = $request->category_id;


        // Find the package by the id and categoryId, using the VendorPackage->categories() relationship
        $packages =  VendorPackage::with('vendor.vendor_details','medias', 'yatch.photos', 'facilities', 'categories')
            ->whereHas('categories', function ($query) use ($categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->paginate(10);


        $message = "Packages found";


        $packages = convert_all_elements_to_string($packages->toArray());

        return response()->success($message, $packages);
    }

    // api get package by the id with all the details and all relations
    public function apiGetPackageById(Request $request)
    {

        // validate the id
        $validator = Validator::make($request->all(), [
            'id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->error("Validation error occurred", $validator->messages());
        }

        $packageId = $request->id;

        // Find the package by the id and user_id
        $package = VendorPackage::with('medias', 'products.product', 'addons', 'yatch.photos', 'facilities', 'categories')
            ->find($packageId);


        // If the package is not found
        if (!$package) {
            return response()->error("Package not found");
        }

        $message = "Package found";

        $package = convert_all_elements_to_string($package->toArray());

        return response()->success($message, $package);
    }
}
