<?php

use App\Http\Controllers\admin\FacilityController;
use App\Http\Controllers\admin\YachtTypeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\vendor\PackageController;
use App\Http\Controllers\vendor\YacthRateController;
use App\Http\Controllers\vendor\YacthRateScheduleController;
use App\Models\Vendor\YachtRatesSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;




// Route::get('/modify-table', function () {

//     Schema::table('yatches', function (Blueprint $table) {

//         $table->string('year_refit')->nullable();

//     });

//     return response()->json(['message' => 'Done']);
// });


Route::middleware('sanctum.custom_token')->prefix("v1")->name("api.v1.")->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});



Route::controller(\App\Http\Controllers\admin\CustomerUsersController::class)->prefix("v1/auth")->name("api.v1.")->group(function () {

    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login_provider', [AuthController::class, 'login_provider'])->name('login_provider');
    Route::post('/logout', [AuthController::class, 'apiLogout'])->name('logout');
    Route::post("/confirm_phone_code", "apiVerifyOtp");
    Route::post("/resend_phone_code", "apiResendPhoneCode");
    Route::post("/forgot_password", "apiForgetPassword");
    Route::post("/resend_forgot_password_otp", "apiResendForgetPasswordOtp");
    Route::post("/reset_password_otp_verify", "apiResetPasswordVerifyOtp");
    Route::post("/reset_password", "apiResetPassword");
    Route::post('/email_check', [AuthController::class, 'email_check'])->name('email_check');
});


Route::middleware('sanctum.custom_token')->get('/user', function (Request $request) {
    return $request->user();
});


// Non protected: Customer routes
Route::controller(\App\Http\Controllers\admin\CustomerUsersController::class)->prefix("v1/customer")->name("api.v1.")->group(function () {
    Route::post("/verify-otp", "apiVerifyOtp");

    Route::post('/wallet_payment_init','wallet_payment_init');
    Route::post('/wallet_recharge','wallet_recharge');
    Route::post('/wallet_details','wallet_details');

});


// Packages routes
Route::namespace('App\Http\Controllers\admin')->prefix("v1/packages")->name("api.v1.packages.")->group(function () {


    // ----- Public Api Calls ----

    // Get all categories
    Route::post("/categories/all", "Category@apiGetCategories");

    // Get packages by category id
    Route::namespace('\App\Http\Controllers\vendor')->group(function () {

        // Get the packages by category id
        Route::post("/category/packages", "PackageController@apiGetPackagesByCategory");

        // Get the package by id
        Route::post("/item", "PackageController@apiGetPackageById");
    });


    // --------------------------------------------------------------------


});


// Vendor routes
Route::namespace('App\Http\Controllers\admin')->middleware(['sanctum.custom_token', 'is_vendor'])->prefix("v1/vendor")->name("api.v1.vendor.")->group(function () {


    Route::post('delete_user', 'API\VendorUsersController@delete_user');

    // update vendor profile
    Route::post("/update-profile", "VendorUsersController@apiUpdateProfile");
});


