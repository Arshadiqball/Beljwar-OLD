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
        Schema::table('bookings', function (Blueprint $table) {
            //
            $table->integer("booking_status")->default(0);
            $table->integer("is_manual")->default(0);
            $table->integer("provider_user_id")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            //
            $table->dropColumn("booking_status");
            $table->dropColumn("is_manual");
            $table->dropColumn("provider_user_id");
        });
    }
};
