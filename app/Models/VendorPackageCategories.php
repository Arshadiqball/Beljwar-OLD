<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorPackageCategories extends Model
{
    use HasFactory;
    protected $table='vendor_package_categories';
    public $timestamps = false;
}
