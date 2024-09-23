<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WishList extends Model
{
    use HasFactory;
    public function package()
    {
        return $this->belongsTo('App\Models\Vendor\VendorPackage', 'package_id','id');
    }
}
