<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Vendor\Product;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\VendorAddon;
use App\Models\Vendor\VendorPackage;
use App\Models\Vendor\VendorPackageInclude;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use App\Models\Vendor\VendorUserDetail;
use App\Models\Vendor\Yatch;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;



    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'emirates_id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public $appends = ['emirates_id_url'];

    public static function update_password($id,$password){
        return DB::table("users")->where("id",'=',$id)->update(['password' =>bcrypt($password)]);
    }

    public function getEmiratesIdUrlAttribute(){
        return $this->emirates_id ? get_uploaded_image_url($this->emirates_id, 'vendor_user') : '';
    }


    public function vendorUserDetail()
    {
        return $this->hasOne(VendorUserDetail::class);
    }


    public function customerUserDetail()
    {
        return $this->hasOne(CustomerUserDetail::class);
    }

    // vendor_details
    public function vendor_details()
    {
        return $this->hasOne(VendorUserDetail::class);
    }

    // yatches
    public function vendorYatches()
    {
        return $this->hasMany(Yatch::class, 'user_id', 'id');
    }

    // vendorAddons
    public function vendorAddons()
    {
        return $this->hasMany(VendorAddon::class, 'user_id', 'id');
    }

    // vendorPackages
    public function vendorPackages()
    {
        return $this->hasMany(VendorPackage::class, 'user_id', 'id');
    }

      // vendorProducts
      public function vendorProducts()
      {
          return $this->hasMany(Product::class, 'user_id', 'id');
      }

    // vendorProductCateogiories
    public function vendorProductCategories()
    {
        return $this->hasMany(ProductCategory::class, 'user_id', 'id');
    }


    public function vendorPackageIncludes()
    {
        return $this->hasMany(VendorPackageInclude::class, 'vendor_user_id', 'id');
    }

    public static function ClearSpecificFcmToken($fcm_token)
    {
        return DB::table("users")->where("fcm_token",'=',$fcm_token)->update(['fcm_token' => null]);
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

}
