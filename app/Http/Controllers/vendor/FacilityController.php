<?php

namespace App\Http\Controllers\vendor;

use Illuminate\Http\Request;
use Validator;

use App\Models\Vendor\FacilityGroupsModel;
use App\Http\Controllers\Controller;
use App\Models\Vendor\FacilityItems;
use PhpParser\Node\Stmt\TryCatch;



class FacilityController extends Controller
{

    protected $pathT = 'facility_item';

    public function index()
    {
        $userId = auth()->id();
        $facilityGroups = FacilityGroupsModel::where('user_id', $userId)->get();
        return view('vendor.facilityGroup.list', compact('facilityGroups'));
    }

    // Add other methods as needed
    public function create()
    {

        $page_heading = "Facility";
        $id = "";
        $name = "";
        $description = "";
        $facilityItems = "";
        return view('vendor.facilityGroup.create', compact('page_heading', 'name', 'description', 'id', 'facilityItems'));
    }


    public function edit($id)
    {
        // if (!get_user_permission('country','u')) {
        //     return redirect()->route('admin.restricted_page');
        // }

        $userId = auth()->id();

        $facility = FacilityGroupsModel::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if ($facility) {
            $page_heading = "Facility";
            $mode = "edit";
            $id = $facility->id;
            $name = $facility->name;
            $description = $facility->description;
            $facilityItems = $facility->facilities($id);
            return view('vendor.facilityGroup.create', compact('page_heading', 'name', 'description', 'id', 'facilityItems'));
        } else {
            abort(404);
        }
    }



    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'description' => 'required',
        ]);

        $status = "0";
        $message = "";
        $errors = [];
        $redirectUrl = '';


        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $userId = auth()->id();

            try {
                // Attempt to find the record by ID
                $facilityGroup = FacilityGroupsModel::where('id', $request->id)
                    ->where('user_id', $userId)
                    ->firstOrFail();

                // If found, it's an edit operation
                $message = 'Facility group updated successfully.';
            } catch (\Throwable $th) {
                // If not found, create a new record
                $facilityGroup = new FacilityGroupsModel;
                $message = 'Facility group created successfully.';
            }

            // Set the attributes
            $facilityGroup->name = $request->name;
            $facilityGroup->description = $request->description;
            $facilityGroup->user_id = $userId;

            // Save the record
            $facilityGroup->save();

            // Get the ID of the newly created or updated record
            $facilityGroupId = $facilityGroup->id;

            $redirectUrl = route('vendor.facilities.edit', ['id' => $facilityGroupId]);

            $status = "1";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'redirectUrl' => $redirectUrl]);
    }


    public function store_facility_item(Request $request)
    {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };


        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'icon' => 'required',
            'facilityGroupId' => 'required'
        ]);


        $status = "0";
        $message = "";
        $errors = [];


        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

        } else {


            // Get the current user ID
            $userId = auth()->id();

            // Try to check if the facility group id is not belong to the current user then return error
            $facilityGroup = FacilityGroupsModel::where('id', $request->facilityGroupId)
                ->where('user_id', $userId)
                ->first();

            if (!$facilityGroup) {
                return $returnResponse('0', 'Facility group not found.');
            }

            // Create the facility item
            $facilityItem = new FacilityItems;

            // Upload the image
            if ($request->file("icon")) {
                $response = image_upload($request, $this->pathT , 'icon');
                $facilityItem->icon = $response['link'];
            }

            // Set the attributes
            $facilityItem->facility_group_id = $request->facilityGroupId;
            $facilityItem->name = $request->name;
            $facilityItem->extra_info = $request->extra_info;

            // Save the record
            $facilityItem->save();

            $status = "1";

            // Return the data
            return $returnResponse(1, "Facility item added successfully!", [], ['image_url'=> get_uploaded_image_url($facilityItem->icon, $this->pathT)]);
        }

        echo $returnResponse($status, $message, $errors);
    }


    // Delete the factility group
    public function delete(Request $request) {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };


        $validator = Validator::make($request->all(), [
            'facilityGroupId' => 'required'
        ]);


        $status = "0";
        $message = "";
        $errors = [];


        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

        } else {


            // Get the current user ID
            $userId = auth()->id();

            // Try to check if the facility group id is not belong to the current user then return error
            $facilityGroup = FacilityGroupsModel::where('id', $request->facilityGroupId)
                ->where('user_id', $userId)
                ->first();

            if (!$facilityGroup) {
                return $returnResponse('0', 'Facility group not found.');
            }

            // Delete the row
            FacilityGroupsModel::destroy($request->facilityGroupId);

            // Return the data
            return $returnResponse(1, "Facility item deleted successfully!");
        }

        echo $returnResponse($status, $message, $errors);

    }


    public function delete_facility_item(Request $request) {

        $returnResponse = function ($status, $message, $errors = [], $data = null) {
            return json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'data' => $data]);
        };


        $validator = Validator::make($request->all(), [
            'facilityItemId' => 'required',
            'facilityGroupId' => 'required'
        ]);


        $status = "0";
        $message = "";
        $errors = [];


        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

        } else {


            // Get the current user ID
            $userId = auth()->id();

            // Try to check if the facility group id is not belong to the current user then return error
            $facilityGroup = FacilityGroupsModel::where('id', $request->facilityGroupId)
                ->where('user_id', $userId)
                ->first();

            if (!$facilityGroup) {
                return $returnResponse('0', 'Facility group not found.');
            }

            // Delete the row
            FacilityItems::destroy($request->facilityItemId);

            // Return the data
            return $returnResponse(1, "Facility item deleted successfully!");
        }

        echo $returnResponse($status, $message, $errors);

    }

}
