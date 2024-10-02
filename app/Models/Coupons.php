<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupons extends Model
{
    use HasFactory;

    // Add the fillable fields
    protected $fillable = [
        'coupon_title',
        'coupon_code',
        'coupon_description',
        'coupon_start_date',
        'coupon_end_date',
        'amount_type',
        'coupon_amount',
        'minimum_amount',
        'coupon_minimum_spend',
        'coupon_maximum_spend',
        'usage_per_coupon',
        'usage_per_user',
        'provider_id',
        'coupon_status',
        'applied_to',
    ];
}
