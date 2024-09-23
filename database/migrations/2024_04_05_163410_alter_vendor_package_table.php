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
        Schema::table('vendor_packages', function (Blueprint $table) {
           
            // facilities ids separated by comma
            $table->string('facilities', 400)->nullable();

            // remove the column category
            $table->dropColumn('category');

            // remove the start_time column
            $table->dropColumn('start_time');

            // remove the end_time column
            $table->dropColumn('end_time');

            // add the categories separated by comma
            $table->string('categories', 400)->nullable();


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
