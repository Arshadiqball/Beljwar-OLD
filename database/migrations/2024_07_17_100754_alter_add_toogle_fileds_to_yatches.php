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
            //
            $table->integer("is_today_overrided")->default(0);
            $table->integer("is_special_day_overrided")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('yatches', function (Blueprint $table) {
            //
            $table->dropColumn("is_today_overrided");
            $table->dropColumn("is_special_day_overrided");
        });
    }
};
