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
        Schema::create('vendor_package_includes', function (Blueprint $table) {

            $table->id();
            $table->string("name",1500);
            $table->tinyInteger("active")->default(1);
           
            // reference to the vendor user
            $table->unsignedBigInteger('vendor_user_id');
            $table->foreign('vendor_user_id')->references('id')->on('users')->onDelete('cascade');

            $table->timestamps();
            $table->softDeletes();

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
