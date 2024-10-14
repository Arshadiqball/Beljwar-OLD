<?php

use App\Http\Controllers\admin\UsersController;
use App\Http\Middleware\IsAdmin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\admin\BookingController;
Route::get('/clear', function () {
    Artisan::call('optimize');
    Artisan::call('optimize:clear');
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('config:cache');
    Artisan::call('view:clear');
    dd('cleared');
});


Route::get('/change_order_status', function () {

    // // change all package orders and yacht orders rows status to upcoming
    // $package_orders = DB::table('package_orders')->update(['status' => 'upcoming']);
    // $yacht_orders = DB::table('yacht_orders')->update(['status' => 'upcoming']);

    // Optionally, you can return a response to indicate success or failure
    return "Status changed successfully";
});


Route::get('/admin', 'App\Http\Controllers\admin\LoginController@login')->name('admin.login');
Route::post('admin/check_login', 'App\Http\Controllers\admin\LoginController@check_login')->name('admin.check_login');


// ------------ Admin Routes -------------

Route::namespace('App\Http\Controllers\admin')->prefix('admin')->middleware('admin')->name('admin.')->group(function () {

    Route::get("faq", "FaqController@index")->name('faq');
    Route::match(array('GET', 'POST'), 'faq/create', 'FaqController@create');
    Route::get("faq/edit/{id}", "FaqController@edit");
    Route::post("faq/update", "FaqController@update");
    Route::delete("faq/delete/{id}", "FaqController@delete");

    Route::get('access-restricted', 'AdminUserController@access_restricted')->name('restricted_page');
    Route::get('dashboard', 'DashboardController@dashboard')->name('dashboard');
    Route::get('change-password', 'AdminController@changePassword')->name('change.password');
    Route::post('change-password', 'AdminController@changePasswordSave')->name('change.password.save');
    Route::get('logout', 'LoginController@logout')->name('logout');

    Route::match(array('GET', 'POST'), 'change_password', 'UsersController@change_password');
    Route::match(array('GET', 'POST'), 'change_user_password', 'UsersController@change_user_password');


    // Cms pages
    Route::get('cms_pages', 'PagesController@index')->name('cms_pages');
    Route::get('page/create', 'PagesController@create')->name('cms_pages.add');
    Route::get('page/edit/{id}', 'PagesController@edit')->name('cms_pages.edit');
    Route::post('page/save', 'PagesController@save')->name('cms_pages.save');
    Route::delete('page/delete/{id}', 'PagesController@delete')->name('cms_pages.delete');

    // Settings
    Route::get('settings', 'PagesController@settings')->name('settings');
    Route::post('setting_store', 'PagesController@setting_store')->name('settings.store');

    // Coupon
    Route::resource("coupons", "CouponController");

    // Country
    Route::resource("country", "CountryController");

    // Where did you hear about us
    Route::resource("where_did_you_hear_about_us", "HearAboutUsController");

    // Yacht Type
    Route::resource("vendors/yacht_type", "YachtTypeController", ['as' => 'vendors']);

    Route::get('/yatch-providers', [YatchController::class, 'getProviders'])->name('yatch.providers');

    // Package Category
    Route::get("category/all", "Category@getAllCategories")->name("package.category.all");
    Route::get("category", "Category@index")->name("package.category");
    Route::get("category/create", "Category@create");
    Route::post("category/change_status", "Category@change_status");
    Route::get("category/edit/{id}", "Category@edit");
    Route::post("category/delete", "Category@destroy");
    Route::post("save_category", "Category@store");
    Route::match(array('GET', 'POST'), 'category/sort', 'Category@sort');

    // Addon Category
    Route::get("addon-category", "AddonCategory@index")->name("addon.category");
    Route::get("addon-category/create", "AddonCategory@create")->name("addon.category.create");
    Route::post("addon-category/change_status", "AddonCategory@change_status")->name("addon.category.change_status");
    Route::get("addon-category/edit/{id}", "AddonCategory@edit")->name("addon.category.edit");
    Route::post("addon-category/delete", "AddonCategory@destroy")->name("addon.category.delete");
    Route::post("save_addon_category", "AddonCategory@store");


    // Users
    Route::get('all', 'AdminUserController@all_users')->name('all');
    Route::get('/users/category/{categoryId}', [UsersController::class, 'getProvidersByCategory']);
    // Route::get('customers', 'AdminUserController@customers')->name('customers');

    // Customer User
    Route::get('customers', 'CustomerUsersController@index')->name('customers.index');
    Route::get('customers/create', 'CustomerUsersController@create')->name('customers.create');
    Route::get('customers/edit/{id}', 'CustomerUsersController@edit')->name('customers.edit');
    Route::post('customers/save', 'CustomerUsersController@store')->name('customers.save');
    Route::post('customers/change_status', 'CustomerUsersController@change_status')->name('customers.change_status');


    // Facilities
    Route::get("facilities", "FacilityController@index")->name('facilities.index');
    Route::get("facility/create", "FacilityController@create")->name('facilities.create');
    Route::post("facilities/change_status", "FacilityController@change_status")->name('facilities.change_status');
    Route::get("facilities/edit/{id}", "FacilityController@edit")->name('facilities.edit');
    Route::delete("facilities/delete/{id}", "FacilityController@destroy")->name('facilities.delete');
    Route::post("save_facility", "FacilityController@store")->name('facilities.store');

    // Vendor users
    Route::get('vendors', 'VendorUsersController@index')->name('vendors');
    Route::get('vendors/create', 'VendorUsersController@create')->name('vendors.create');
    Route::get('vendors/edit/{id}', 'VendorUsersController@edit')->name('vendors.edit');
    Route::post('vendors/save', 'VendorUsersController@store')->name('vendors.save');
    Route::post('vendors/change_status', 'VendorUsersController@change_status')->name('vendors.change_status');
    Route::post('vendors/delete-media', 'VendorUsersController@deleteMedia')->name('vendors.delete_media');


});


