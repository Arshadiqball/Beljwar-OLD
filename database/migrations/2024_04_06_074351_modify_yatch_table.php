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
        Schema::table('yatches', function (Blueprint $table) {


            // add location
            $table->string('location')->nullable();

            // add latitude
            $table->string('latitude')->nullable();

            // add longitude
            $table->string('longitude')->nullable();

            // add type
            $table->string('type')->nullable();

            // add document field
            $table->string('document')->nullable();

            // add captain name
            $table->string('captain_name')->nullable();

            // add captain dial code
            $table->string('captain_dial_code')->nullable();

            // add captain phone
            $table->string('captain_phone')->nullable();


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