// Vendor Protected Yacht routes
Route::namespace('App\Http\Controllers\vendor')->prefix("v1/provider/yachts")->middleware(['sanctum.custom_token', 'is_vendor'])->name("api.v1.yacht.")->group(function () {

    // Get all yachts
    Route::post("/all", "YatchController@apiGetAllYachts");

    // Get the yacht by id
    Route::post("/item", "YatchController@apiGetYachtById");

    // Create/update a yacht
    Route::post("/create-update", "YatchController@apiCreateUpdateYacht");

    Route::post("/dashboard_finance", "YatchController@dashboard_finance");

    Route::post("/dashboard_customer", "YatchController@dashboard_customer");

    Route::post("/dashboard_bookings", "YatchController@dashboard_bookings");

    // Delete image
    Route::post("/delete-image", "YatchController@apiDeleteYachtImage");

    // Delete document
    Route::post("/delete-document", "YatchController@apiDeleteYachtDocument");

    Route::post("/add_product_categories", "YatchController@add_product_categories");
    Route::post("/get_my_product_categories", "YatchController@get_my_product_categories");
    Route::post("/delete_product_categories", "YatchController@delete_product_categories");
    Route::post("/add_product", "YatchController@add_product");
    Route::post("/get_my_products", "YatchController@get_my_products");
    Route::post("/delete_product", "YatchController@delete_product");
    Route::post("/packages_list", "YatchController@packages_list");
    Route::post("/delete_package", "YatchController@delete_package");
    Route::post("/packages_yatch_list", "YatchController@packages_yatch_list");
    Route::post("/get_manul_booking_overview", "YatchController@get_manul_booking_overview");
    Route::post("/get_yatch_day_slots", "YatchController@get_yatch_day_slots");
    Route::post("/get_yatch_day_to_slots_for_package", "YatchController@get_yatch_day_to_slots_for_package");
    Route::post("/complete_manual_booking", "YatchController@complete_manual_booking");
    Route::post("/get_bookings", "YatchController@get_bookings");
    Route::post("/get_booking_details", "YatchController@get_booking_details");
    Route::post("/modify_request", "YatchController@modify_request");
    Route::post("/toggle_publish", "YatchController@toggle_publish");
    Route::post("/add_addon_product", "YatchController@add_addon_product");
    Route::post("/get_my_addon_products", "YatchController@get_my_addon_products");
    Route::post("/delete_addon_product", "YatchController@delete_addon_product");
    Route::post("/delete_yatch", "YatchController@delete_yatch");

    // Uodate the facilities
    Route::post("/update-facilities", "YatchController@apiUpdateFacilities");
    Route::post("/get_facilities", "YatchController@get_facilities");
    Route::post("/create_package", "YatchController@create_package");
    Route::post("/update_package_medias", "YatchController@update_package_medias");
    Route::post("/remove_media", "YatchController@remove_media");
    Route::post("/get_package_categories", "YatchController@get_package_categories");
    Route::post("/search_products", "YatchController@search_products");
    Route::post("/get_addon_categories", "YatchController@get_addon_categories");
    Route::post("/search_addons", "YatchController@search_addons");
    Route::post("/update_product_addon", "YatchController@update_product_addon");
    Route::post("/update_package_facility", "YatchController@update_package_facility");
    Route::post("/remove_product", "YatchController@remove_product");
    Route::post("/remove_addon", "YatchController@remove_addon");
    Route::post("/get_overview", "YatchController@get_overview");
    Route::post("/complete_data", "YatchController@complete_data");
    // Change the status
    Route::post("/change-active", "YatchController@apiChangeYachtStatus");
    
    Route::post("/notify", "YatchController@notify");


    // Rates Api
    Route::prefix("/rates")->name("rates.")->group(function () {


        // Add update rates
        Route::post("/add-update", [YacthRateController::class, "apiUpdateRates"]);

        // Delete rates
        Route::post("/delete", [YacthRateController::class, "apiDeleteRates"]);

        // Schedule routes
        Route::post("/schedules", [YacthRateScheduleController::class, "apiUpdateYachtSchedules"]);

        Route::post("/update_yath_slots", [YacthRateScheduleController::class, "update_yath_slots"]);
        Route::post("/get_yath_slots", [YacthRateScheduleController::class, "get_yath_slots"]);

        Route::post("/update_yath_normal_rates", [YacthRateController::class, "update_yath_normal_rates"]);
        Route::post("/add_update_yath_special_rates", [YacthRateController::class, "add_update_yath_special_rates"]);
        Route::post("/add_update_yath_today_rates", [YacthRateController::class, "add_update_yath_today_rates"]);
        Route::post("/toggle_today_override", [YacthRateController::class, "toggle_today_override"]);
        Route::post("/toggle_special_override", [YacthRateController::class, "toggle_special_override"]);
        Route::post("/get_all_rates", [YacthRateController::class, "get_all_rates"]);
        Route::post("/remove_today_rates", [YacthRateController::class, "remove_today_rates"]);
        Route::post("/remove_special_rates", [YacthRateController::class, "remove_special_rates"]);
    });

    // Offer controlers
    Route::prefix("/offers")->name("offers.")->group(function () {

        // Get all user offers
        Route::post("/all", "YachtOfferController@apiGetOffers");

        // Create/update an offer
        Route::post("/create-update", "YachtOfferController@apiCreateUpdateOffer");
        Route::post("/delete", "YachtOfferController@apideleteOffer");
    });
});


// Yacht and offers routes
Route::namespace('App\Http\Controllers\vendor')->prefix("v1/yachts")->name("api.v1.yacht.")->group(function () {


    // Get all yachts
    Route::post("/all", "YatchController@apiGetAllYachts");

    // Get the yacht by id
    Route::post("/item", "YatchController@apiGetYachtById");



    // Get all offers
    Route::prefix("/offers")->name("offers.")->group(function () {

        // Get all offers
        Route::post("/all", "YachtOfferController@apiGetOffers");

        // Get the offer by id
        Route::post("/item/{id}", "YachtOfferController@apiGetOfferById");
    });



    // ------------- Todo Wrap these with the 'sanctum.custom_token' and the vendor login check middleware ------------



    // ----------------------------------------------------------------------------------------------------------------




    // Admin facilities and types controllers
    Route::namespace('\App\Http\Controllers\admin')->group(function () {

        // Get the all facilities
        Route::post("/facilities", [FacilityController::class, "apiGetFacilities"]);

        // Get all yacht types
        Route::post("/types", [YachtTypeController::class, "apiGetYachtTypes"]);
    });

    // Offer controlers
    Route::prefix("/offers")->name("offers.")->group(function () {

        // Get all offers
        Route::post("/all", "YachtOfferController@apiGetOffers");

        // Get the offer by id
        Route::post("/item/{id}", "YachtOfferController@apiGetOfferById");
    });
});


