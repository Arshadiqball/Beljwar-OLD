<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;

class PackageMedia extends Model
{

    protected $appends = ['filename_url'];

    protected $fillable = ['filename','file_type'];

    public function package()
    {
        return $this->belongsTo(VendorPackage::class);
    }

    public function getFilenameUrlAttribute()
    {
        return get_uploaded_image_url( $this->filename, 'packages');
    }

}
