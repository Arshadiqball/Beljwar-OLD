<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSocialDetailsTable extends Migration
{
    public function up()
    {
        Schema::create('socialdetails', function (Blueprint $table) {
            $table->id();
            $table->string('title_en');
            $table->string('title_ar');
            $table->string('email')->unique();
            $table->string('mobile');
            $table->text('desc_en');
            $table->text('desc_ar');
            $table->string('location');
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('twitter')->nullable();
            $table->string('instagram')->nullable();
            $table->string('facebook')->nullable();
            $table->string('youtube')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('website_url')->nullable();
            $table->string('snap_chat')->nullable();
            $table->string('tiktok')->nullable();
            $table->integer('cancellation_hours')->default(1);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('socialdetails');
    }
}
