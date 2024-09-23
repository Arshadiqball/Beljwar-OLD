<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\AddonCategories;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorAddon extends Model
{
    use SoftDeletes;

    protected $appends = ['image_url'];
    protected $fillable = ['name', 'extra_info', 'picture', 'price', 'category_ids'];

    public function categories($categories_ids)
    {
        // Coode the function to get categories AddonCategories by category ids
        return AddonCategories::whereIn('id', $categories_ids)->get();

    }
    public function category()
    {
        return explode(",",$this->category_ids);
        // Coode the function to get categories AddonCategories by category ids
        //return AddonCategories::whereIn('id', explode(",",$this->category_ids))->get();

    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    function getImageUrlAttribute()
    {
        return get_uploaded_image_url($this->image, 'addons');
    }
}