// ----------- Admin/customers Routes -------------

Route::namespace('App\Http\Controllers\admin')->prefix('admin')->middleware('admin')->name('admin.')->group(function () {

    // Wallet
    Route::get('customers/wallet/{type}/{user_id}', 'WalletController@index')->name('wallet.index');
    Route::post('customers/wallet/balance_save/{type}/{user_id}', 'WalletController@saveWalletBalance')->name('wallet.balance_save');
    Route::get('customers/transactions/view/{type}/{user_id}/{id}', 'WalletController@transaction_view')->name('wallet.transactions.view');
});


// ------------ Admin/Vendors Routes -------------
Route::namespace('App\Http\Controllers\vendor')->prefix('admin')->middleware('admin')->name('admin.')->group(function () {


    // package includes
    Route::get('vendors/package_includes/{type}/{user_id}', 'VendorPackageIncludeController@index')->name('package_includes.index');
    Route::get('vendors/package_includes/create/{type}/{user_id}', 'VendorPackageIncludeController@create')->name('package_includes.create');
    Route::get('vendors/package_includes/edit/{type}/{user_id}/{id}', 'VendorPackageIncludeController@edit')->name('package_includes.edit');
    Route::post('vendors/package_includes/save/{type}/{user_id}', 'VendorPackageIncludeController@store')->name('package_includes.save');
    Route::post('vendors/package_includes/delete/{type}/{user_id}', 'VendorPackageIncludeController@delete')->name('package_includes.delete');

    // Vendors Yatch
    Route::get('vendors/yatchs/{type}/{user_id}', 'YatchController@index')->name('yatch.index');
    Route::get('vendors/yatchs_create/{type}/{user_id}', 'YatchController@create')->name('yatch.create');
    Route::get('vendors/yatchs_edit/{type}/{user_id}/{id}', 'YatchController@edit')->name('yatch.edit');
    Route::post('vendors/yatchs_save/{type}/{user_id}', 'YatchController@store')->name('yatch.save');
    Route::post("vendors/yatchs_change_status/{type}/{user_id}", "YatchController@change_status")->name("yatch.change_status");
    Route::post('vendors/yatchs_delete_image/{type}/{user_id}', 'YatchController@delete_image')->name('yatch.delete_image');
    Route::post('vendors/yatchs_delete_document/{type}/{user_id}', 'YatchController@delete_document')->name('yatch.delete_document');
    Route::post('vendors/yatchs_delete', 'YatchController@delete')->name('yatch.delete');
    Route::get('vendors/yatch_schedules', 'YatchController@yatch_schedules');
    Route::get('vendors/yatch_rates', 'YatchController@yatch_rates');
    Route::get('vendors/yatch_features', 'YatchController@yatch_features');

    Route::get('vendors/yachts/all', 'YatchController@getAllYachts')->name('yatch.all');
    Route::get('vendors/yachts-by-user/{userId}', 'YatchController@getYachtsByUser')->name('yatch.get-yachts-by-user');

    // Yatch offer
    Route::get('vendors/yatch_offers/{type}/{user_id}/{yacht_id}', 'YachtOfferController@index')->name('yatch_offers.index');
    Route::get('vendors/yatch_offers_create/{type}/{user_id}/{yacht_id}', 'YachtOfferController@create')->name('yatch_offers.create');
    Route::get('vendors/yatch_offers_edit/{type}/{user_id}/{yacht_id}/{id}', 'YachtOfferController@edit')->name('yatch_offers.edit');
    Route::post('vendors/yatch_offers_save/{type}/{user_id}/{yacht_id}', 'YachtOfferController@store')->name('yatch_offers.save');
    Route::post('vendors/yatch_offers_delete/{type}/{user_id}/{yacht_id}', 'YachtOfferController@delete')->name('yatch_offers.delete');
    Route::post('vendors/yatch_offers_change_status/{type}/{user_id}/{yacht_id}', 'YachtOfferController@change_status')->name('yatch_offers.change_status');


    // Package booking
    Route::get('customers/package-booking/{type}/{user_id}', 'PackageBookingController@index')->name('package_booking.index');
    Route::get('customers/package_booking/view/{type}/{user_id}/{id}', 'PackageBookingController@view')->name('package_booking.view');
    Route::get('customers/package-booking_v2/{type}/{user_id}', 'PackageBookingController@index_v2')->name('package_booking.index_v2');
    Route::get('customers/package_booking/view_v2/{id}', 'PackageBookingController@view_v2')->name('package_booking.view_v2');
    Route::get('customers/package_booking/{id}/reschedule', 'PackageBookingController@getRescheduleDetails')->name('package_booking.reschedule');
    Route::post('customers/package_booking/reschedule', 'PackageBookingController@saveReschedule')->name('package_booking.save.reschedule');
    Route::post('customers/package_booking/get-available-slots', 'PackageBookingController@getAvailableSlots')->name('package_booking.available.slots');

    Route::get('customers/package_booking/{id}/cancel', 'PackageBookingController@cancelBookingPopup')->name('package_booking.cancel');
    Route::post('customers/package_booking/cancel', 'PackageBookingController@saveCancel')->name('package_booking.save.cancel');

    Route::delete('customers/package_booking/{id}/delete', 'PackageBookingController@deleteBooking')->name('package_booking.delete');

    // Yacht booking
    Route::get('customers/yacht-booking/{type}/{user_id}', 'YachtBookingController@index')->name('yacht_booking.index');
    Route::get('customers/yacht-booking_v2/{type}/{user_id}', 'YachtBookingController@index_v2')->name('yacht_booking.index_v2');
    Route::get('customers/yacht-booking/view/{type}/{user_id}/{id}', 'YachtBookingController@view')->name('yacht_booking.view');
    Route::get('customers/yacht-booking_detail/view_v2/{id}', 'YachtBookingController@view_v2')->name('yacht_booking.view_v2');


    //Modify Request
    Route::get('customers/modify-request/{type}/{user_id}', 'ModifyRequestController@index')->name('modify_request.index');
    Route::get('customers/modify-request_detail/view/{id}', 'ModifyRequestController@view')->name('modify_request.view');

    //booking reviews
    Route::get('customers/booking_reviews', 'BookingController@index')->name('booking_reviews.index');

    // Addon
    Route::get('vendors/addons/{type}/{user_id}', 'AddonsController@index')->name('addon.index');
    Route::get('vendors/addons_create/{type}/{user_id}', 'AddonsController@create')->name('addon.create');
    Route::get('vendors/addons_edit/{type}/{user_id}/{id}', 'AddonsController@edit')->name('addon.edit');
    Route::post('vendors/addons_save/{type}/{user_id}', 'AddonsController@store')->name('addon.save');
    Route::post('vendors/addons_delete}', 'AddonsController@delete')->name('addon.delete');


    // Product Category
    Route::get("vendors/product-category/{type}/{user_id}", "ProductCategoryControllerA@index")->name("product.category");
    Route::get("vendors/product-category-create/{type}/{user_id}", "ProductCategoryControllerA@create")->name("product.category.create");
    Route::post("vendors/product-category-change-status/{type}/{user_id}", "ProductCategoryControllerA@change_status")->name("product.category.change_status");
    Route::get("vendors/product-category-edit/{type}/{user_id}/{id}", "ProductCategoryControllerA@edit")->name("product.category.edit");
    Route::post("vendors/product-category-delete/{type}/{user_id}", "ProductCategoryControllerA@destroy")->name("product.category.delete");
    Route::post("vendors/product-category-save/{type}/{user_id}", "ProductCategoryControllerA@store")->name("product.category.save");


    // Products
    Route::get('vendors/products/{type}/{user_id}', 'ProductsController@index')->name('products.index');
    Route::get('vendors/products-create/{type}/{user_id}', 'ProductsController@create')->name('products.create');
    Route::get('vendors/products-edit/{type}/{user_id}/{id}', 'ProductsController@edit')->name('products.edit');
    Route::post('vendors/products-save/{type}/{user_id}', 'ProductsController@store')->name('products.save');
    Route::post('vendors/products-delete}', 'ProductsController@delete')->name('products.delete');
    Route::post("vendors/products-change-status/{type}/{user_id}", "ProductsController@change_status")->name("products.change_status");


    // Package
    Route::get("vendors/packages/{type}/{user_id}", "PackageController@index")->name("package.index");
    Route::get("vendors/packages_create/{type}/{user_id}", "PackageController@create")->name("package.create");
    Route::get("vendors/packages_edit/{type}/{user_id}/{id}", "PackageController@edit")->name("package.edit");
    Route::post("vendors/packages_save/{type}/{user_id}", "PackageController@store")->name("package.save");
    Route::post("vendors/packages_change_status/{type}/{user_id}", "PackageController@change_status")->name("package.change_status");
    Route::post('vendors/packages_delete_image/{type}/{user_id}', 'PackageController@delete_image')->name('package.delete_image');
    Route::post('vendors/packages_delete', 'PackageController@delete')->name('package.delete');


    // Package booking
    // Route::get('vendors/package-booking/{type}/{user_id}', 'PackageBookingController@index')->name('package_booking.index');
    // Route::get('vendors/package-booking/view/{type}/{user_id}/{id}', 'PackageBookingController@view')->name('package_booking.view');
    Route::get("vendors/packages-booking/{type}/{user_id}/{id}", "PackageBookingController@create")->name("package_booking.create");
    Route::post("vendors/packages-save/{type}/{user_id}", "PackageBookingController@store")->name("package_booking.save");
    Route::post("vendors/packages-change-status/{type}/{user_id}", "PackageBookingController@change_status")->name("package_booking.change_status");
    Route::post("vendors/change-booking-status", "PackageBookingController@change_status_v2")->name("change_booking.status");
    // Yacht booking
    Route::get("vendors/yacht-booking/{type}/{user_id}/{id}", "YachtBookingController@create")->name("yacht_booking.create");
    Route::post("vendors/yacht-booking-save/{type}/{user_id}", "YachtBookingController@store")->name("yacht_booking.save");
    Route::post("vendors/yacht-booking-change-status/{type}/{user_id}", "YachtBookingController@change_status")->name("yacht_booking.change_status");


    // Yatch Rate
    Route::get('vendors/yatch_rate/{type}/{user_id}/{id}', 'YacthRateController@index')->name('yacht_rate.index');
    Route::post('vendors/yatch_rate_save/{type}/{user_id}', 'YacthRateController@store')->name('yacht_rate.save');
    Route::post('vendors/yatch_rate_delete/{type}/{user_id}', 'YacthRateController@delete')->name('yacht_rate.delete');

    // Yacth rate schedule
    Route::get('vendors/yacht_rate_schedule/{type}/{user_id}/{id}', 'YacthRateScheduleController@edit')->name('yacht_rate_schedule.edit');
    Route::post('vendors/yacht_rate_schedule_save/{type}/{user_id}', 'YacthRateScheduleController@store')->name('yacht_rate_schedule.save');
    Route::post('vendors/yacht_rate_schedule_save/day/{type}/{user_id}', 'YacthRateScheduleController@storeDays')->name('yacht_rate_schedule.day.save');

});

