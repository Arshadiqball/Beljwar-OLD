<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('yatch_rates', function (Blueprint $table) {
            // Change mon_s, mon_e columns to time columns
            $table->string('mon_s')->nullable()->change();
            $table->string('mon_e')->nullable()->change();

            // Change aft_s, aft_e columns to time columns
            $table->string('aft_s')->nullable()->change();
            $table->string('aft_e')->nullable()->change();

            // Change eve_s, eve_e columns to time columns
            $table->string('eve_s')->nullable()->change();
            $table->string('eve_e')->nullable()->change();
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
