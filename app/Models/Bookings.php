<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bookings extends Model
{
    use HasFactory;

    public function package()
    {
        return $this->belongsTo('App\Models\Vendor\VendorPackage', 'package_id','id');
    }
    public function provider()
    {
        return $this->belongsTo('App\Models\User', 'provider_user_id','id');
    }
    public function customer()
    {
        return $this->belongsTo('App\Models\User', 'user_id','id');
    }
    public function yatch()
    {
        return $this->belongsTo('App\Models\Vendor\Yatch', 'yatch_id','id');
    }
    public function getCreatedAtAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
    public function getUpdatedAtAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
    public function booking_addons(){
         return $this->hasMany(BookingAddons::class, 'booking_id', 'id');
    }
    public function booking_products(){
         return $this->hasMany(BookingProducts::class, 'booking_id', 'id');
    }
    public function category_texts(){
         return $this->hasMany(CategoryTexts::class, 'booking_id', 'id');
    }

    public function modifyRequest()
    {
        return $this->hasOne(ModifyRequest::class, 'booking_id', 'id');
    }
}
