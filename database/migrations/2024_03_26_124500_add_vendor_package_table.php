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
        Schema::create('vendor_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            // add title field limit to 200 characters
            $table->string('name', 200);
            $table->string('sub_title', 800);
            $table->string('category', 50)->nullable();
            $table->decimal('price', 10, 2);
            $table->string('addons', 400)->nullable();
            $table->text('what_includes', 5000)->nullable();
            $table->text('package_details', 5000)->nullable();
            $table->text('departure_info', 5000)->nullable();
            $table->text('return_info', 5000)->nullable();
            $table->text('additional_info', 5000)->nullable();
            $table->text('cancellation_policy', 5000)->nullable();
            $table->text('faq_info', 5000)->nullable();
            $table->text('help_info', 5000)->nullable();
            $table->string('location', 400)->nullable();
            $table->string('starting_point', 50)->nullable();
            $table->string('duration', 50)->nullable();
            $table->dateTime('start_date', 50)->nullable();
            $table->dateTime('end_date', 50)->nullable();
            $table->time('start_time', 50)->nullable();
            $table->time('end_time', 50)->nullable();
            $table->unsignedBigInteger('yatch_id')->nullable();
            $table->foreign('yatch_id')->references('id')->on('yatches')->onDelete('set null');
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
