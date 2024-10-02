<?php

namespace App\Models\Vendor;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Vendor\YachtRatesSchedule;
use App\Models\YachtType;
use App\Models\YachTimeSchedules;
use App\Models\YatchNormalRates;

class Yatch extends Model
{
    // use SoftDeletes;
    use SoftDeletes;

    protected $fillable = ['user_id', 'name', 'capacity', 'size', 'rules'];

    protected $hidden = ['document', 'document_url'];

    protected $appends = ['document_url', 'approved'];

    public function photos()
    {
        return $this->hasMany(YatchPhoto::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ratesSchedule()
    {
        return $this->hasOne(YachtRatesSchedule::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'yacht_attach_facilities', 'yacht_id', 'facility_id');
    }

    // blong to yatch type
    public function yatchType()
    {
        return $this->belongsTo(YachtType::class, 'type');
    }

    /**
     * Get the rates for the yatch.
     */
    public function rates()
    {
        return $this->hasMany(YatchRate::class, 'yatch_id');
    }

    public function normal_rates(){
        return $this->hasMany('App\Models\YatchNormalRates','yatch_id','id');
    }

    /**
     * Get the offers for the yatch.
     */
    public function offers() {
        return $this->hasMany(YachtOffer::class, 'yacht_id');
    }


    // YachtOrders
    public function orders()
    {
        return $this->hasMany(YachtOrder::class, 'yatch_id');
    }

    public function packages() {
        return $this->hasMany(VendorPackage::class, 'yatch_id');
    
    }

    public function getDocumentUrlAttribute()
    {
        return $this->document ? get_uploaded_image_url($this->document, 'yatch') : null;
    }

    public function yachTime() {
        return $this->hasMany(YachTimeSchedules::class, 'yatch_id');
    
    }
    public function normalRates() {
        return $this->hasMany(YatchNormalRates::class, 'yatch_id');
    
    }
   



    // @todo implement the actual logic
    public function getApprovedAttribute()
    {
        return $this->active;
    }

    
    public function getTypeTextAttribute()
    {
        return $this->yatchType ? $this->yatchType->name : null;
    }

}
