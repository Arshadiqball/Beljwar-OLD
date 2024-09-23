<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\AddonCategories;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorPackageInclude extends Model
{
    use SoftDeletes;

    public $fillable = [
        'name',
        'active',
        'vendor_user_id',
        'created_at',
        'updated_at',
    ];


   
}
