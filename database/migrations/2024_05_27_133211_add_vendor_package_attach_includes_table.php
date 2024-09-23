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
        // Add relation table of facilities for the vendor yacht
        Schema::create('yacht_attach_facilities', function (Blueprint $table) {
            
            $table->id();
            $table->unsignedBigInteger('yacht_id');
            $table->unsignedBigInteger('facility_id');
            
            // add index
            $table->index(['yacht_id', 'facility_id']);

        });

        // remove the facilities from the yacht table
        Schema::table('yatches', function (Blueprint $table) {
            $table->dropColumn('facilities');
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
