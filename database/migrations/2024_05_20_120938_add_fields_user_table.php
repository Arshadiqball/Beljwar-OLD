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
    
        Schema::table('users', function (Blueprint $table) {
            $table->string('device_type')->nullable();
            $table->string('fcm_token')->nullable();
            $table->string('device_cart_id')->nullable();
            $table->string('password_reset_code')->nullable();
        });


        // add index for the new fields
        Schema::table('users', function (Blueprint $table) {
            $table->index('password_reset_code');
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
