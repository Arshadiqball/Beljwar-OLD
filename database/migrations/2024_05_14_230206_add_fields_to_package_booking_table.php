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
       // PackageOrder
       Schema::table('package_orders', function (Blueprint $table) {
       
        $table->decimal('hours', 10, 2)->nullable();
        $table->decimal('hourly_rate', 10, 2)->nullable();

       });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('package_booking', function (Blueprint $table) {
            //
        });
    }
};
