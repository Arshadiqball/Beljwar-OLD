<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use \Illuminate\Database\Eloquent\SoftDeletes;

class ProductCategory extends Model
{

    // Soft delete
    use SoftDeletes;
    

    protected $guarded = [];
    //public $appends = ['product_count'];

    // public function getProductCountAttribute(){
    //     return "0";
    // }
    
    public function getImageAttribute($image){

        return get_uploaded_image_url( $image, 'product_category', 'placeholder.png' );
    } 


    public function user()
    {
        return $this->belongsTo(User::class);
    }


    // Has many products
    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }


    // public function getBannerImageAttribute($value){
    //     if($value){
    //         return $this->path.$value;
    //     }else{
    //         return $this->path.'placeholder.png';
    //     }

    // }


}
