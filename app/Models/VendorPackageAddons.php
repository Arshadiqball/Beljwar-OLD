<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorPackageAddons extends Model
{
    use HasFactory;
    protected $table='vendor_package_addons';
    public $timestamps = false;

    public function addon(){
        return $this->belongsTo('App\Models\Vendor\VendorAddon','addon_id','id');
    }
}
