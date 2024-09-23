<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add relation table of categories for the vendor packages
        Schema::create('vendor_package_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_package_id');
            $table->foreign('vendor_package_id')->references('id')->on('vendor_packages')->onDelete('cascade');
            $table->unsignedBigInteger('category_id');
            $table->foreign('category_id')->references('id')->on('category')->onDelete('cascade');
            
            // add index
            $table->index(['vendor_package_id', 'category_id']);

        });

        // Add relation table of facilities for the vendor packages
        Schema::create('vendor_package_facilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_package_id');
            $table->foreign('vendor_package_id')->references('id')->on('vendor_packages')->onDelete('cascade');
            $table->unsignedBigInteger('facility_id');
            $table->foreign('facility_id')->references('id')->on('facilities')->onDelete('cascade');
            
            // add index
            $table->index(['vendor_package_id', 'facility_id']);

        });

        // Add relation table of addons for the vendor packages
        Schema::create('vendor_package_addons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_package_id');
            $table->foreign('vendor_package_id')->references('id')->on('vendor_packages')->onDelete('cascade');
            $table->unsignedBigInteger('addon_id');
            $table->foreign('addon_id')->references('id')->on('vendor_addons')->onDelete('cascade');
            
            // add index
            $table->index(['vendor_package_id', 'addon_id']);

        });


        // remove categories, facilities and addons from the vendor packages
        Schema::table('vendor_packages', function (Blueprint $table) {
            $table->dropColumn('facilities');
            $table->dropColumn('categories');
            $table->dropColumn('addons');
        });

        
       
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
