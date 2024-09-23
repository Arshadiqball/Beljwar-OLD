<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class YachtOrder extends Model
{


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Belongs yacht
    public function yacht()
    {
        return $this->belongsTo(Yatch::class, 'yatch_id');
    }




    public static function GrandTotalAmount($yachtOrder) {

        $total = $yachtOrder->total - $yachtOrder->discount + $yachtOrder->tax;
        

        return $total;
        
    }


}
