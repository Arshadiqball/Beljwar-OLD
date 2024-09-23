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

        // PackageOrder
        Schema::create('package_orders', function (Blueprint $table) {
            $table->id();

            // add foreign packacge_id
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            // Add foreign package id
            $table->unsignedBigInteger('package_id');
            $table->foreign('package_id')->references('id')->on('vendor_packages')->onDelete('cascade');

            $table->date('date')->nullable();
            $table->time('start_time', 50)->nullable();
            $table->time('end_time', 50)->nullable();

            // number of guests_adults
            $table->integer('guests_adults')->default(0);
            // number of guests_children
            $table->integer('guests_children')->default(0);

            // booking_for
            $table->enum('booking_for', ['myself', 'other'])->default("myself");

            // Add gender title enum
            $table->enum('cstmr_title', ['mr', 'mrs', 'miss', 'ms'])->default("mr");

            // Add first_name field
            $table->string('cstmr_first_name', 50)->nullable();
            // add last_name field
            $table->string('cstmr_last_name', 50)->nullable();
            // add email field
            $table->string('cstmr_email', 50)->nullable();
            // add dial_code field
            $table->string('cstmr_dial_code', 50)->nullable();
            // add phone field
            $table->string('cstmr_phone', 50)->nullable();

            // send_as_gift
            $table->integer('send_as_gift')->default(0);

            // order total
            $table->decimal('total', 10, 2);
            // tax
            $table->decimal('tax', 10, 2);
            // discount
            $table->decimal('discount', 10, 2);

            // payment method
            $table->string('payment_method', 50)->default('manual');

            // payment id
            $table->string('payment_id', 50)->nullable();

            // order status
            $table->string('status', 50)->default('pending');

            // Add timestamps
            $table->timestamps();

            // Add indexes for efficient search
            $table->index('user_id');


            // ------- Fields added on later migration files -------

            // $table->decimal('hours', 2)->nullable();
            // $table->decimal('hourly_rate', 2)->nullable();

            // -------------------------------------------------------


        });

        // PackageOrderProds
        Schema::create('package_ord_prods', function (Blueprint $table) {
            $table->id();

            // add foreign order_id
            $table->unsignedBigInteger('order_id');
            $table->foreign('order_id')->references('id')->on('package_orders')->onDelete('cascade');

            // add product foreign id
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');

            // Add remarks field
            $table->string('remarks', 1500)->nullable();

            // price field
            $table->decimal('price', 10, 2);
            // quantity field
            $table->integer('qty')->default(1);
            // add discount field
            $table->decimal('discount', 10, 2);

            // Add indexes for efficient search
            $table->index('order_id');
        });


        // PackageOrderAddons
        Schema::create('package_ord_addons', function (Blueprint $table) {
            $table->id();

            // add foreign order_id
            $table->unsignedBigInteger('order_id');
            $table->foreign('order_id')->references('id')->on('package_orders')->onDelete('cascade');

            // add product foreign id
            $table->unsignedBigInteger('addon_id');
            $table->foreign('addon_id')->references('id')->on('vendor_addons')->onDelete('cascade');

            // Add remarks field
            $table->string('remarks', 1500)->nullable();

            // price field
            $table->decimal('price', 10, 2);
            // quantity field
            $table->integer('qty')->default(1);
            // add discount field
            $table->decimal('discount', 10, 2);

            // Add indexes for efficient search
            $table->index('order_id');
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
