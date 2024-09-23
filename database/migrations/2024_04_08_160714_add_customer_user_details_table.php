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
        Schema::create('customer_user_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->date('date_of_birth')->nullable();
            $table->integer('lattitude')->nullable();
            $table->integer('longitude')->nullable();
            $table->string('location_name')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->integer(('is_social'))->default(0); // If the user is registered via social media

            // Add the wallet balance column
            $table->decimal('wallet_balance', 10, 2)->default(0.00);
            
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
