<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\Coupons;
use App\Models\CouponYatches;
use App\Models\User;
use App\Models\Vendor\Yatch;
use App\Services\UserService;
use Illuminate\Http\Request;
use Validator;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $page_heading = "Coupons";
        $coupons = Coupons::where(['deleted_at' => null])->get();
        return view('admin.coupons.list', compact('page_heading', 'coupons'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $page_heading = "Create Coupon";
        $mode = "create";

        $id = "";
        $coupon_title = "";
        $coupon_code = "";
        $coupon_amount = 0.00;
        $amount_type = 1;
        $coupon_description = "";
        $coupon_start_date = "";
        $coupon_end_date = "";
        $coupon_minimum_spend = 0.00;
        $coupon_maximum_spend = 0.00;
        $usage_per_coupon = 0;
        $usage_per_user = 0;
        $coupon_status = 1;
        $applied_to = "yatch";

//        $providers = Yatch::with('user')->get();
        // Format the response
       /* $formattedProviders = $providers->map(function ($yatch) {
            return [
                'id' => $yatch->id,
                'name' => $yatch->name . ' (' . $yatch->user->name .'->'. $yatch->user->id. ')'
            ];
        });

        $formattedProviders = $providers->map(function ($yatch) {
           return [
               'id' => $yatch->user->id,
               'name' => $yatch->user->name,
           ];
       });*/


        $formattedProviders =  Yatch::with('user')
            ->select('user_id')->distinct()->get()
            ->map(function ($yacht) {
                return [
                    'id' => $yacht->user->id,
                    'name' => $yacht->user->name,
                ];
            });


        $categories = Categories::all();
        $yatches    = Yatch::all();

        return view("admin.coupons.create", compact(
            'page_heading', 'mode', 'id', 'coupon_title', 'coupon_code', 'coupon_amount',
            'amount_type', 'coupon_description', 'coupon_start_date', 'coupon_end_date',
            'coupon_minimum_spend', 'coupon_maximum_spend', 'usage_per_coupon',
            'usage_per_user', 'coupon_status', 'applied_to', 'formattedProviders', 'categories', 'yatches'
        ));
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
        $errors = [];

        $id = $request->id ?? null; // Get id, or set it to null if not provided

        $validator = Validator::make($request->all(), [
            'coupon_code' => [
                'required',
//                Rule::unique('coupons')->ignore($id), // Ignore uniqueness check if the id exists (update case)
                Rule::unique('coupons')->where(function ($query) {
                    return $query->whereNull('deleted_at'); // Check for non-deleted coupons
                })->ignore($id),
            ],
            'coupon_title' => 'required',
            'coupon_start_date' => 'required|date',
            'coupon_end_date' => 'required|date|after:coupon_start_date',
            'coupon_amount' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
        } else {

            $providerIds = [];
            $providerIdsString ='';
            // Check applied_to and fetch the correct array
//            $providerIds = $request->input('applied_to') == 'yatch' ? $request->input('provider_ids', []) : ($request->input('applied_to') == 'package' ? $request->input('provider', []) : []);
            $providerIds = $request->input('applied_to') == 'yatch' ? $request->input('provider_id') : ($request->input('applied_to') == 'package' ? $request->input('provider', []) : []);
            if($request->input('applied_to') == 'yatch') {
                $providerIdsString = $request->input('provider_id');
            } else if($request->input('applied_to') == 'package') {
                $providerIds =  $request->input('provider', []);
                // Convert the providerIds array into a comma-separated string
                $providerIdsString = implode(',', $providerIds);
            }

            $yatchIds = $request->input('yatch_id', []);

            $yatchIdsString = implode(',', $yatchIds);

            $data = [
                'coupon_title' => $request->coupon_title,
                'coupon_code' => strtoupper($request->coupon_code),
                'coupon_description' => $request->coupon_description,
                'coupon_start_date' => $request->coupon_start_date,
                'coupon_end_date' => $request->coupon_end_date,
                'amount_type' => $request->amount_type,
                'coupon_amount' => $request->coupon_amount,
                'minimum_amount' => $request->minimum_amount ?? 0,
                'coupon_minimum_spend' => $request->coupon_minimum_spend,
                'coupon_maximum_spend' => $request->coupon_maximum_spend,
                'usage_per_coupon' => $request->usage_per_coupon,
                'usage_per_user' => $request->usage_per_user,
                // 'provider_id' => $providerIdsString,
                'provider_id' => $providerIdsString,
                'coupon_status' => $request->coupon_status,
                'applied_to' => $request->applied_to,
                'yatch_id' => $yatchIdsString,
            ];


            if (!empty($id)) { // Check if id is provided (update case)
                $coupon = Coupons::find($id);
                $coupon->update($data);
                $status = "1";
                $message = "Coupon updated successfully";
            } else {
                $coupon = Coupons::create($data);
                $status = "1";
                $message = "Coupon added successfully";
            }


            // Sync the categories with the coupon
            if (!empty($request->category)) {
                $coupon->categories()->sync($request->category);
            }

            if (!empty($request->input('yatch_id'))) {
                CouponYatches::where('coupon_id', $coupon->id)->delete();
                foreach ($request->input('yatch_id') as $key => $yachtId) {
                    CouponYatches::updateOrCreate(
                        ['coupon_id' => $coupon->id, 'yatch_id' => $yachtId]
                    );
                }
            }

            /*if (!empty($providerIds)) {
                $type = $request->input('type',  $request->applied_to); // Get the type if provided
                $coupon->providers()->sync(array_map(function ($providerId) use ($type) {
                    return ['user_id' => $providerId, 'type' => $type]; // Prepare the array for sync
                }, $providerIds));
            }*/
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $coupon = Coupons::find($id);
        if ($coupon) {
            $page_heading = "Edit Coupon";
            $mode = "edit";

            $providers = Yatch::with('user')->get();

            // Format the response
           /* $formattedProviders = $providers->map(function ($yatch) {
                return [
                    'id' => $yatch->id,
                    'name' => $yatch->name . ' (' . $yatch->user->name . ')'
                ];
            });*/

            $formattedProviders =  Yatch::with('user')
                ->select('user_id')->distinct()->get()
                ->map(function ($yacht) {
                    return [
                        'id' => $yacht->user->id,
                        'name' => $yacht->user->name,
                    ];
                });

            $categories = Categories::all();
            $yatchtes = [];
            if($coupon->applied_to == 'yatch'){
                $yatchtes = Yatch::where('user_id', $coupon->provider_id)->get();
            } else if ($coupon->applied_to == 'customer') {
                $yatchtes = Yatch::all();
            }
            $users  = [];
            $cat_id = '';
            if(count($coupon->categories) > 0){
                $selectedCat = $coupon->categories;
                $cat_id = ( !empty($selectedCat) && count($coupon->categories) > 0) ? $selectedCat[0]['id'] : '';
                $users = $this->userService->getUsersByCategory($cat_id);
            }

            $couponYatches = CouponYatches::where('coupon_id',$id)->get();
            $selectedYatchIds = (count($couponYatches) > 0) ? $couponYatches->pluck('yatch_id')->toArray() : [];

            // Ensure that you're passing the values for the form fields.
            return view("admin.coupons.create", [
                'page_heading' => $page_heading,
                'mode' => $mode,
                'id' => $coupon->id,
                'coupon_title' => $coupon->coupon_title,
                'coupon_code' => $coupon->coupon_code,
                'coupon_amount' => $coupon->coupon_amount,
                'amount_type' => $coupon->amount_type,
                'coupon_description' => $coupon->coupon_description,
                'coupon_start_date' => $coupon->coupon_start_date,
                'coupon_end_date' => $coupon->coupon_end_date,
                'coupon_minimum_spend' => $coupon->coupon_minimum_spend,
                'coupon_maximum_spend' => $coupon->coupon_maximum_spend,
                'usage_per_coupon' => $coupon->usage_per_coupon,
                'usage_per_user' => $coupon->usage_per_user,
                'coupon_status' => $coupon->coupon_status,
                'applied_to' => $coupon->applied_to,
                'provider_id' => $coupon->provider_id,
                'formattedProviders' => $formattedProviders,
                'categories' => $categories,
                'cat_id' => $cat_id,
                'users' => $users,
                'yatch_id' => $coupon->yatch_id,
                'yatchtes' => $yatchtes,
                'is_edit' => 1,
                'selectedYatchIds' => $selectedYatchIds
            ]);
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
    public function destroy($id)
    {
        $status = "0";
        $message = "";

        $coupon = Coupons::find($id);
        if ($coupon) {
            $coupon->deleted_at = now();
            $coupon->save();
            $status = "1";
            $message = "Coupon removed successfully";
        } else {
            $message = "Sorry!.. Unable to delete this coupon";
        }

        echo json_encode(['status' => $status, 'message' => $message]);
    }

    /**
     * API to get all active coupons.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiGetCoupons()
    {
        $coupons = Coupons::where('coupon_status', 1)->whereNull('deleted_at')->orderBy('coupon_title', 'asc')->get();
        if ($coupons->count()) {
            $data = convert_all_elements_to_string($coupons->toArray());
            return response()->json(['status' => '1', 'message' => 'Coupons fetched successfully', 'data' => $data]);
        } else {
            return response()->json(['status' => '0', 'message' => 'No coupons found']);
        }
    }
}
