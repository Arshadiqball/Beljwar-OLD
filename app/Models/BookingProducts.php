<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingProducts extends Model
{
    use HasFactory;
    public function product()
    {
        return $this->hasOne('App\Models\Vendor\Product','id','product_id');
    }
}
