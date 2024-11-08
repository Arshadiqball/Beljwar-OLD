<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Models\VendorPackageCategories;
use App\Models\VendorPackageFacilities;
use App\Models\YachtAttachFacitities;
use App\Models\Categories;
use App\Models\WishList;
use App\Models\Vendor\YachtOffer;
use App\Models\Vendor\Yatch;
use App\Models\Vendor\VendorPackage;
use App\Models\YachTimeSchedules;
use App\Models\YatchNormalRates;
use App\Models\SpecialDayRates;
use App\Models\TodayRates;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\Product;
use App\Models\Vendor\PackageProduct;
use Illuminate\Support\Facades\Auth;
use App\Models\Coupons;
use App\Models\CouponPackages;
use App\Models\CouponYatches;
use App\Models\CouponCategories;
use App\Models\Bookings;
use App\Models\CategoryTexts;
use App\Models\BookingProducts;
use App\Models\BookingAddons;
use Carbon\Carbon;

use App\Models\TempBookingAddons;
use App\Models\TempBookingProducts;
use App\Models\TempBookings;
use App\Models\TempCategoryTexts;
use App\Models\User;
use App\Models\WalletHistory;
use DB,Validator,DateTime;
use Illuminate\Support\Facades\Hash;
use App\Services\WhatsAppService;

class HomeApiController extends Controller
{
    protected $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    //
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
    public function index(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
    
        // Fetch active package categories
        $package_categories = Categories::where(['active' => 1])
                                        ->select(['id', 'name', 'image', 'banner_image'])
                                        ->orderBy('name', 'desc')
                                        ->limit(10)
                                        ->get();
        $o_data['package_categories'] = convert_all_elements_to_string($package_categories->toArray());
    
        // Fetch active offers
        $offers = YachtOffer::where(['status' => 1])->orderBy('id','desc')->limit(5)->get();
        $o_data['offers'] = convert_all_elements_to_string($offers->toArray());
    
        // Fetch special yachts that have normal rates and at least one available day
        $special_yatchs = Yatch::with(['photos:id,yatch_id,filename', 'user.vendorUserDetail'])
                               ->whereHas('normal_rates')
                               ->where('active', 1)
                               ->where('show_in_special_yatches', 1)
                               ->where(function($query) {
                                    // Ensure at least one day is available
                                    $query->where('is_sunday_available', 1)
                                          ->orWhere('is_monday_available', 1)
                                          ->orWhere('is_tuesday_available', 1)
                                          ->orWhere('is_wednesday_available', 1)
                                          ->orWhere('is_thursday_available', 1)
                                          ->orWhere('is_friday_available', 1)
                                          ->orWhere('is_saturday_available', 1);
                                })
                               ->inRandomOrder()
                               ->limit(10)
                               ->get();
        $o_data['special_yatchs'] = convert_all_elements_to_string($special_yatchs->toArray());
    
        // Fetch random yachts that have normal rates and at least one available day
        $random_yatchs = Yatch::with(['photos:id,yatch_id,filename', 'user.vendorUserDetail'])
                              ->whereHas('normal_rates')
                              ->where('active', 1)
                              ->where(function($query) {
                                    // Ensure at least one day is available
                                    $query->where('is_sunday_available', 1)
                                          ->orWhere('is_monday_available', 1)
                                          ->orWhere('is_tuesday_available', 1)
                                          ->orWhere('is_wednesday_available', 1)
                                          ->orWhere('is_thursday_available', 1)
                                          ->orWhere('is_friday_available', 1)
                                          ->orWhere('is_saturday_available', 1);
                                })
                              ->inRandomOrder()
                              ->limit(10)
                              ->get();
        $o_data['random_yatchs'] = convert_all_elements_to_string($random_yatchs->toArray());
    
        // Fetch vendor packages with offer prices less than the original price
        $packages = VendorPackage::with([
            'user' => function($q) {
                $q->select(['id', 'name', 'email', 'dial_code', 'phone']);
            }, 'user.vendorUserDetail', 'images', 'facilities'
        ])
        ->whereColumn('offer_price', '<', 'price')
        ->where(['active' => 1, 'is_published' => 1])
        ->whereHas('yatch', function($query) {
            $query->where('active', 1); 
        })
        ->take(10)
        ->get();
        $o_data['packages'] = convert_all_elements_to_string($packages->toArray());
    
        return response()->json(['status' => (string)$status, 'message' => $message, 'oData' => (object)$o_data, 'errors' => (object)$errors]);
    }    

