<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;

class YachtOffer extends Model
{

    protected $appends = ['image_url'];

    // Use soft delete
    use SoftDeletes;


    // Belongs yacht
    public function yacht()
    {
        return $this->belongsTo(Yatch::class, 'yacht_id');
    }


    // image url
    public function getImageUrlAttribute()
    {
        return get_uploaded_image_url( $this->image, 'yacht_offers');
    }

    public static function setCompanyLogo($yachtOffer, $removeYachtProperty = true)
    {

        $company_logo_url = '';
        
        if ($yachtOffer && $yachtOffer->yacht && $yachtOffer->yacht->user && $yachtOffer->yacht->user->vendorUserDetail && $yachtOffer->yacht->user->vendorUserDetail->logo_url) {
            
            $company_logo_url = $yachtOffer->yacht->user->vendorUserDetail->logo_url;

            if ($removeYachtProperty) {
                unset($yachtOffer->yacht);
            }
        }

        $yachtOffer->company_logo = $company_logo_url;
        
    }

}
