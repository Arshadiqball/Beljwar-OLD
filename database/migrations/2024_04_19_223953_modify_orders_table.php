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
        Schema::table('yacht_orders', function (Blueprint $table) {

            // chang ethe above to string
            $table->string('start_time', 50)->change();
            $table->string('end_time', 50)->change();

            // Add the vendor user id
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->foreign('vendor_id')->references('id')->on('users');

        });

        Schema::table('package_orders', function (Blueprint $table) {

            // chang ethe above to string
            $table->string('start_time', 50)->change();
            $table->string('end_time', 50)->change();

             // Add the vendor user id
             $table->unsignedBigInteger('vendor_id')->nullable();
             $table->foreign('vendor_id')->references('id')->on('users');

              // Add random order number
                $table->string('order_number', 15)->unique()->nullable();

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
