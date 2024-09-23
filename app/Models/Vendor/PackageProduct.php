<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class PackageProduct extends Model
{

    // No timestamps
    public $timestamps = false;


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Belongs package
    public function package()
    {
        return $this->belongsTo(VendorPackage::class);
    }

    // Has one product
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}
