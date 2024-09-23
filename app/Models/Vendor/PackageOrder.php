<?php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class PackageOrder extends Model
{

    // Add the custom columns to the model
    protected $appends = ['grand_total_n_tax', 'grand_total_w_tax'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Belongs package
    public function package()
    {
        return $this->belongsTo(VendorPackage::class, 'package_id');
    }

    public function products()
    {
        return $this->hasMany(PackageOrdProd::class, 'order_id');
    }

    public function addons()
    {
        return $this->hasMany(PackageOrdAddon::class, 'order_id');
    }


    public static function CalculatePrices($packageOrder) {

        $prices = [
            'package_price' => 0,
            'product_price' => 0,
            'addon_price' => 0,
            'grand_total' => 0,
            'grand_total_n_tax' => 0,
            'grand_total_w_tax' => 0
        ];


        foreach ($packageOrder->products as $product) {
            $prices["product_price"] += $product->price * $product->qty;
        }

        foreach ($packageOrder->addons as $addon) {
            $prices["addon_price"] += $addon->price * $addon->qty;
        }


        $prices["package_price"] =  $packageOrder->total;
        $prices["grand_total"] = $prices["package_price"] + $prices["product_price"] + $prices["addon_price"] + $packageOrder->tax;
        $prices["grand_total_n_tax"] = $prices["package_price"] + $prices["product_price"] + $prices["addon_price"];
        $prices["grand_total_w_tax"] = $prices["grand_total"];

        return $prices;
    }

    public static function GrandTotalAmount($packageOrder) {

        $total = $packageOrder->total;
        foreach ($packageOrder->products as $product) {
            $total += $product->price * $product->qty;
        }

        foreach ($packageOrder->addons as $addon) {
            $total += $addon->price * $addon->qty;
        }

        return $total;
        
    }


    public function getGrandTotalNTaxAttribute()
    {

        $amountsCalc = self::CalculatePrices($this);

        return $amountsCalc['grand_total_n_tax'];
    }


    public function getGrandTotalWTaxAttribute()
    {

        $amountsCalc = self::CalculatePrices($this);

        return $amountsCalc['grand_total_w_tax'];
    }


    /** 
     * Calculate the package price the package + products price
     */
    public static function PackagePrice($packageOrder) {

        // Calculate the package price the package + products price
        $total = $packageOrder->total;
        foreach ($packageOrder->products as $product) {
            $total += $product->price * $product->qty;
        }
        return $total;
       
    }
}