    public function get_offers(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $page  = $request->page??1;
        $limit = $request->limit??10;
        $offset = ($page - 1) * $limit;


        $offers = YachtOffer::where(['status'=>1])->take($limit)->skip($offset)->get();
        if($offers->count() > 0){
            $o_data['list'] = convert_all_elements_to_string($offers->toArray());
            $message = "data fetched successfully";
        }else{
            $message = "no data to  list";
        }

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function package_search(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $page  = $request->page??1;
        $limit = $request->limit??10;
        $offset = ($page - 1) * $limit;
        $lattitude = $request->lattitude;
        $longitude=$request->longitude;
            $capacity = $request->capacity??'';
        $date = ($request->date != '')?date('Y-m-d',strtotime($request->date)):'';
        $time = ($request->time != '')?date('H:i:s',strtotime($request->time)):'';
        $categtory_ids = $request->category_id??'';
        $has_offer = $request->has_offer??0;
        $rating  = $request->rating??0;
        $search_text = $request->search_text??'';
        $facilities = $request->facilities;
        if($facilities){
            $facilities = explode(",",$facilities);
        }
        $sort = $request->sort??'';
        $yatch_id = $request->yatch_id;

        $user_id= $this->getUser($request);
        $list= VendorPackage::with([
            'user'=>function($q){
                $q->select(['id','name','email','dial_code','phone']);
            },'user.vendorUserDetail',
            'images','facilities'])->where(['vendor_packages.active'=>1, 'is_published'=>1])
            ->whereHas('yatch', function($query) {
                $query->where('active', 1); 
            })->join('yatches', 'vendor_packages.yatch_id', '=', 'yatches.id')->select(['vendor_packages.*','yatches.capacity']);
        if($lattitude != '' && $longitude != ''){
            $distance =
                "6371 * acos (
                cos ( radians( CAST (vendor_packages.lattitude AS double precision) ) )
                * cos( radians( CAST ({$lattitude} AS double precision) ) )
                * cos( radians( CAST ({$longitude} AS double precision) ) - radians( CAST (vendor_packages.longitude AS double precision) ) )
                + sin ( radians( CAST (vendor_packages.lattitude AS double precision) ) )
                * sin( radians ( CAST ({$lattitude} AS double precision) ) )
            )";
            $list = $list->selectRaw("$distance as distance");
        }else{
            $list=$list->selectRaw("'' as distance");
        }
        if($date){
            $list= $list->whereHas('yatch',function($q) use($date){
                $dayName = strtolower(date('l', strtotime($date)));
                $day = date('D',strtotime($date));
                $field = "is_{$dayName}_available";
                $q->where($field,'=',1);
            });
        }
        if($time){
            $list= $list->whereHas('yatch',function($q) use($date,$time){
                if($date){
                    $day = date('D',strtotime($date));
                    $q->whereIn('id',YachTimeSchedules::where(['day'=>strtolower($day)])->where('slot','>=',$time)->select('yatch_id'));
                }else{
                    $q->whereIn('id',YachTimeSchedules::where('slot','>=',$time)->select('yatch_id'));
                }


            });
        }
        if($capacity !=''){
            $list= $list->whereHas('yatch',function($q) use($capacity){
                //$q->where('capacity','>= ',$capacity);
                $q->whereRaw('CAST(capacity AS INTEGER) >= ?', [(int) $capacity]);
            });
        }
        if($has_offer == 1){
            $list = $list->whereColumn('offer_price', '<', 'price');
        }
        if($categtory_ids != ''){
            $categtory_ids = explode(",",$categtory_ids);
            if(!empty($categtory_ids)){
                $list = $list->whereIn('vendor_packages.id',VendorPackageCategories::whereIn('category_id',$categtory_ids)->select('vendor_package_id'));
            }
        }
        if($rating){
            $list= $list->where('avg_rating','>=',$rating);
        }
        if($facilities){
            //$list = $list->whereIn('vendor_packages.id',VendorPackageFacilities::whereIn('facility_id',$facilities)->select('vendor_package_id'));
            foreach ($facilities as $facilityId) {
                $list = $list->whereHas('facilities', function ($q) use ($facilityId) {
                    $q->where('facility_id', $facilityId);
                });
            }
        }
        if($search_text){
            $list = $list->where(function($q) use($search_text){
                $search_text = strtolower($search_text);
                $q->whereRaw("vendor_packages.name ilike ?", ['%' . $search_text . '%'])
                ->orWhereRaw("vendor_packages.location ilike ?", ['%' . $search_text . '%']);
            });
        }
        if($yatch_id){
            $list= $list->where(['yatch_id'=>$yatch_id]);
        }
        $list= $list->addSelect(['is_wishlisted'=>WishList::selectRaw("count(id)")->where(['user_id'=>$user_id])->whereColumn('package_id','vendor_packages.id')]);
        //price_low_to_high,price_high_to_low,rating_low_to_high,rating_hight_to_low,distance_low_to_high,distance_high_to_low,capacity_low_to_high,capacity_high_to_low
        switch ($sort) {
            case 'rating_low_to_high':
                //$list = $list->orderBy('avg_rating','asc');
                $list = $list->orderBy(\DB::raw('CAST(vendor_packages.avg_rating AS DOUBLE PRECISION)'), 'asc');

                break;
            case 'rating_high_to_low':
                //$list = $list->orderBy('avg_rating','desc');
                $list = $list->orderBy(\DB::raw('CAST(vendor_packages.avg_rating AS DOUBLE PRECISION)'), 'desc');
                break;
            case 'distance_low_to_high':
                $list = $list->orderBy('distance','asc');
                break;
            case 'distance_high_to_low':
                $list = $list->orderBy('distance','desc');
                break;
            case 'capacity_low_to_high':
                $list = $list->orderBy(\DB::raw('CAST(yatches.capacity AS INTEGER)'), 'asc');
                break;
            case 'capacity_high_to_low':
                $list = $list->orderBy(\DB::raw('CAST(yatches.capacity AS INTEGER)'), 'desc');
                break;
            case 'price_low_to_high':
                $list = $list->orderBy('price','asc');
                break;
            case 'price_high_to_low':
                $list = $list->orderBy('price','desc');
                break;
            default:
                $list = $list->orderBy('vendor_packages.id','desc');
                break;
        }
        if(!$sort){
            $list = $list->orderBy('vendor_packages.id','desc');
        }
        $list= $list->take($limit)->skip($offset)->get();

        if($list->count() > 0){
            $status = "1";
            $message = "data fetched successfully";
            $o_data['list'] = convert_all_elements_to_string($list->toArray());
        }else{
            $message = "no data to list";
        }


        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function package_search_auto_suggest(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $page  = $request->page??1;
        $limit = $request->limit??10;
        $offset = ($page - 1) * $limit;
        $lattitude = $request->lattitude;
        $longitude=$request->longitude;
        $capacity = $request->capacity??'';
        $date = ($request->date != '')?date('Y-m-d',strtotime($request->date)):'';
        $time = ($request->time != '')?date('H:i:s',strtotime($request->time)):'';
        $categtory_ids = $request->category_id??'';
        $has_offer = $request->has_offer??0;
        $rating  = $request->rating??0;
        $search_text = $request->search_text??'';
        $facilities = $request->facilities;
        if($facilities){
            $facilities = explode(",",$facilities);
        }
        $sort = $request->sort??'';
        $yatch_id = $request->yatch_id;

        $user_id= $this->getUser($request);
        \DB::enableQueryLog();
        $list= VendorPackage::where(['vendor_packages.active'=>1, 'is_published'=>1])->select(['vendor_packages.id','vendor_packages.name','vendor_packages.location']);
        $loc_list= VendorPackage::where(['vendor_packages.active'=>1, 'is_published'=>1])->select(['vendor_packages.id','vendor_packages.name','vendor_packages.location']);
        if($lattitude != '' && $longitude != ''){
            $distance =
                "6371 * acos (
                cos ( radians( CAST (lattitude AS double precision) ) )
                * cos( radians( CAST ({$lattitude} AS double precision) ) )
                * cos( radians( CAST ({$longitude} AS double precision) ) - radians( CAST (longitude AS double precision) ) )
                + sin ( radians( CAST (lattitude AS double precision) ) )
                * sin( radians ( CAST ({$lattitude} AS double precision) ) )
            )";
            $list = $list->selectRaw("$distance as distance")->orderBy('distance','asc');
            $loc_list = $loc_list->selectRaw("$distance as distance")->orderBy('distance','asc');
        }else{
            $list=$list->selectRaw("'' as distance");
            $loc_list=$loc_list->selectRaw("'' as distance");
        }
        if($date){
            $list= $list->whereHas('yatch',function($q) use($date){
                $dayName = strtolower(date('l', strtotime($date)));
                $day = date('D',strtotime($date));
                $field = "is_{$dayName}_available";
                $q->where($field,'=',1);
            });
            $loc_list= $loc_list->whereHas('yatch',function($q) use($date){
                $dayName = strtolower(date('l', strtotime($date)));
                $day = date('D',strtotime($date));
                $field = "is_{$dayName}_available";
                $q->where($field,'=',1);
            });
        }
        if($time){
            $list= $list->whereHas('yatch',function($q) use($date,$time){
                if($date){
                    $day = date('D',strtotime($date));
                    $q->whereIn('id',YachTimeSchedules::where(['day'=>strtolower($day)])->where('slot','>=',$time)->select('yatch_id'));
                }else{
                    $q->whereIn('id',YachTimeSchedules::where('slot','>=',$time)->select('yatch_id'));
                }


            });
            $loc_list= $loc_list->whereHas('yatch',function($q) use($date,$time){
                if($date){
                    $day = date('D',strtotime($date));
                    $q->whereIn('id',YachTimeSchedules::where(['day'=>strtolower($day)])->where('slot','>=',$time)->select('yatch_id'));
                }else{
                    $q->whereIn('id',YachTimeSchedules::where('slot','>=',$time)->select('yatch_id'));
                }


            });
        }
        if($capacity !=''){
            $list= $list->whereHas('yatch',function($q) use($capacity){
                $q->where('capacity','>=',$capacity);
            });
            $loc_list= $loc_list->whereHas('yatch',function($q) use($capacity){
                $q->where('capacity','>=',$capacity);
            });
        }
        if($has_offer == 1){
            $list = $list->whereColumn('offer_price', '<', 'price');
            $loc_list = $loc_list->whereColumn('offer_price', '<', 'price');
        }
        if($categtory_ids != ''){
            $categtory_ids = explode(",",$categtory_ids);
            if(!empty($categtory_ids)){
                $list = $list->whereIn('id',VendorPackageCategories::whereIn('category_id',$categtory_ids)->select('vendor_package_id'));
                $loc_list = $loc_list->whereIn('id',VendorPackageCategories::whereIn('category_id',$categtory_ids)->select('vendor_package_id'));
            }
        }
        if($rating){
            $list= $list->where('avg_rating','>=',$rating);
            $loc_list= $loc_list->where('avg_rating','>=',$rating);
        }
        if($facilities){
            $list = $list->whereIn('id',VendorPackageFacilities::whereIn('facility_id',$facilities)->select('vendor_package_id'));
            $loc_list = $loc_list->whereIn('id',VendorPackageFacilities::whereIn('facility_id',$facilities)->select('vendor_package_id'));
        }
        
        if ($search_text) {
            // Apply name search to $list only
            $list = $list->where(function ($q) use ($search_text) {
                $search_text = strtolower($search_text);
                $q->whereRaw("name ILIKE ?", ['%' . $search_text . '%']);
            });
        
            // Apply location search to $loc_list only
            $loc_list = $loc_list->where(function ($q2) use ($search_text) {
                $search_text = strtolower($search_text);
                $q2->whereRaw("location ILIKE ?", ['%' . $search_text . '%']);
            });
        }
        if($yatch_id){
            $list= $list->where(['yatch_id'=>$yatch_id]);
            $loc_list= $loc_list->where(['yatch_id'=>$yatch_id]);
        }

        //price_low_to_high,price_high_to_low,rating_low_to_high,rating_hight_to_low,distance_low_to_high,distance_high_to_low,capacity_low_to_high,capacity_high_to_low
        switch ($sort) {
            case 'rating_low_to_high':
                $list = $list->orderBy('avg_rating','asc');
                $loc_list = $loc_list->orderBy('avg_rating','asc');
                break;
            case 'rating_high_to_low':
                $list = $list->orderBy('avg_rating','desc');
                $loc_list = $loc_list->orderBy('avg_rating','desc');
                break;
            case 'distance_low_to_high':
                $list = $list->orderBy('distance','asc');
                $loc_list = $loc_list->orderBy('distance','asc');
                break;
            case 'distance_high_to_low':
                $list = $list->orderBy('distance','desc');
                $loc_list = $loc_list->orderBy('distance','desc');
                break;
            case 'capacity_low_to_high':
                $list = $list->join('yatches', 'vendor_packages.yatch_id', '=', 'yatches.id')
                             ->orderBy('yatches.capacity', 'asc');
                $loc_list = $loc_list->join('yatches', 'vendor_packages.yatch_id', '=', 'yatches.id')
                             ->orderBy('yatches.capacity', 'asc');
                break;
            case 'capacity_high_to_low':
                $list = $list->join('yatches', 'vendor_packages.yatch_id', '=', 'yatches.id')
                             ->orderBy('yatches.capacity', 'desc');
                $loc_list = $loc_list->join('yatches', 'vendor_packages.yatch_id', '=', 'yatches.id')
                             ->orderBy('yatches.capacity', 'desc');
                break;
            case 'price_low_to_high':
                $list = $list->orderBy('price','asc');
                $loc_list = $loc_list->orderBy('price','asc');
                break;
            case 'price_high_to_low':
                $list = $list->orderBy('price','desc');
                $loc_list = $loc_list->orderBy('price','desc');
                break;
            default:
                $list = $list->orderBy('id','desc');
                $loc_list = $loc_list->orderBy('id','desc');
                break;
        }
        $list= $list->take($limit)->skip($offset)->get();
        $loc_list= $loc_list->take($limit)->skip($offset)->get();
        
        $list_categories = Categories::orderBy('name','asc')->select(['id','name'])->whereIn('id',VendorPackageCategories::select('category_id'));
        $list_categories = $list_categories->where(function ($q) use ($search_text) {
                $search_text = strtolower($search_text);
                $q->whereRaw("name ILIKE ?", ['%' . $search_text . '%']);
            });
        $list_categories = $list_categories->get();
        //dd(\DB::getQueryLog());
        //printr($list->toArray());
        if($list->count() > 0 || $loc_list->count() > 0 || $list_categories->count() > 0){
            $status = "1";
            $message = "data fetched successfully";
            $o_data['list'] = convert_all_elements_to_string($list->toArray());
            $o_data['location_list'] = convert_all_elements_to_string($loc_list->toArray());
            $o_data['category_list'] = convert_all_elements_to_string($list_categories->toArray());
        }else{
            $message = "no data to list";
        }


        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function toggle_wishlist(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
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
            $user_id= $this->getUser($request);
            if($user_id == 0){
                $message = "session expired please login to continue";
                return response()->json([
                    'status' => (string)$status,
                    'message' => $message,
                    'data' => (object)$o_data,
                    'errors' => (object)$errors
                ],401);
            }
            $check = WishList::where(['user_id'=>$user_id,'package_id'=>$request->package_id])->get();
            if($check->count() > 0){
                WishList::where(['user_id'=>$user_id,'package_id'=>$request->package_id])->delete();
                $status ="1";
                $message = "Removed from wishlist";
            }else{
                $item= new WishList();
                $item->user_id = $user_id;
                $item->type='package';
                $item->package_id = $request->package_id;
                $item->created_at = gmdate('Y-m-d H:i:s');
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
                $status = "1";
                $message = "Added to wishlist";
            }

        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }

    public function get_wish_list(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $o_data['list'] = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id= $this->getUser($request);
            if($user_id == 0){
                $message = "session expired please login to continue";
                return response()->json([
                    'status' => (string)$status,
                    'message' => $message,
                    'data' => (object)$o_data,
                    'errors' => (object)$errors
                ],401);
            }
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;

            $list = WishList::with(['package','package.user'=>function($q){
                $q->select(['id','name','email','dial_code','phone']);
            },'package.user.vendorUserDetail',
            'package.images','package.facilities'])->where(['user_id'=>$user_id])
            ->whereHas('package', function($query) {
                $query->where(['active' => 1, 'is_published' => 1]); 
            })
            ->whereHas('package.yatch', function($query) {
                $query->where('active', 1); 
            })->orderBy('id','desc')->take($limit)->skip($offset)->get();
            
            if($list->count() > 0){
                $message = "data fetched successfully";
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
            }else{
                $message = "no data to list";
            }
        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }
    public function yatch_search(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
    
        $page  = $request->page ?? 1;
        $limit = $request->limit ?? 10;
        $offset = ($page - 1) * $limit;
        $lattitude = $request->lattitude;
        $longitude = $request->longitude;
        $capacity = $request->capacity ?? '';
        $is_special_yatch = $request->is_special_yatch ?? '';
    
        $rating  = $request->rating ?? 0;
        $search_text = $request->search_text ?? '';
        $facilities = $request->facilities;
        if ($facilities) {
            $facilities = explode(",", $facilities);
        }
        $sort = $request->sort ?? '';
    
        $user_id = $this->getUser($request);
    
        // Yatch query with conditions
        $list = Yatch::with([
            'user' => function ($q) {
                $q->select(['id', 'name', 'email', 'dial_code', 'phone']);
            }, 
            'user.vendorUserDetail',
            'photos', 
            'facilities',
            'normal_rates' => function ($q) {
                $q->orderBy('morning_rate', 'asc')->where('morning_rate', '>', 0)->limit(1);
            }
        ])
        ->whereHas('normal_rates')
        ->where('active', 1)
        ->where(function($query) {
            // Ensure at least one day is available
            $query->where('is_sunday_available', 1)
                  ->orWhere('is_monday_available', 1)
                  ->orWhere('is_tuesday_available', 1)
                  ->orWhere('is_wednesday_available', 1)
                  ->orWhere('is_thursday_available', 1)
                  ->orWhere('is_friday_available', 1)
                  ->orWhere('is_saturday_available', 1);
        })
        ->select(['*']);
    
        // Distance filtering based on provided latitude and longitude
        if ($lattitude != '' && $longitude != '') {
            $distance = "
                6371 * acos (
                cos ( radians( CAST (latitude AS double precision) ) )
                * cos( radians( CAST ({$lattitude} AS double precision) ) )
                * cos( radians( CAST ({$longitude} AS double precision) ) - radians( CAST (longitude AS double precision) ) )
                + sin ( radians( CAST (latitude AS double precision) ) )
                * sin( radians ( CAST ({$lattitude} AS double precision) ) )
            )";
            $list = $list->selectRaw("$distance as distance");
        } else {
            $list = $list->selectRaw("'' as distance");
        }
    
        // Find the nearest available date based on available days (if no date is passed)
        if (!$request->date) {
            $nearestAvailableDay = $this->getNearestAvailableDate($list); // Get the nearest available date from now
            $dayName = strtolower($nearestAvailableDay['dayName']);
            $nearestDate = $nearestAvailableDay['date'];
            $field = "is_{$dayName}_available";
            $list = $list->where($field, '=', 1);
        }
    
        // Filter by time slot availability
        if ($request->time) {
            $time = date('H:i:s', strtotime($request->time));
            $list = $list->whereIn('id', YachTimeSchedules::where('slot', '>=', $time)->select('yatch_id'));
        }
    
        // Filter by capacity
        if ($capacity != '') {
            //$list = $list->where('capacity', '>=', $capacity);
            $list = $list->whereRaw('CAST(capacity AS INTEGER) >= ?', [(int) $capacity]);
        }
    
        // Filter by special yacht flag
        if ($is_special_yatch != '') {
            $list = $list->where('show_in_special_yatches', $is_special_yatch);
        }
    
        // Filter by rating
        if ($rating) {
            $list = $list->where('avg_rating', '>=', $rating);
        }
    
        // Filter by facilities
        if ($facilities) {
            //$list = $list->whereIn('id', YachtAttachFacitities::whereIn('facility_id', $facilities)->select('yacht_id'));
            foreach ($facilities as $facilityId) {
                $list = $list->whereHas('facilities', function ($q) use ($facilityId) {
                    $q->where('facility_id', $facilityId);
                });
            }
        }
    
        // Filter by search text (name or location)
        if ($search_text) {
            $list = $list->where(function ($q) use ($search_text) {
                $search_text = strtolower($search_text);
                $q->whereRaw("name ilike ?", ['%' . $search_text . '%'])
                  ->orWhereRaw("location ilike ?", ['%' . $search_text . '%']);
            });
        }
    
        // Add wish list status
        $list = $list->addSelect(['is_wishlisted' => WishList::selectRaw("count(id)")
                                          ->where(['user_id' => $user_id])
                                          ->whereColumn('yatch_id', 'yatches.id')]);
    
        // Sorting options
        switch ($sort) {
            case 'rating_low_to_high':
                $list = $list->orderBy('avg_rating', 'asc');
                break;
            case 'rating_high_to_low':
                $list = $list->orderBy('avg_rating', 'desc');
                break;
            case 'distance_low_to_high':
                $list = $list->orderBy('distance', 'asc');
                break;
            case 'distance_high_to_low':
                $list = $list->orderBy('distance', 'desc');
                break;
            case 'capacity_low_to_high':
                $list = $list->orderBy(\DB::raw('CAST(capacity AS INTEGER)'), 'asc');
                break;
            case 'capacity_high_to_low':
                $list = $list->orderBy(\DB::raw('CAST(capacity AS INTEGER)'), 'desc');
                break;
            default:
                $list = $list->orderBy('id', 'desc');
                break;
        }
    //echo $list->toSql();
        // Pagination and limit
        $list = $list->take($limit)->skip($offset)->get();
        
        // Response preparation
        if ($list->count() > 0) {
            $status = "1";
            $message = "data fetched successfully";
            foreach ($list as $k => $v) {
                $tax = getTax();
                $list[$k]->price = "0";
                $list[$k]->tax = "0";
                if (isset($v->normal_rates[0]->morning_rate)) {
                    $rate = $v->normal_rates[0]->morning_rate ?? 0;
                    $tx = ($rate * $tax) / 100;
                    $list[$k]->price = (string) $rate;
                    $list[$k]->tax = (string) $tx;
                }
            }
            $o_data['list'] = convert_all_elements_to_string($list->toArray());
        } else {
            $message = "no data to list";
        }
    
        return response()->json(['status' => (string) $status, 'message' => $message, 'oData' => (object) $o_data, 'errors' => (object) $errors]);
    }
    
    // Helper function to get the nearest available date
    private function getNearestAvailableDate($list)
    {
        $availableDays = [
            'sunday' => 'is_sunday_available',
            'monday' => 'is_monday_available',
            'tuesday' => 'is_tuesday_available',
            'wednesday' => 'is_wednesday_available',
            'thursday' => 'is_thursday_available',
            'friday' => 'is_friday_available',
            'saturday' => 'is_saturday_available',
        ];
    
        $nearestAvailableDay = null;
        $nearestDate = null;
    
        foreach ($availableDays as $day => $field) {
            $nearestDayDate = Carbon::now()->next(strtolower($day));
            // If this day is available in any yacht, consider it as the nearest available day
            $isAvailable = $list->where($field, 1)->exists();
            if ($isAvailable) {
                $nearestAvailableDay = $day;
                $nearestDate = $nearestDayDate->format('Y-m-d');
                break;
            }
        }
    
        return ['dayName' => $nearestAvailableDay, 'date' => $nearestDate];
    }
    
    
    // Helper function to get the nearest available day
    private function getNearestAvailableDay()
    {
        $availableDays = [
            'sunday' => 'is_sunday_available',
            'monday' => 'is_monday_available',
            'tuesday' => 'is_tuesday_available',
            'wednesday' => 'is_wednesday_available',
            'thursday' => 'is_thursday_available',
            'friday' => 'is_friday_available',
            'saturday' => 'is_saturday_available',
        ];
    
        foreach ($availableDays as $day => $field) {
            // Check the nearest upcoming day and return the date
            $nextDay = Carbon::now()->next(strtolower($day));
            $isAvailable = Yatch::where($field, 1)->exists(); // Check if yachts are available on this day
            if ($isAvailable) {
                return ['dayName' => $day, 'date' => $nextDay->format('Y-m-d')];
            }
        }
        
        return ['dayName' => '', 'date' => ''];
    }
    
    
    public function yatch_search_auto_suggest(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data =[];
        $errors = [];

        $page  = $request->page??1;
        $limit = $request->limit??10;
        $offset = ($page - 1) * $limit;
        $lattitude = $request->lattitude;
        $longitude=$request->longitude;
        $capacity = $request->capacity??'';
        $date = ($request->date != '')?date('Y-m-d',strtotime($request->date)):'';
        $time = ($request->time != '')?date('H:i:s',strtotime($request->time)):'';
        $is_special_yatch = $request->is_special_yatch??'';

        $rating  = $request->rating??0;
        $search_text = $request->search_text??'';
        $facilities = $request->facilities;
        if($facilities){
            $facilities = explode(",",$facilities);
        }
        $sort = $request->sort??'';


        $user_id= $this->getUser($request);
        $list= Yatch::whereHas('normal_rates')->where(['active'=>1])->select(['yatches.id','yatches.name']);
        $loc_list= Yatch::whereHas('normal_rates')->where(['active'=>1])->select(['yatches.id','yatches.name']);
        if($lattitude != '' && $longitude != ''){
            $distance =
                "6371 * acos (
                cos ( radians( CAST (latitude AS double precision) ) )
                * cos( radians( CAST ({$lattitude} AS double precision) ) )
                * cos( radians( CAST ({$longitude} AS double precision) ) - radians( CAST (longitude AS double precision) ) )
                + sin ( radians( CAST (latitude AS double precision) ) )
                * sin( radians ( CAST ({$lattitude} AS double precision) ) )
            )";
            $list = $list->selectRaw("$distance as distance")->orderBy('distance','asc');
            $loc_list = $loc_list->selectRaw("$distance as distance")->orderBy('distance','asc');
        }else{
            $list=$list->selectRaw("'' as distance");
            $loc_list=$loc_list->selectRaw("'' as distance");
        }
        if($date){
            $dayName = strtolower(date('l', strtotime($date)));
            $day = date('D',strtotime($date));
            $field = "is_{$dayName}_available";
            $list=$list->where($field,'=',1);
            $loc_list=$loc_list->where($field,'=',1);
        }
        if($time){
            if($date){
                $day = date('D',strtotime($date));
                $list=$list->whereIn('id',YachTimeSchedules::where(['day'=>strtolower($day)])->where('slot','>=',$time)->select('yatch_id'));
                $loc_list=$loc_list->whereIn('id',YachTimeSchedules::where(['day'=>strtolower($day)])->where('slot','>=',$time)->select('yatch_id'));
            }else{
                $list=$list->whereIn('id',YachTimeSchedules::where('slot','>=',$time)->select('yatch_id'));
                $loc_list=$loc_list->whereIn('id',YachTimeSchedules::where('slot','>=',$time)->select('yatch_id'));
            }
        }
        if($capacity !=''){
            $list= $list->where('capacity','>=',$capacity);
            $loc_list= $loc_list->where('capacity','>=',$capacity);
        }
        if($is_special_yatch != ''){
            $list=$list->where(['show_in_special_yatches'=>$is_special_yatch]);
            $loc_list=$loc_list->where(['show_in_special_yatches'=>$is_special_yatch]);
        }
        if($rating){
            $list= $list->where('avg_rating','>=',$rating);
            $loc_list= $loc_list->where('avg_rating','>=',$rating);
        }
        if($facilities){
            $list = $list->whereIn('id',YachtAttachFacitities::whereIn('facility_id',$facilities)->select('yacht_id'));
            $loc_list = $loc_list->whereIn('id',YachtAttachFacitities::whereIn('facility_id',$facilities)->select('yacht_id'));
        }
        if($search_text){
            $list = $list->where(function($q) use($search_text){
                $search_text = strtolower($search_text);
                $q->whereRaw("name ilike ?", ['%' . $search_text . '%']);
                //->orWhereRaw("location ilike ?", ['%' . $search_text . '%']);
            });
            $loc_list = $loc_list->where(function($q) use($search_text){
                $search_text = strtolower($search_text);
                $q->whereRaw("location ilike ?", ['%' . $search_text . '%']);
            });
        }


        //price_low_to_high,price_high_to_low,rating_low_to_high,rating_hight_to_low,distance_low_to_high,distance_high_to_low,capacity_low_to_high,capacity_high_to_low
        switch ($sort) {
            case 'rating_low_to_high':
                $list = $list->orderBy('avg_rating','asc');
                $loc_list = $loc_list->orderBy('avg_rating','asc');
                break;
            case 'rating_high_to_low':
                $list = $list->orderBy('avg_rating','desc');
                $loc_list = $loc_list->orderBy('avg_rating','desc');
                break;
            case 'distance_low_to_high':
                $list = $list->orderBy('distance','asc');
                $loc_list = $loc_list->orderBy('distance','asc');
                break;
            case 'distance_high_to_low':
                $list = $list->orderBy('distance','desc');
                $loc_list = $loc_list->orderBy('distance','desc');
                break;
            case 'capacity_low_to_high':
                $list = $list->orderBy('capacity','asc');
                $loc_list = $loc_list->orderBy('capacity','asc');
                break;
            case 'capacity_high_to_low':
                $list = $list->orderBy('capacity','desc');
                $loc_list = $loc_list->orderBy('capacity','desc');
                break;
            default:
                $list = $list->orderBy('id','desc');
                $loc_list = $loc_list->orderBy('id','desc');
                break;
        }

        $list= $list->take($limit)->skip($offset)->get();
        $loc_list= $loc_list->take($limit)->skip($offset)->get();

        if($list->count() > 0 || $loc_list->count() > 0){
            $status = "1";
            $message = "data fetched successfully";

            $o_data['list'] = convert_all_elements_to_string($list->toArray());
            $o_data['location_list'] = convert_all_elements_to_string($loc_list->toArray());
        }else{
            $message = "no data to list";
        }


        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function package_details(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'package_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id= $this->getUser($request);
            $package_id = $request->package_id;
            $data=VendorPackage::with([
            'user'=>function($q){
                $q->select(['id','name','email','dial_code','phone']);
            },'user.vendorUserDetail',
            'images','products.product','ad_ons','ad_ons.addon','facilities','videos','yatch','yatch.photos'])->where(['active'=>1])->where(['id'=>$package_id])
            ->select(['*'])
            ->addSelect(['is_wishlisted'=>WishList::selectRaw("count(id)")->where(['user_id'=>$user_id])->whereColumn('package_id','vendor_packages.id')]);

            $data= $data->get();
            if($data->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $o_data = convert_all_elements_to_string($data->first()->toArray());

                $lattitude = $data->first()->lattitude;
                $longitude = $data->first()->longitude;

                //you may also like
                $list= VendorPackage::with([
                    'user'=>function($q){
                        $q->select(['id','name','email','dial_code','phone']);
                    },'user.vendorUserDetail',
                    'images','facilities'])
                    ->where(['active' => 1, 'is_published' => 1])
                    ->whereHas('yatch', function($query) {
                        $query->where('active', 1); 
                    })
                    ->select(['*']);
                if($lattitude != '' && $longitude != ''){
                    $distance =
                        "6371 * acos (
                        cos ( radians( CAST (lattitude AS double precision) ) )
                        * cos( radians( CAST ({$lattitude} AS double precision) ) )
                        * cos( radians( CAST ({$longitude} AS double precision) ) - radians( CAST (longitude AS double precision) ) )
                        + sin ( radians( CAST (lattitude AS double precision) ) )
                        * sin( radians ( CAST ({$lattitude} AS double precision) ) )
                    )";
                    $list = $list->selectRaw("$distance as distance")->orderBy('distance','asc');
                }else{
                    $list=$list->selectRaw("'' as distance");
                }

                $list= $list->addSelect(['is_wishlisted'=>WishList::selectRaw("count(id)")->where(['user_id'=>$user_id])->whereColumn('package_id','vendor_packages.id')]);

                $list= $list->orderBy('id','desc')->take(5)->get();


                $o_data['you_may_alos_like'] = convert_all_elements_to_string($list->toArray());
            
                $o_data['share_url'] = url('share?id=' . $o_data['id'] . '&type=package');
            }else{
                $message = "invalid package id";
            }

        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }

