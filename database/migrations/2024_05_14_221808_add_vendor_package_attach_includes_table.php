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
        Schema::create('vendor_package_attach_include', function (Blueprint $table) {
            
            $table->id();
            $table->unsignedBigInteger('vendor_package_id');
            $table->foreign('vendor_package_id')->references('id')->on('vendor_packages')->onDelete('cascade');
            $table->unsignedBigInteger('include_id');
            $table->foreign('include_id')->references('id')->on('vendor_package_includes')->onDelete('cascade');
            
            // add index
            $table->index(['vendor_package_id', 'include_id']);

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
