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
        Schema::create('yatch_rates', function (Blueprint $table) {

            $table->id();
            $table->unsignedBigInteger('yatch_id');
            $table->foreign('yatch_id')->references('id')->on('yatches')->onDelete('cascade');

            // type string field, [t_day, s_day, n_day, ovr_sd_nd, ovr_nd]: s_day: Special day, n_day: Normal day, ovr_sd_nd: Override special day and normal day, ovr_nd: Override normal day
            $table->string('type')->nullable();

            // The day value ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] for for normal day, if the type is s_day
            // $table->string('day', 3)->nullable();

            // The date value for if the type is s_day or t_day
            $table->date('date')->nullable();

            // Morning columns
            $table->tinyInteger('mon_s')->nullable();
            $table->tinyInteger('mon_e')->nullable();
            $table->decimal('mon_r', 10, 2)->nullable();
            
            // Afternoon columns
            $table->tinyInteger('aft_s')->nullable();
            $table->tinyInteger('aft_e')->nullable();
            $table->decimal('aft_r', 10, 2)->nullable();

            // Evening columns
            $table->tinyInteger('eve_s')->nullable();
            $table->tinyInteger('eve_e')->nullable();
            $table->decimal('eve_r', 10, 2)->nullable();

            // Data value 0/1 for the type [ovr_sd_nd, ovr_nd]
             // The day value ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] for for normal day, if the type is s_day
            $table->string("data")->nullable(0);
            

            $table->timestamps();

            // Create index for the yatch_id, type, data and date columns
            $table->index(['yatch_id', 'type', 'data', 'date']);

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
