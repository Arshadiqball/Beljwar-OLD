<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Vendor\Product;
use App\Models\Vendor\ProductCategory;
use App\Models\Vendor\VendorAddon;
use App\Models\Vendor\VendorPackage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use App\Models\Vendor\VendorUserDetail;
use App\Models\Vendor\Yatch;
use Laravel\Sanctum\HasApiTokens;

class TempUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

}
