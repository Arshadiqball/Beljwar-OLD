<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class PackageOrdAddon extends Model
{

    // Fillable
    protected $fillable = [
        'order_id',
        'addon_id',
        'remarks',
        'price',
        'qty',
        'discount'
        // Add more columns here
    ];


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

    // Has one addon
    public function addon()
    {
        return $this->belongsTo(VendorAddon::class, 'addon_id');
    }
}