// ------------ Vendor Main Routes -------------

Route::get('/vendor', 'App\Http\Controllers\vendor\LoginController@login')->name('vendor.login');
Route::post('vendor/check_login', 'App\Http\Controllers\vendor\LoginController@check_login')->name('vendor.check_login');
Route::get('/forgot-password', 'App\Http\Controllers\vendor\LoginController@forgotpassword')->name('vendor.forgot');
Route::post('vendor/check_user', 'App\Http\Controllers\vendor\LoginController@check_user')->name('vendor.check_user');




// ------------ Vendor Sub Routes -------------


Route::namespace('App\Http\Controllers\vendor')->prefix('vendor')->middleware('vendor')->name('vendor.')->group(function () {

    Route::get('logout', 'LoginController@logout')->name('logout');


    // If vendor is verified
    Route::middleware('is_vendor_verified')->group(function () {

        Route::match(array('GET', 'POST'), 'change_password', 'UsersController@change_password');
        Route::get('dashboard', 'DashboardController@dashboard')->name('dashboard');

        // Facilities
        Route::get('facilities', 'FacilityController@index')->name('facilities.index');
        Route::get('facilities/create', 'FacilityController@create')->name('facilities.create');
        Route::get('facilities/edit/{id}', 'FacilityController@edit')->name('facilities.edit');
        Route::post('facilities/delete', 'FacilityController@delete')->name('facilities.delete');
        Route::post('facilities/save', 'FacilityController@store')->name('facilities.save');
        Route::post('facilities/store_facility_item', 'FacilityController@store_facility_item')->name('facilities.store_facility_item');
        Route::post('facilities/delete_facility_item', 'FacilityController@delete_facility_item')->name('facilities.delete_facility_item');


        // Vendors Yatch
        Route::get('yatchs/{type}/{user_id}', 'YatchController@index')->name('yatch.index');
        Route::get('yatchs_create/{type}/{user_id}', 'YatchController@create')->name('yatch.create');
        Route::get('yatchs_edit/{type}/{user_id}/{id}', 'YatchController@edit')->name('yatch.edit');
        Route::post('yatchs_save/{type}/{user_id}', 'YatchController@store')->name('yatch.save');
        Route::post('yatchs_delete_image/{type}/{user_id}', 'YatchController@delete_image')->name('yatch.delete_image');




        // Addon
        Route::get('addons/{type}/{user_id}', 'AddonsController@index')->name('addon.index');
        Route::get('addons_create/{type}/{user_id}', 'AddonsController@create')->name('addon.create');
        Route::get('addons_edit/{type}/{user_id}/{id}', 'AddonsController@edit')->name('addon.edit');
        Route::post('addons_save/{type}/{user_id}', 'AddonsController@store')->name('addon.save');
        Route::post('addons_delete/{type}/{user_id}', 'AddonsController@delete')->name('addon.deelte');

        // Package
        Route::get("package", "PackageController@index")->name("package.index");
        Route::get("package/create", "PackageController@create")->name("package.create");
        Route::post("package/change_status", "PackageController@change_status")->name("package.change_status");
        Route::get("package/edit/{id}", "PackageController@edit")->name("package.edit");
        Route::delete("package/delete/{id}", "PackageController@destroy")->name("package.delete");
    });
});

// ----------------------------------

Route::get('/', function () {
    return view('welcome');
});
