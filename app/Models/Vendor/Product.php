<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\AddonCategories;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{

    protected $appends = ['image_url'];

    use SoftDeletes;

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    function getImageUrlAttribute()
    {
        return get_uploaded_image_url($this->image, 'products');
    }
}
