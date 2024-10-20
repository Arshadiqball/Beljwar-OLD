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
            $table->double("new_grand_total")->default(0);
            $table->double("reschedule_refund_amount")->default(0);
            $table->integer("is_rescheduled")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            //
            $table->dropColumn("new_grand_total");
            $table->dropColumn("is_rescheduled");
            $table->dropColumn("reschedule_refund_amount");
        });
    }
};
