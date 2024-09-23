<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategoryTexts extends Model
{
    use HasFactory;

    public function category(){
        return $this->hasOne('App\Models\Vendor\ProductCategory','id','category_id')->withDefault(['id'=>'','name'=>'','image','remarks_title']);
    }
}
