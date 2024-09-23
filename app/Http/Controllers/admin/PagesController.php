<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;

use App\Models\Article;
use Validator;
use Illuminate\Http\Request;
use App\ContactUsQueries;
use App\Models\ContactUsSetting;
use App\Models\SettingsModel;
use App\Models\ProfileBio;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PagesController extends Controller
{




    public function index(Request $request)
    {

        if (!get_user_permission('cms_pages', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "CMS Pages";
        $cms_pages = Article::get();
        return view('admin.cms_pages.index', compact('cms_pages', 'page_heading'));
    }


    public static function getAllSettings()
    {
        $settings = Setting::get();
        $settings = $settings->pluck('meta_value', 'meta_key')->toArray();
        return $settings;
    }

    public function settings()
    {
        if (!get_user_permission('settings', 'u')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Settings";
   

        // $settings have the rows which have two columns meta_key and meta_value, so ready the array which key is meta_key and value is meta_value
        $settings = PagesController::getAllSettings();

        return view('admin.settings.create', compact('page_heading', 'settings'));
    }

    public function setting_store(Request $request)
    {

        // Allowed meta keys to update on db
        $allowedKeys = ['tax','call_number'];

        // Validate
        $validator = Validator::make($request->all(), [
            // validate tax is number
            'tax' => 'numeric',
        ]);


        if ($validator->fails()) {
            // return with  $returnResponse

            return response()->error("Validation failed", $validator->errors());
        }

        $settingsToUpdate = [];
        $settingsToCreate = [];

        foreach ($request->all() as $key => $value) {
            if (in_array($key, $allowedKeys)) {
                $settingsToUpdate[$key] = $value;
            }
        }

        // Fetch existing settings
        $existingSettings = Setting::whereIn('meta_key', array_keys($settingsToUpdate))->get();

        // Update existing settings in bulk
        $metaKeysToUpdate = $existingSettings->pluck('meta_key')->toArray();
        Setting::whereIn('meta_key', $metaKeysToUpdate)->update([
            'meta_value' => DB::raw('CASE meta_key ' . implode(' ', array_map(function ($metaKey) use ($settingsToUpdate) {
                return 'WHEN \'' . $metaKey . '\' THEN \'' . $settingsToUpdate[$metaKey] . '\' ';
            }, $metaKeysToUpdate)) . ' END')
        ]);

        // Determine settings to create
        $existingKeys = $existingSettings->pluck('meta_key')->toArray();
        foreach ($settingsToUpdate as $key => $value) {
            if (!in_array($key, $existingKeys)) {
                $settingsToCreate[] = [
                    'meta_key' => $key,
                    'meta_value' => $value
                ];
            }
        }

        // Bulk insert new settings
        if (!empty($settingsToCreate)) {
            Setting::insert($settingsToCreate);
        }


  
        Cache::forget('settings');

        return response()->success("Settings saved successfully");
    }

    public function create(Request $request)
    {

        if (!get_user_permission('cms_pages', 'c')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "Add New Page";
        $cms_page = new Article();
        $cms_page->status = 1;
        return view('admin.cms_pages.form', compact('page_heading', 'cms_page'));
    }
    public function edit(Request $request, $id)
    {

        if (!get_user_permission('cms_pages', 'u')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "Update Page";
        $cms_page = Article::where("id", $id)->first();
        return view('admin.cms_pages.form', compact('page_heading', 'cms_page'));
    }

    public function save(Request $request)
    {
        $status  = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $redirectUrl = '';
        $id      = $request->id;
        $rules   = [
            'title_en'      => 'required',
            'desc_en'       => 'required',
        ];
        $validator = Validator::make(
            $request->all(),
            $rules,
            [
                'title_en.required' => 'Title required',
                'desc_en.required' => 'Description Engish required',

            ]
        );
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();
            if ($request->id != null) {
                $cms_page = Article::find($request->id);
            } else {
                $cms_page = new Article();
            }
            $cms_page->status     = $request->status == 1 ? 1 : 0;
            $cms_page->title_en     = $request->title_en;
            $cms_page->title_ar     = $request->title_ar;
            $cms_page->desc_en = $request->desc_en;
            $cms_page->desc_ar = $request->desc_ar;
            $cms_page->save();
            $status = "1";
            $message = 'Record has been saved successfully';
        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }


    public function delete($id)
    {
        $record = Article::find($id);
        $status = "0";
        $message = "Page removal failed";
        if ($record) {
            $record->delete();
            $status = "1";
            $message = "Page removed successfully";
        }

        echo json_encode(['status' => $status, 'message' => $message]);
    }
}
