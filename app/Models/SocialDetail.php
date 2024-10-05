<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialDetail extends Model
{
    protected $table = 'socialdetails';

    protected $fillable = [
        'title_en',
        'title_ar',
        'email',
        'mobile',
        'desc_en',
        'desc_ar',
        'location',
        'latitude',
        'longitude',
        'twitter',
        'instagram',
        'facebook',
        'youtube',
        'linkedin',
        'website_url',
        'snap_chat',
        'tiktok',
        'cancellation_hours',
    ];

    // Additional model methods, relationships, and accessors/mutators can be added here
}