// Non protected routes
Route::namespace('App\Http\Controllers\admin')->prefix("v1")->name("api.v1.")->group(function () {



    // Routes prefix with general
    Route::prefix("general")->name("customer.")->group(function () {

        Route::post('get_social_data', 'HearAboutUsController@get_social_data')->name('get_social_data');

        Route::post('help_and_support', 'HearAboutUsController@helpAndSupport')->name('help_and_support');

        Route::get("/countries", "CountryController@apiGetCountries");

        //hear about us
        Route::get("/hear-about-us", "HearAboutUsController@apiGetHearAboutUs");
    });

    // Routes prefix with customer
    Route::prefix("customer")->name("customer.")->group(function () {

        Route::post("/register", "CustomerUsersController@apiRegisterUser");
    });
    Route::middleware('sanctum.custom_token')->prefix("customer")->name("customer.")->group(function () {


        Route::post('delete_user', 'CustomerUsersController@delete_user');

        Route::post("/update-profile", "CustomerUsersController@apiUpdateProfile")->name('update-profile');
    });

    // Routes prefix with vendor
    Route::prefix("vendor")->name("vendor.")->group(function () {

        Route::post("/register", "VendorUsersController@apiRegisterUser");
    });
});

Route::namespace("App\Http\Controllers")->prefix('v1')->name("api.v1")->group(function() {
    Route::post("/home","HomeApiController@index")->name("user.home");
    Route::post("/get_offers","HomeApiController@get_offers")->name("user.get_offers");
    Route::post("/package_search","HomeApiController@package_search")->name("user.package_search");
    Route::post("/package_search_auto_suggest","HomeApiController@package_search_auto_suggest")->name("user.package_search_auto_suggest");
    Route::post("/toggle_wishlist","HomeApiController@toggle_wishlist")->name("user.toggle_wishlist");
    Route::post("/get_wish_list","HomeApiController@get_wish_list")->name("user.get_wish_list");
    Route::post("/yatch_search","HomeApiController@yatch_search")->name("user.yatch_search");
    Route::post("/yatch_search_auto_suggest","HomeApiController@yatch_search_auto_suggest")->name("user.yatch_search_auto_suggest");
    Route::post("/package_details","HomeApiController@package_details")->name("user.package_details");
    Route::post("/yatch_details","HomeApiController@yatch_details")->name("user.yatch_details");
    Route::post("/get_day_slots","HomeApiController@get_yatch_day_slots")->name("user.get_yatch_day_slots");
    Route::post("/get_yatch_day_to_slots_for_package","HomeApiController@get_yatch_day_to_slots_for_package")->name("user.get_yatch_day_to_slots_for_package");
    Route::post("/checkout","HomeApiController@checkout")->name("user.checkout");
    Route::post("/payment_init","HomeApiController@payment_init")->name("user.payment_init");
    Route::post("/complete_booking","HomeApiController@complete_booking")->name("user.complete_booking");
    Route::post("/get_bookings","HomeApiController@get_bookings")->name("user.get_bookings");
    Route::post("/get_booking_details","HomeApiController@get_booking_details")->name("user.get_booking_details");
    Route::post("/rate_review","HomeApiController@rate_review")->name("user.rate_review");
    Route::post("/cancel_booking","HomeApiController@cancel_booking")->name("user.cancel_booking");
    Route::post("/cancel_init_requirement","HomeApiController@cancel_init_requirement")->name("provider.cancel_booking_provider");

    Route::post('/change_password','HomeApiController@change_password');
    Route::post('/change_phone_number','HomeApiController@change_phone_number');
    Route::post('/verify_change_phone_number_otp','HomeApiController@verify_change_phone_number_otp');
    Route::post('/get_reviews','HomeApiController@get_reviews');
    Route::post('/get_profile','HomeApiController@get_profile');

    //cms
    Route::post('get_page','CMSController@get_page')->name('cms.get_page');
    Route::post('faq','CMSController@faq')->name('cms.faq');

    Route::get('package_related_by_user_id/{userId}', [PackageController::class , 'get_package_related_by_user_id']);
} );
