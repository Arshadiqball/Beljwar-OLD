<?php

namespace App\Models\Vendor;

use App\Models\Categories;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Vendor\VendorFacilityGroups;
use App\Models\Vendor\Yatch;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorPackage extends Model
{

    // use SoftDeletes;
    use SoftDeletes;

    protected $appends = ['tax', 'total_ratings', 'reveiws_count','offer_label_text','offer_percentage'];

    protected $fillable = [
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
        'user_id',
        'yatch_id'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function medias()
    {
        return $this->hasMany(PackageMedia::class);
    }
    public function videos()
    {
        return $this->hasMany(PackageMedia::class)->where(['file_type'=>'video']);
    }
    public function images()
    {
        return $this->hasMany(PackageMedia::class)->where(['file_type'=>'image']);
    }


    // has many categories
    public function categories()
    {
        return $this->belongsToMany(Categories::class, 'vendor_package_categories', 'vendor_package_id', 'category_id');
    }

    // has many facilities
    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'vendor_package_facilities', 'vendor_package_id', 'facility_id');
    }

    public function includes()
    {
        return $this->belongsToMany(VendorPackageInclude::class, 'vendor_package_attach_include', 'vendor_package_id', 'include_id');
    }


    // has many addons
    public function ad_ons()
    {
        return $this->hasMany('App\Models\VendorPackageAddons','vendor_package_id','id');
    }
    public function addons()
    {
        return $this->belongsToMany(VendorAddon::class, 'vendor_package_addons', 'vendor_package_id', 'addon_id');
    }



    public function yatch()
    {
        return $this->belongsTo(Yatch::class, 'yatch_id');
    }


    // Has many packageproduct
    public function products()
    {
        return $this->hasMany(PackageProduct::class, 'package_id');
    }



    // Has many package booking orders
    public function packageOrders()
    {
        return $this->hasMany(PackageOrder::class, 'package_id');
    }

    // loop through images and ny the name check if the extension is of the imaage then return
    public static function getImagesOnly($package)
    {
        $images = [];
        foreach ($package->medias as $media) {
            $ext = pathinfo($media->name, PATHINFO_EXTENSION);
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                $images[] = $media;
            }
        }
        return $images;
    }


    public function getTaxAttribute()
    {

        // Get settings
        $tax = getTax();

        // If the offer price is mentioned and not zero then convert the tax esle on the price
        if ($this->offer_price && $this->offer_price != 0) {
            return floatval($this->offer_price) * $tax / 100;
        } else {
            return floatval($this->price) * $tax / 100;
        }


        return 0;
    }

    public function getTotalRatingsAttribute() {

        // @todo add the real ratings

        return 4.5;
    }

    public function getReveiwsCountAttribute() {

        // @todo add the real ratings

        return 100;
    }
    public function getOfferlabelTextAttribute(){
        if($this->offer_price){
            $percentage = ( ($this->price - $this->offer_price) / $this->price ) * 100;
            $percentage=round($percentage,2);
            if($percentage > 0){
                return "Up to {$percentage}% OFF on booking";
            }
            return '';
        }else{
            return '';
        }
        
    }
    public function getOfferPercentageAttribute(){
        if($this->offer_price){
        $percentage = ( ($this->price - $this->offer_price) / $this->price ) * 100;
        return $percentage=round($percentage,2);
        }else{
            return '';
        }
    }

}
