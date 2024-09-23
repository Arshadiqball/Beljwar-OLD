<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingAddons extends Model
{
    use HasFactory;
    public function addon_product()
    {
        return $this->hasOne('App\Models\Vendor\VendorAddon','id','addon_id');
    }
}
