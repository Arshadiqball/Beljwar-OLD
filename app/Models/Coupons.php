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
        'yatch_id'
    ];

    public function providers()
    {
        return $this->belongsToMany(User::class, 'coupon_providers', 'coupon_id', 'user_id')
            ->withPivot('type')
            ->withTimestamps();
    }

    public function categories()
    {
        return $this->belongsToMany(
            Categories::class, // Related model
            'coupon_categories',         // The pivot table name
            'coupon_id',                 // Foreign key on the pivot table for the Coupons model
            'category_id'                // Foreign key on the pivot table for the Category model
        );
    }

}
