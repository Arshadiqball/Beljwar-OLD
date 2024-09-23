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
        Schema::create('facility_facility_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_groups_model_id');
            $table->unsignedBigInteger('facility_item_id');
            $table->timestamps();

            // Define foreign key constraints
            $table->foreign('facility_groups_model_id')->references('id')->on('vendor_facility_groups')->onDelete('cascade');
            $table->foreign('facility_item_id')->references('id')->on('vendor_facility_items')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facility_facility_item');
    }
};
