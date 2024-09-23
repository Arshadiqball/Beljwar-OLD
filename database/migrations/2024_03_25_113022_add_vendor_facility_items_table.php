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
        Schema::create('vendor_facility_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('extra_info')->nullable();
            $table->unsignedBigInteger('facility_group_id');
            $table->foreign('facility_group_id')->references('id')->on('vendor_facility_groups')->onDelete('cascade');
            $table->string('icon')->nullable();
            $table->timestamps();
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
