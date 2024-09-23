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
        // YachtOrder
        Schema::create('yacht_orders', function (Blueprint $table) {
            $table->id();

            // Add random order number
            $table->string('order_number', 15)->unique();

            // add foreign user id
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            // Add foreign package id
            $table->unsignedBigInteger('yatch_id');
            $table->foreign('yatch_id')->references('id')->on('yatches')->onDelete('set null');


            $table->string('location_name');
            $table->integer('lattitude');
            $table->integer('longitude');
            

            $table->date('date');
            $table->time('start_time', 50);
            $table->time('end_time', 50);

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

            // rates type string i.e special, normal, etc
            $table->string('rates_type', 50);
            $table->decimal('rate', 10, 2);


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
