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

        Schema::table('vendor_user_details', function (Blueprint $table) {

            $table->string('lattitude')->nullable()->change();
            $table->string('longitude')->nullable()->change();

        });


        Schema::table('customer_user_details', function (Blueprint $table) {

            $table->string('lattitude')->nullable()->change();
            $table->string('longitude')->nullable()->change();

        });


        Schema::table('vendor_packages', function (Blueprint $table) {

            $table->string('lattitude')->nullable();
            $table->string('longitude')->nullable();

        });


        Schema::table('yacht_orders', function (Blueprint $table) {

            $table->string('lattitude')->nullable()->change();
            $table->string('longitude')->nullable()->change();

        });



        Schema::table('package_orders', function (Blueprint $table) {

            $table->string('location')->nullable();
            $table->string('lattitude')->nullable();
            $table->string('longitude')->nullable();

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
