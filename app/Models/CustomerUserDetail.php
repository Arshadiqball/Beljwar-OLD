<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\HearAboutUs;
use Illuminate\Database\Eloquent\Casts\Attribute;

class CustomerUserDetail extends Model
{

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user's profile picture.
     */
    protected function profilePicture(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? get_uploaded_image_url($value, 'customer_user') : '',
        );
    }

}
