<?php

namespace App\Models\Vendor;

use App\Models\CountryModel;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\HearAboutUs;
use Illuminate\Database\Eloquent\Casts\Attribute;


class VendorUserDetail extends Model
{

    protected $appends = ['logo_url'];

    protected $fillable = [
        'user_id',
        'logo',
        'date_of_birth',
        'latitude',
        'longitude',
        'location_name',
        'is_company',
        'company_name',
        'gender',
        'account_type',
        'username',
        'family_name',
        'profile_picture'
    ];

    //protected $appends = ['provider_name'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function hearAboutUs()
    {
        return $this->belongsTo(HearAboutUs::class, 'hear_about_us_id', 'id');
    }

    // Nationlaity belogns to the country model
    public function nationality()
    {
        return $this->belongsTo(CountryModel::class, 'nationality', 'id');

    }

    public function getLogoUrlAttribute()
    {
        return $this->logo ? get_uploaded_image_url($this->logo, 'vendor_user') : '';
    }

    /**
     * Get the user's profile picture.
     */
    protected function profilePicture(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? get_uploaded_image_url($value, 'vendor_user') : '',
        );
    }

}
