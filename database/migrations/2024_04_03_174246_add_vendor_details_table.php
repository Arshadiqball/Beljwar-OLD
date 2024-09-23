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
        //
        Schema::create('vendor_user_details', function (Blueprint $table) {
            
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50)->nullable();
            $table->string('logo')->nullable();
            $table->string('trade_license')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->integer('lattitude')->nullable();
            $table->integer('longitude')->nullable();
            $table->string('location_name')->nullable();
            $table->enum('account_type', ['individual', 'company'])->default('company');
            $table->string('company_name')->nullable();
            $table->string('family_name')->nullable();
            $table->string('nationality')->nullable();
            $table->unsignedBigInteger('hear_about_us_id')->nullable();
            $table->foreign('hear_about_us_id')->references('id')->on('hear_about_us')->onDelete('cascade');
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->integer('is_represent')->default(0);
            $table->string('rep_name')->nullable();
            $table->string('rep_email')->nullable();
            $table->string('rep_dial_code')->nullable();
            $table->string('rep_phone')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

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
