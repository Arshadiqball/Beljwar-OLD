<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorPackageFacilities extends Model
{
    use HasFactory;
    protected $table='vendor_package_facilities';
    public $timestamps = false;
}
