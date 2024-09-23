<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Vendor\Yatch;

class YachtRatesSchedule extends Model
{

    public function yatch()
    {
        return $this->belongsTo(Yatch::class);
    }

}
