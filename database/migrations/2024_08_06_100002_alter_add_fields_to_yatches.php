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
            $table->integer("is_sunday_available")->default(0);
            $table->integer("is_monday_available")->default(0);
            $table->integer("is_tuesday_available")->default(0);
            $table->integer("is_wednesday_available")->default(0);
            $table->integer("is_thursday_available")->default(0);
            $table->integer("is_friday_available")->default(0);
            $table->integer("is_saturday_available")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('yatches', function (Blueprint $table) {
            //
            $table->dropColumn("is_sunday_available");
            $table->dropColumn("is_monday_available");
            $table->dropColumn("is_tuesday_available");
            $table->dropColumn("is_wednesday_available");
            $table->dropColumn("is_thursday_available");
            $table->dropColumn("is_friday_available");
            $table->dropColumn("is_saturday_available");
        });
    }
};