    public function yatch_details(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'yatch_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id= $this->getUser($request);
            $yatch_id = $request->yatch_id;
            $date = ($request->date !='')?date('Y-m-d',strtotime($request->date)):date('Y-m-d');
            $day = date('D',strtotime($date));
            $data=Yatch::with([
                'user'=>function($q){
                    $q->select(['id','name','email','dial_code','phone']);
                },'user.vendorUserDetail',
                'photos','facilities',
                'normal_rates','yatchType'])->whereHas('normal_rates')->where(['active'=>1])->select(['*']);


            $data= $data->addSelect(['is_wishlisted'=>WishList::selectRaw("count(id)")->where(['user_id'=>$user_id])->whereColumn('yatch_id','yatches.id')]);

            $data= $data->where('id',$yatch_id);

            $data= $data->get();
            if($data->count() > 0){
                $yatch_details = $data->first();
                $rate = [];
                $counter = 0;
                $b_date = $date;
                $result=[];
                while(empty($rate) && $counter <= 6){
                    $rate = $this->processRate($b_date,$yatch_details);
                    $result[$b_date] = $rate;
                    $b_date = date('Y-m-d', strtotime($b_date . ' +1 day'));
                    $counter++;
                }


                $status = "1";
                $message = "data fetched successfully";
                $o_data = convert_all_elements_to_string($data->first()->toArray());
                $o_data['rate_data'] = (object)[];
                if(!empty($rate)){
                    $o_data['rate_data'] = convert_all_elements_to_string($rate);
                }
                //$o_data['test'] = $result;
                $o_data['share_url'] = url('share?id=' . $o_data['id'] . '&type=yatch');
            }else{
                $message = "invalid yatch id";
            }

        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }
    private function processRate($date,$yatch_details){
        $yatch_id = $yatch_details->id;
        $day = date('D',strtotime($date));
        $rate =[];
        $dayName = strtolower(date('l', strtotime($date)));
        $field = "is_{$dayName}_available";
        if($yatch_details->{$field} == 1){
            if($yatch_details->is_today_overrided == 1){
                $check_today_rate = TodayRates::whereDate('date','=',$date)->where(['yatch_id'=>$yatch_id])->get();
                if($check_today_rate->count() > 0){
                    $rate =  $check_today_rate->first();
                }
            }
            if(empty($rate) && $yatch_details->is_special_day_overrided == 1){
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
        }
        return $rate;
    }


    public function checkout(REQUEST $request){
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
        $coupon_discount = 0;
        $package_exttra_hour_price = 0;

        $validator = Validator::make($request->all(), [
            //'access_token' => 'required',
            'yatch_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {

            $tax_data = Setting::where(['meta_key'=>'tax'])->get()->first();
            $tax_percentage = $tax_data->meta_value;
            $user_id= $this->getUser($request);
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
            $o_data['type'] = ($package_id > 0)?'pacakge':'yatch';
            $o_data['package_data'] = (object)[];
            $o_data['yatch_data'] =  (object)[];
            $o_data['booking_date'] = (string)$booking_date;
            $o_data['no_of_adults'] = (string)$request->no_of_adults??1;
            $o_data['no_of_children'] = (string)$request->no_of_children??1;
            if($package_id > 0){
                $pacakge_data = VendorPackage::with(['images:id,vendor_package_id,filename', 'facilities','ad_ons','ad_ons.addon'])
                                    ->orderBy('created_at', 'desc')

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
            // Check if the $yatch_data is empty
            if ($yatch_data->isEmpty()) {
                return response()->json([
                    'status' => (string) 0,
                    'message' => "Yatch is deactivated",
                    'data' => (object) [],
                    'errors' => (object) []
                ]);
            }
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

            $amount_total = $sub_total + $addon_prices + $extra_product_prices + (float)$package_exttra_hour_price;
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
            if(!empty($coupon_data)){
                $ret = $this->processCouponData($coupon_data,(($amount_total) - $discount),$user_id,$request);
                if($ret['status'] == 1){
                    $o_data['coupon_applied_status'] = (string)$ret['status'];
                    $o_data['coupon_message'] = "coupon applied successfully";
                    $coupon_discount = $ret['coupon_discount'];
                    $tax = ( ($amount_total - $coupon_discount) * $tax_percentage) /  100;
                    $grand_total = $amount_total + $tax - $coupon_discount;
                }else{
                    $o_data['coupon_message'] = $ret['coupon_message'];
                }
            }

            $o_data['sub_total'] = (string)$sub_total;
            $o_data['amount_total'] = (string)$amount_total;
            $o_data['addon_prices'] = (string)$addon_prices;
            $o_data['extra_product_prices'] = (string)$extra_product_prices;
            $o_data['discount'] = (string)$discount;
            $o_data['coupon_discount']= (string)$coupon_discount;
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
    private function processCouponData($coupon_data,$amount,$user_id,$request){
        $coupon_discount = 0;
        $status = "0";
        $coupon_message = 'Invalid coupon code';
        if($coupon_data->applied_to == 'package'){
            // $check_valid = CouponPackages::where(['coupon_id'=>$coupon_data->id,'package_id'=>$request->package_id])->get();
            // if($check_valid->count() > 0){
                // if($coupon_data->coupon_minimum_spend > $amount ){
                //     $status = "4";
                //     $coupon_message = "You need to spend a minimum of ".$coupon_data->coupon_minimum_spend." after offer discount to avail this code";
                // }else{
                    $used_count = Bookings::where(['coupon_id'=>$coupon_data->id])->count();
                    if($used_count >= $coupon_data->usage_per_coupon){
                        $status = "4";
                        $coupon_message = "Coupon expired";
                    }else{
                        $used_count = Bookings::where(['coupon_id'=>$coupon_data->id,'user_id'=>$user_id])->count();
                        // if($used_count >= $coupon_data->usage_per_user){
                        //     $status = "4";
                        //     $coupon_message = "You have used mnaximum limit for this coupon";
                        // }else{
                        
                            Log::error('General Exception', [
                                'message' => $coupon_data->amount_type
                            ]);
                            if($coupon_data->amount_type == 1){
                                //percentage
                                $percentage = $coupon_data->coupon_amount;
                                $coupon_discount = ($amount * $percentage)/100;
                                // if($coupon_discount > $coupon_data->coupon_maximum_spend){
                                //     $coupon_discount = $coupon_data->coupon_maximum_spend;
                                // }
                                
                            Log::error('General Exception', [
                                'message' => $coupon_discount
                            ]);
                            }else{
                                if($amount < $coupon_data->coupon_amount){
                                    $coupon_discount = $amount;
                                }else{
                                    $coupon_discount = $coupon_data->coupon_amount;
                                }
                            }
                            $status = "1";
                        // }
                    }
                // }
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
                                // if($coupon_discount > $coupon_data->coupon_maximum_spend){
                                //     $coupon_discount = $coupon_data->coupon_maximum_spend;
                                // }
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
                        //printr($bookings->toArray());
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
                                    $b_slot_to = $b->slot_to;
                                    if($b->slot_to == "00:00:00"){
                                        $b_slot_to = "23:59:59";
                                    }
                                    if( date('H:i:s',strtotime($selected_slot)) >= $b->slot_from  && date('H:i:s',strtotime($selected_slot)) < $b_slot_to){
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
        'package_id' => 'required',
        'slot_from' => 'required'
    ]);

    if ($validator->fails()) {
        $status = "0";
        $message = "Kindly fill all the required fields";
        $errors = $validator->messages();
    } else {
        $yatch_id = $request->yatch_id;
        $package_id = $request->package_id;
        $package = VendorPackage::find($package_id);
        $duration = $package->duration ?? 1;
        
        $slot_from = date('H:i', strtotime($request->slot_from));
        $slot_to = date('H:i', strtotime('+' . $duration . ' hours', strtotime($slot_from)));

        $yatch_data = Yatch::find($yatch_id);
        $date = $request->date;
        $day = date('D', strtotime($date));
        $is_available = $this->check_day_exist($yatch_data, strtolower($day));
        $o_data['is_available'] = (string) $is_available;

        if ($is_available == 1) {
            $bookings = Bookings::whereDate('booking_date', date('Y-m-d', strtotime($date)))
                ->whereIn('booking_status', [
                    config('global.order_status_accepted'),
                    config('global.order_completed')
                ])->get();

            $slots = YachTimeSchedules::where([
                'yatch_id' => $yatch_id,
                'day' => strtolower($day)
            ])->get();

            $slot_list = $slots->pluck('slot')->toArray();

            $day_result = [];
            date_default_timezone_set('Asia/Dubai');

            for ($i = 0; $i <= 23; $i++) {
                $is_available = "0";
                $selected_slot = date('H:i', strtotime($i . ":00"));
                $selected_slot_to = date('H:i', strtotime(($i + 1) . ":00"));

                if ($selected_slot > $slot_to) {
                    if (in_array($selected_slot . ":00", $slot_list)) {
                        $is_available = "1";
                        if (date('Y-m-d', strtotime($date)) == date('Y-m-d') &&
                            date('H:i', strtotime($selected_slot)) < date('H:i')) {
                            $is_available = "0";
                        }

                        foreach ($bookings as $b) {
                            if (date('H:i:s', strtotime($selected_slot)) >= $b->slot_from &&
                                date('H:i:s', strtotime($selected_slot)) < $b->slot_to) {
                                $is_available = "0";
                                continue;
                            }
                        }

                        $day_result[] = [
                            'slot_from' => $selected_slot,
                            'slot_to' => $selected_slot_to,
                            'is_available' => $is_available
                        ];
                    }
                }
            }

            // Sort the slots by 'slot_from' time
            usort($day_result, function ($a, $b) {
                return strtotime($a['slot_from']) - strtotime($b['slot_from']);
            });

            $o_data['list'] = convert_all_elements_to_string($day_result);
            $status = "1";
            $message = "Slots fetched";
        } else {
            $message = "Sorry no slots available for this date";
        }
    }

    return response()->json([
        'status' => (string) $status,
        'message' => $message,
        'data' => (object) $o_data,
        'errors' => (object) $errors
    ]);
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

    public function payment_init(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $output =[];

        $sub_total = 0;
        $tax = 0;
        $grand_total = 0;
        $discount = 0;
        $addon_prices = 0;
        $extra_product_prices = 0;
        $coupon_discount = 0;
        $package_exttra_hour_price = 0;

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'yatch_id' => 'required',
            'payment_type'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {

            $tax_data = Setting::where(['meta_key'=>'tax'])->get()->first();
            $tax_percentage = $tax_data->meta_value;
            $user_id= $this->getUser($request);
            if($user_id ==0){
                return response()->json([
                    "isSuccess" => "false",
                    "status"   => "0",
                    "message" => "Session Expired Please login to continue",
                    "data" => (object)[],
                    "errors" => (object)[]
                ], 401);
            }
            $offer_id = $request->offer_id??0;
            $package_id = $request->package_id;
            $type = ($package_id > 0)?'pacakge':'yatch';
            $yatch_id = $request->yatch_id;
            $booking_date = ($request->booking_date !='')?date('Y-m-d',strtotime($request->booking_date)):date('Y-m-d');
            $day = date('D',strtotime($booking_date));
            $slot_from = ($request->slot_from !='')?date('H:i',strtotime($request->slot_from)):0;
            $slot_to = ($request->slot_to !='')?date('H:i',strtotime($request->slot_to)):0;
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
            $o_data['type'] = ($package_id > 0)?'pacakge':'yatch';
            $o_data['package_data'] = (object)[];
            $o_data['yatch_data'] =  (object)[];
            $o_data['booking_date'] = (string)$booking_date;
            $o_data['no_of_adults'] = (string)$request->no_of_adults??1;
            $o_data['no_of_children'] = (string)$request->no_of_children??1;
            if($package_id > 0){
                $pacakge_data = VendorPackage::with(['images:id,vendor_package_id,filename', 'facilities','ad_ons','ad_ons.addon'])
                                    ->orderBy('created_at', 'desc')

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


                        $sub_total = $morning_rate + $afternoon_rate + $evening_rate;


                    }
                }


            }

            $amount_total = $sub_total + $addon_prices + $extra_product_prices+ (float)$package_exttra_hour_price;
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
            if(!empty($coupon_data)){
                $ret = $this->processCouponData($coupon_data,(($amount_total) - $discount),$user_id,$request);
                if($ret['status'] == 1){
                    $o_data['coupon_applied_status'] = (string)$ret['status'];
                    $o_data['coupon_message'] = "coupon applied successfully";
                    $coupon_discount = $ret['coupon_discount'];
                    $tax = ( ($amount_total - $coupon_discount) * $tax_percentage) /  100;
                    $grand_total = $amount_total + $tax - $coupon_discount;
                }else{
                    $o_data['coupon_message'] = $ret['coupon_message'];
                }
            }

            $o_data['sub_total'] = (string)$sub_total;
            $o_data['amount_total'] = (string)$amount_total;
            $o_data['addon_prices'] = (string)$addon_prices;
            $o_data['extra_product_prices'] = (string)$extra_product_prices;
            $o_data['discount'] = (string)$discount;
            $o_data['coupon_discount']= (string)$coupon_discount;
            $o_data['tax'] = (string)$tax;
            $o_data['tax_percentage'] = (string)$tax_percentage;
            $o_data['grand_total'] = (string)((int)$grand_total+(int)$package_exttra_hour_price);
            $o_data['package_exttra_hour_price'] = (string)$package_exttra_hour_price;
            if($yatch_data->count() > 0){
                $o_data['yatch_data'] = convert_all_elements_to_string($yatch_data->first()->toArray());
            }
            if($status == 1){
                $check_success = 0;
                if($request->payment_type == PAYMENT_TYPE_WALLET){
                    $user = User::find($user_id);
                    if($user->wallet_amount < $grand_total){
                        $status = "3";
                        $message = "You dont have enough amount in your wallet";
                    }else{
                        $check_success = 1;
                    }
                }else{
                    $check_success = 1;
                    //$stripe_resp = $this->payment_init_stripe();
                }
                if($check_success == 1){
                    $booking= new TempBookings();
                    $booking->provider_user_id = $o_data['yatch_data']['user_id'];
                    $booking->is_manual = 0;
                    $booking->booking_type = $type;
                    $booking->user_id = $user_id;
                    $booking->created_for = $user_id;
                    $booking->booking_id = "BL-".time();
                    $booking->yatch_id = $yatch_id;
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
                    $booking->tax_percentage= $tax_percentage;
                    $booking->grand_total = $grand_total;
                    $booking->extra_product_prices = $extra_product_prices;
                    $booking->add_on_total = $addon_prices;
                    $booking->package_extra_hours = $package_exttra_hour_price;
                    $booking->coupon_discount = $coupon_discount??0;
                    $booking->coupon_id = $coupon_data->id??0;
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
                    $booking->booking_status = config('global.order_status_accepted');
                    $booking->payment_type = $request->payment_type;
                    $booking->payment_mode = $request->payment_type;
                    $booking->save();

                    foreach($category_text as $t => $v){
                        $ct = new TempCategoryTexts();
                        $ct->category_id = $t;
                        $ct->booking_id = $booking->id;
                        $ct->description = $v;
                        $ct->created_at  = gmdate('Y-m-d H:i:s');
                        $ct->updated_at = gmdate('Y-m-d H:i:s');
                        $ct->save();
                    }

                    foreach($extra_products as $et => $ev){
                        $ct = new TempBookingProducts();
                        $ct->product_id = $et;
                        $ct->booking_id = $booking->id;
                        $ct->quantity = $ev;
                        $ct->created_at  = gmdate('Y-m-d H:i:s');
                        $ct->updated_at = gmdate('Y-m-d H:i:s');
                        $ct->save();
                    }

                    foreach($addons as $et => $ev){
                        $ct = new TempBookingAddons();
                        $ct->addon_id = $et;
                        $ct->booking_id = $booking->id;
                        $ct->quantity = $ev;
                        $ct->created_at  = gmdate('Y-m-d H:i:s');
                        $ct->updated_at = gmdate('Y-m-d H:i:s');
                        $ct->save();
                    }
                    $status = "1";
                    $output['booking_id'] = (string)$booking->id;
                    $output['payment_ref'] = '';
                    if($request->payment_type != PAYMENT_TYPE_WALLET){
                        $ret=$this->payment_init_stripe($grand_total,$user_id);
                        $output['payment_ref'] = $ret['payment_ref'];

                    }

                    $user = User::find($booking->user_id);
                    $package = VendorPackage::find($booking->package_id);
                    
                    if (!empty($booking->package_id)) {
                    
                        $booking_list = $booking;
                        
                        // $mailbody =  view("emails.booking-package",compact('booking_list', 'booking', 'user', 'package', 'package_exttra_hour_price'));
                        // send_email($request->email,'New Booking',$mailbody);
                        
                    } else {
                        
                        // $mailbody =  view("emails.booking-yatch",compact('booking', 'user'));
                        // send_email($user->email,'New Booking',$mailbody);
                    }
                }
            }else{
                $message = "somthing went wrong please try again ";
            }
        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$output,
            'errors' => (object)$errors
        ]);
    }

    public function payment_init_stripe($amount_to_pay, $user_id, $address_id=0)
    {
        $user = User::where(['id' => $user_id])->get()->first();
        $response = array();
        //$address = UserAdress::get_address_details($address_id);

        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
        $checkout_session = \Stripe\PaymentIntent::create([
            'amount' => ceil($amount_to_pay) * 100,
            'currency' => 'AED',
            'description' => "booking",
            'shipping' => [
                'name' => $user->name ?? $user->first_name . ' ' . $user->last_name,
                'address' => [
                    'line1' => 'dubai mall',
                    'city' => 'dubai',
                    'state' => 'dubai',
                    'country' => 'uae',
                ],
            ],
        ]);



        $payment_ref = $checkout_session->client_secret;

        return compact( 'payment_ref');
    }

    public function sendMessage($phone_number, $message)
    {
        $phoneNumber = $phone_number;
        $message = $message;

        $response = $this->whatsAppService->sendMessage($phoneNumber, $message);
        return response()->json($response);
    }

    public function complete_booking(REQUEST $request){
        
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $output =[];

        $package_exttra_hour_price = 0;
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {


            $user_id= $this->getUser($request);
            if($user_id ==0){
                return response()->json([
                    "isSuccess" => "false",
                    "status"   => "0",
                    "message" => "Session Expired Please login to continue",
                    "data" => (object)[],
                    "errors" => (object)[]
                ], 401);
            }
            $booking_id = $request->booking_id??0;

            $temp_data = TempBookings::find($booking_id);
            if($temp_data){
                $check_success = 0;
                if($temp_data->payment_type == PAYMENT_TYPE_WALLET){
                    $user = User::find($user_id);
                    if($user->wallet_amount < $temp_data->grand_total){
                        $status = "3";
                        $message = "You dont have enough amount in your wallet";
                    }else{
                        $check_success = 1;
                    }
                }else{
                    $check_success = 1;
                }

                if($check_success == 1){
                    $booking= new Bookings();
                    $booking->provider_user_id = $temp_data->provider_user_id;
                    $booking->is_manual = $temp_data->is_manual;
                    $booking->booking_type = $temp_data->booking_type;
                    $booking->user_id = $user_id;
                    $booking->created_for = $temp_data->user_id;
                    $booking->booking_id = $temp_data->booking_id;
                    $booking->yatch_id = $temp_data->yatch_id;
                    $booking->package_id = $temp_data->package_id;
                    $booking->booking_date = $temp_data->booking_date;
                    $booking->slot_from = $temp_data->slot_from;
                    $booking->slot_to   = $temp_data->slot_to;
                    $booking->no_of_adults = $temp_data->no_of_adults;
                    $booking->no_of_children = $temp_data->no_of_children;
                    $booking->special_requests = $temp_data->special_requests??'';
                    $booking->sub_total = $temp_data->sub_total;
                    $booking->discount= $temp_data->discount;
                    $booking->tax = $temp_data->tax;
                    $booking->tax_percentage= $temp_data->tax_percentage;
                    $booking->grand_total = $temp_data->grand_total;
                    $booking->extra_product_prices = $temp_data->extra_product_prices;
                    $booking->add_on_total = $temp_data->add_on_total;
                    $booking->package_extra_hours = $temp_data->package_extra_hours;
                    $booking->coupon_discount = $temp_data->coupon_discount??0;
                    $booking->coupon_id = $temp_data->coupon_id??0;
                    $booking->need_update_on_email_whatsap = $temp_data->need_update_on_email_whatsap??0;
                    $booking->created_by =$temp_data->user_id;
                    $booking->offer_id = $temp_data->offer_id;
                    $booking->profile_title = $temp_data->profile_title ?? "Mr";
                    $booking->first_name = $temp_data->first_name;
                    $booking->last_name = $temp_data->last_name;
                    $booking->email = strtolower($temp_data->email);
                    $booking->dial_code = $temp_data->dial_code;
                    $booking->phone_number = $temp_data->phone_number;
                    $booking->booking_status = $temp_data->booking_status;
                    $booking->coupon_discount= $temp_data->coupon_discount;
                    $booking->created_at = gmdate('Y-m-d H:i:s');
                    $booking->updated_at = gmdate('Y-m-d H:i:s');
                    $booking->save();

                    $package_exttra_hour_price = $temp_data->package_extra_hours;

                    $category_text = TempCategoryTexts::where(['booking_id'=>$temp_data->id])->get();
                    foreach($category_text as  $v){
                        $ct = new CategoryTexts();
                        $ct->category_id = $v->category_id;
                        $ct->booking_id = $booking->id;
                        $ct->description = $v->description;
                        $ct->created_at  = gmdate('Y-m-d H:i:s');
                        $ct->updated_at = gmdate('Y-m-d H:i:s');
                        $ct->save();
                    }

                    $extra_products = TempBookingProducts::where(['booking_id'=>$temp_data->id])->get();
                    foreach($extra_products as $ev){
                        $ct = new BookingProducts();
                        $ct->product_id = $ev->product_id;
                        $ct->booking_id = $booking->id;
                        $ct->quantity = $ev->quantity;
                        $ct->created_at  = gmdate('Y-m-d H:i:s');
                        $ct->updated_at = gmdate('Y-m-d H:i:s');
                        $ct->save();
                    }

                    $addons = TempBookingAddons::where(['booking_id'=>$temp_data->id])->get();
                    foreach($addons as $ev){
                        $ct = new BookingAddons();
                        $ct->addon_id = $ev->addon_id;
                        $ct->booking_id = $booking->id;
                        $ct->quantity = $ev->quantity;
                        $ct->created_at  = gmdate('Y-m-d H:i:s');
                        $ct->updated_at = gmdate('Y-m-d H:i:s');
                        $ct->save();
                    }
                    $status = "1";
                    $output['booking_id'] = (string)$booking->id;
                    $output['invoice_id'] = (string)$booking->booking_id;
                    
                    $user=User::find($user_id);
                    if($temp_data->payment_type == PAYMENT_TYPE_WALLET){
                        $user->wallet_amount = $user->wallet_amount - $booking->grand_total;
                        $user->updated_at = gmdate('Y-m-d H:i:s');
                        $user->save();

                        $walelt=new WalletHistory();
                        $walelt->user_id = $user_id;
                        $walelt->amount = $booking->grand_total;
                        $walelt->type = 'debit';
                        $walelt->pay_type = 'debit';
                        $walelt->transaction_id = "BEW-".time();
                        $walelt->description = "Debited for thwe booking #".$booking->booking_id;
                        $walelt->created_at = gmdate('Y-m-d H:i:s');
                        $walelt->updated_at = gmdate('Y-m-d H:i:s');
                        $walelt->save();
                    }

                    $status = "1";
                    $message = "Booking completed successfully";
                    $o_data['invoice_id'] = (string)$booking->booking_id;
                    $yatch = Yatch::find($booking->yatch_id);
                    // if (!empty($booking->package_id)) {
                    //     $package = VendorPackage::find($booking->package_id);
                    //     $booking_list = $booking;

                    //     $mailbody =  view("emails.booking-package",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
                    //     send_email($user->email,'New Booking',$mailbody);
                        
                    //     $mailbody =  view("emails.booking-package-provider",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
                    //     send_email(User::find($booking->provider_user_id)->email,'New Booking',$mailbody);
                    
                    // } else {
                    //     $mailbody =  view("emails.booking-yatch",compact('booking', 'user'));
                    //     send_email($user->email,'New Booking',$mailbody);
                        
                    //     $mailbody =  view("emails.booking-yatch-provider",compact('booking', 'user'));
                    //     send_email(User::find($booking->provider_user_id)->email,'New Booking',$mailbody);
                    
                    // }
                    
                    // try{
                    //     $name = $user->name ?? $user->first_name . ' ' . $user->last_name;
                            
                    //     if (!empty($booking->package_id)) {
                    //         $package = VendorPackage::find($booking->package_id);
                    //         $total = (string) ((int)$booking->grand_total);
                
                    //         $wp_message = "Dear {$name},
                            
                    //         Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:
                            
                    //         Booking Details:
                            
                    //         Package Name: {$package->name}
                    //         Yacht Name: {$yatch->name}
                    //         Location: {$package->location}
                    //         Number of Guests: {$yatch->capacity}
                    //         Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
                    //         Package Price: AED {$booking->sub_total}
                    //         Addons: AED {$booking->add_on_total}
                    //         Extra Products: AED {$booking->extra_product_prices}
                    //         Discount: AED {$booking->discount}";
                    //         // Add Extra Products if applicable
                    //         if (!empty($booking->coupon_discount) && $booking->coupon_discount != 0) {
                    //             $wp_message .= "Coupon Discount: AED {$booking->coupon_discount}";
                    //         }
                    //         $wp_message = "VAT: AED {$booking->tax}
                    //         Extra Hours: {$package_exttra_hour_price}
                    //         Grand Total: AED {$total}
                            
                    //         Captain Details:
                            
                    //         Captain Name: {$yatch->captain_name}
                    //         Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}
                            
                    //         Best regards,
                    //         Beljwar Team";
                            
                    //     } else{
                            
                    //         $wp_message = "Dear {$name},

                    //             Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:

                    //             Booking Details:

                    //             Yacht Name: {$yatch->name}
                    //             Location: {$yatch->location}
                    //             Number of Guests: {$yatch->capacity}
                    //             Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
                    //             Yacht Price: AED {$booking->sub_total}";

                    //             // Add Extra Products if applicable
                    //             if (!empty($booking->extra_product_prices) && $booking->extra_product_prices != 0) {
                    //                 $wp_message .= "\nExtra Products: AED {$booking->extra_product_prices}";
                    //             }

                    //             // Add Discount if applicable
                    //             if (!empty($booking->discount) && $booking->discount != 0) {
                    //                 $wp_message .= "\nDiscount: AED {$booking->discount}";
                    //             }

                    //             $wp_message .= "
                    //             VAT: AED {$booking->tax}
                    //             Grand Total: AED {$booking->grand_total}

                    //             Captain Details:

                    //             Captain Name: {$yatch->captain_name}
                    //             Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}

                    //             Best regards,
                    //             Beljwar Team";


                    //     }
                            
                    //     // Now send the message using sendMessage function
                    //     $response = $this->sendMessage('+'. $booking->dial_code . $booking->phone_number, $wp_message);
                    //     Log::error('General Exception', [
                    //         'message' => $response
                    //     ]);
                    //     } catch (\GuzzleHttp\Exception\RequestException $e) {
                    //         // Catch and log Guzzle HTTP request exceptions
                    //         Log::error('Guzzle Request Exception', [
                    //             'message' => $e->getMessage(),
                    //             'request' => $e->getRequest(),
                    //             'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null
                    //         ]);
                    //     } catch (\Exception $e) {
                    //         // Catch all other exceptions and log them
                    //         Log::error('General Exception', [
                    //             'message' => $e->getMessage(),
                    //             'trace' => $e->getTraceAsString()
                    //         ]);
                    //     }

                    exec("php " . base_path() . "/artisan app:send-booking-notification " . $booking->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan app:send-booking-notification-provider " . $booking->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan app:booking-success-mails " . $booking->id . " > /dev/null 2>&1 & ");
                }
            }else{
                $status = "0";
                $message = "invalid booking id";
            }


        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$output,
            'errors' => (object)$errors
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
            $user_id= $this->getUser($request);
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset =  ($page -1 ) * $limit;


            $list = Bookings::with(['package','package.images','yatch','yatch.photos'])->where(['user_id'=>$user_id]);

            if($request->status != ''){
                $list = $list->where(['booking_status'=>$request->status]);
            }

            if($request->from_date != ''){
                $list= $list->whereDate('booking_date','>=',date('Y-m-d',strtotime($request->from_date)));
            }
            if($request->to_date != ''){
                $list= $list->whereDate('booking_date','<=',date('Y-m-d',strtotime($request->to_date)));
            }

            $list=$list->orderBy('id','desc')->take($limit)->skip($offset)->get()->map(function($item){

                $item->booking_status_text =  get_booking_status_text($item->booking_status);
                return $item;
            });
            if($list->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
                foreach($o_data['list']  as $k=>$v){
                    if(empty($v['package'])){
                        $o_data['list'][$k]['package'] = (object)[];
                    }
                    
                    if(empty($v['yatch'])){
                        $o_data['list'][$k]['yatch'] = (object)[];
                    }
                }
            }else{
                $o_data['list'] = [];
            }
        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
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
            $user_id= $this->getUser($request);
            $booking_id = $request->booking_id;

            $list = Bookings::with(['package','package.images','yatch','yatch.photos','booking_addons','booking_addons.addon_product','booking_products','booking_products.product','category_texts','category_texts.category'=>function($q){
                $q->select(['id','name','image']);
            }])->where(['user_id'=>$user_id,'id'=>$booking_id]);


            $list=$list->orderBy('id','desc')->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $data = $list->first();
                $data->booking_status_text =  get_booking_status_text($data->booking_status);
                $time1 = strtotime($data->slot_from);
                $time2 = strtotime($data->slot_to);
                if($data->slot_to == "00:00:00"){
                    $time2 = strtotime("23:59:59");
                }
                $difference = round(abs($time2 - $time1) / 3600,2);
                $data->hours = $difference;
                $o_data = convert_all_elements_to_string($data->toArray());
                if(empty($o_data['package'])){
                    $o_data['package'] = (object)[];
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

    public function rate_review(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required',
            'rating'=>'required',
            'review'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id= $this->getUser($request);
            $booking_id = $request->booking_id;

            $booking = Bookings::find($booking_id);
            if($booking){
                $booking->is_reviewed = 1;
                $booking->rating=$request->rating;
                $booking->review=$request->review;
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->save();
                $status = "1";
                $message = "You have successfully rated this booking";
                if($booking->package_id > 0){
                    $avg_rating= Bookings::where(['package_id'=>$booking->package_id])->avg('rating');
                    $count = Bookings::where(['package_id'=>$booking->package_id])->count();
                    $package = VendorPackage::find($booking->package_id);
                    $package->avg_rating=$avg_rating;
                    $package->rated_count = $count;
                    $package->save();

                }else{
                    $avg_rating= Bookings::where(['package_id'=>0,'yatch_id'=>$booking->yatch_id])->avg('rating');
                    $count = Bookings::where(['package_id'=>0,'yatch_id'=>$booking->yatch_id])->count();
                    $package = Yatch::find($booking->yatch_id);
                    $package->avg_rating=$avg_rating;
                    $package->rated_count = $count;
                    $package->save();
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

    public function get_reviews(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $o_data['list'] =[];
        $validator = Validator::make($request->all(), [

            'package_id' => 'required',
            'yatch_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id= $this->getUser($request);
            $booking_id = $request->booking_id;
            $package_id = $request->package_id??0;
            $yatch_id   = $request->yatch_id;

            $page =$request->page??1;
            $limit = $request->limit??10;
            $offset = ($page -1) * $limit;
            $full_count = Bookings::where(['package_id'=>$package_id,'yatch_id'=>$yatch_id,'is_reviewed'=>1])->count();
            $count1 = Bookings::where(['package_id'=>$package_id,'yatch_id'=>$yatch_id,'is_reviewed'=>1,'rating'=>1])->count();
            $count2 = Bookings::where(['package_id'=>$package_id,'yatch_id'=>$yatch_id,'is_reviewed'=>1,'rating'=>2])->count();
            $count3 = Bookings::where(['package_id'=>$package_id,'yatch_id'=>$yatch_id,'is_reviewed'=>1,'rating'=>3])->count();
            $count4 = Bookings::where(['package_id'=>$package_id,'yatch_id'=>$yatch_id,'is_reviewed'=>1,'rating'=>4])->count();
            $count5 = Bookings::where(['package_id'=>$package_id,'yatch_id'=>$yatch_id,'is_reviewed'=>1,'rating'=>5])->count();

            if($full_count > 0){
                $o_data['1_rating'] = (string) ( ($count1/$full_count) * 100 );
                $o_data['2_rating'] = (string) ( ($count2/$full_count) * 100 );
                $o_data['3_rating'] = (string) ( ($count3/$full_count) * 100 );
                $o_data['4_rating'] = (string) ( ($count4/$full_count) * 100 );
                $o_data['5_rating'] = (string) ( ($count5/$full_count) * 100 );
            }else{
                $o_data['1_rating'] = "0";
                $o_data['2_rating'] = "0";
                $o_data['3_rating'] = "0";
                $o_data['4_rating'] = "0";
                $o_data['5_rating'] = "0";
            }
            $list= Bookings::where(['package_id'=>$package_id,'yatch_id'=>$yatch_id,'is_reviewed'=>1])->take($limit)->skip($offset)->get();
            if($list->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
            }
        }
        return response()->json([
            'status' => (string)$status,
            'message' => $message,
            'data' => (object)$o_data,
            'errors' => (object)$errors
        ]);
    }

    public function cancel_init_requirement(REQUEST $request){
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
            $user_id= $this->getUser($request);
            $booking_id = $request->booking_id;

            $list = Bookings::where(['user_id' => $user_id, 'id' => $booking_id])->orderBy('id', 'desc')->get();

            if($list->count() > 0){
                $item = Bookings::find($list->first()->id);
    
                $refund_amount_full = ($item->grand_total * 100) / 100;
                $refund_amount_half = $refund_amount_full/2;
                

            }else{
                $message = "invalid booking id";
            }
        }
        return response()->json([
            'status' => (string) 1,
            'message' => $message,
            'data' => (object)[
                "refundHeading"=>"Are u sure you cant to cancel this booking?",
                "refundSubHeading"=>"<html><body><p><b>Refund policy</b></p><p>For Booking slot start time:</p><p>Upto 48 hr - Full refund (<b>AED $refund_amount_full</b>)</p><p>Upto 24 hr - 50% refund (<b>AED $refund_amount_half</b>)</p><p>Less than 24 hr - No refund</p></body></html>",
            ],
            'errors' => (object)$errors
        ]);
    }

    public function cancel_booking(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required',
            'refund_choice' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Kindly fill all the required fields";
            $errors = $validator->messages();
        } else {
            $user_id= $this->getUser($request);
            $booking_id = $request->booking_id;
            $refund_choice = $request->refund_choice;

            $list = Bookings::where(['user_id' => $user_id, 'id' => $booking_id])->orderBy('id', 'desc')->get();

            if($list->count() > 0){
                $item = Bookings::find($list->first()->id);

                // Calculate the time difference between now and booking time
                date_default_timezone_set('Asia/Dubai');
                $current_time = new \DateTime('now');
                $booking_time_str = $item->booking_date . ' ' . $item->slot_from;
                $booking_time = new \DateTime($booking_time_str);
    
                // Calculate the time difference in hours
                $interval = $current_time->diff($booking_time);
                $hours_difference = $interval->h + ($interval->days * 24);

                // Determine refund amount based on time difference
                $refund_percentage = 0;
                if ($hours_difference > 48) {
                    $refund_percentage = 100;
                } elseif ($hours_difference <= 48 && $hours_difference > 24) {
                    $refund_percentage = 50; 
                } elseif ($hours_difference <= 24) {
                    $refund_percentage = 0; 
                }

                // Calculate refund amount
                $refund_amount = ($item->grand_total * $refund_percentage) / 100;

                // Process refund based on user choice (wallet or account)
                if ($refund_choice == 'wallet') {
                    // Check if user has a wallet, if not create one
                    $wallet = Wallet::firstOrCreate(
                        ['user_id' => $user_id],
                        ['balance' => 0]
                    );
                    
                    // Add refund amount to user's wallet
                    $wallet->balance += $refund_amount;
                    $wallet->save();

                    
                    $data = [
                            'user_id' => $user_id,
                            'wallet_amount' => $refund_amount,
                            'pay_type' => 'credit',
                            'pay_method' => 0,
                            'description' => 'booking cancellation refund',
                        ];

                        if (wallet_history($data)) {
                            $user = User::find($user_id);
                            $user->wallet_amount += $refund_amount;
                            $user->save();
                        }

                    

                    $message = "Booking cancelled successfully, $refund_amount has been added to your wallet.";
                } elseif ($refund_choice == 'account') {
                    
                    $message = "Booking cancelled successfully, $refund_amount will be refunded to your bank account.";
                }
                elseif ($refund_choice == 'bank') {
                    
                    $message = "Booking cancelled successfully, $refund_amount will be refunded to your bank account.";
                }
                
                // Update booking status to cancelled
                $item->booking_status = config('global.order_status_cancelled');
                $item->refund = (int) $refund_amount;  
                $item->refund_choice = $refund_choice;
                $item->refund_percentage = $refund_percentage;
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();

                $booking = $item;
                $user = User::find($user_id);
                
                $mailbody =  view("emails.cancel-booking-yatch",compact('booking', 'user'));
                send_email($user->email,'Cancel Booking',$mailbody);
                
                $mailbody =  view("emails.cancel-booking-yatch-provider",compact('booking', 'user'));
                send_email(User::find($booking->provider_user_id)->email,'Cancel Booking',$mailbody);

                $status = "1";
                exec("php " . base_path() . "/artisan app:send-booking-notification " . $item->id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan app:send-booking-notification-provider " . $item->id . " > /dev/null 2>&1 & ");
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

    public function change_password(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id= $this->getUser($request);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'old_password' => 'required',
            'new_password' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            if($user_id == 0){
                $status = "0";
                $message = "session expired please login to continue";
                return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data],401);
            }
            $user = User::find($user_id);
            if (Hash::check($request->old_password, $user->password)) {
                $user->password = bcrypt($request->new_password);
                $user->save();
                $status = "1";
                $message = "Password Updated successfully";
            } else {
                $message = "Old password not match";
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function change_phone_number(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id= $this->getUser($request);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'dial_code' => 'required',
            'phone' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            if($user_id == 0){
                $status = "0";
                $message = "session expired please login to continue";
                return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data],401);
            }
            $user = User::find($user_id);
            if($user->dial_code == $request->dial_code && $user->phone == $request->phone){
                $message = "You dont have made any change in existing phone number";
            }else{
                
                $check_other_user = User::where(['dial_code'=>$request->dial_code,'phone'=>$request->phone])->where('id','!=',$user_id)->get();
                if($check_other_user->count() > 0){
                    $message = "This phone number is used for another account";
                }else{
                
                    $user->temp_dial_code = $request->dial_code;
                    $user->temp_phone = $request->phone;
                    $user->user_phone_otp = generate_otp(4);
                    $user->save();
    
                    $this->sendMessage('+'. $request->dial_code . $request->phone, "OTP for verifying your whatsapp number at Beljwar is ".$user->user_phone_otp);
                
                    // send_normal_SMS("OTP for verifying your whatsapp number at Beljwar is ".$user->user_phone_otp,$request->dial_code.$request->phone);
                    $status = "1";
                    $message = "OTP sent to your whatsapp number please verify to continue";
                }
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function verify_change_phone_number_otp(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id= $this->getUser($request);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'otp' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            if($user_id == 0){
                $status = "0";
                $message = "session expired please login to continue";
                return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data],401);
            }
            $user = User::find($user_id);
            if($user->user_phone_otp == $request->otp){
                $user->dial_code = $user->temp_dial_code;
                $user->phone = $user->temp_phone;
                $user->temp_phone = '';
                $user->temp_dial_code = '';
                $user->user_phone_otp ='';
                $user->save();
                $status = "1";
                $message = "phone number updated successfully";
            }else{
                $message = "invalid otp provided";
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function get_profile(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id= $this->getUser($request);
            if($user_id == 0){
                $status = "0";
                $message = "session expired please login to continue";
                return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data],401);
            }
            $status = "1";
            $user = User::with(['vendorUserDetail','customerUserDetail'])->find($user_id);

            $data = $user->toArray();


            $o_data = convert_all_elements_to_string($data);
            if($o_data['user_type_id'] == 2){
                $o_data['more_info'] = $o_data['customer_user_detail'];
            } else {
                $o_data['more_info'] = $o_data['vendor_user_detail'];
            }
            unset($o_data['vendor_user_detail'], $o_data['customer_user_detail']);
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

}
