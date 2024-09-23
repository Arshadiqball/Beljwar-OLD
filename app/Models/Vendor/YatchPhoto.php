<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;

class YatchPhoto extends Model
{

    // append filename_url
    protected $appends = ['filename_url'];

    protected $fillable = ['filename'];

    protected $hidden = ['created_at', 'updated_at'];

    public function yatch()
    {
        return $this->belongsTo(Yatch::class);
    }


    public function getFilenameUrlAttribute()
    {
        return get_uploaded_image_url( $this->filename, 'yatch');
    }

}
