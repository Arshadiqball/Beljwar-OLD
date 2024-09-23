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
        Schema::create('yatch_normal_rates', function (Blueprint $table) {
            $table->id();
            $table->integer("yatch_id");
            $table->string("day");
            $table->time("morning_from")->nullable();
            $table->time("morning_to")->nullable();
            $table->double("morning_rate")->default(0);

            $table->time("afternoon_from")->nullable();
            $table->time("afternoon_to")->nullable();
            $table->double("afternoon_rate")->default(0);

            $table->time("evening_from")->nullable();
            $table->time("evening_to")->nullable();
            $table->double("evening_rate")->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('yatch_normal_rates');
    }
};
