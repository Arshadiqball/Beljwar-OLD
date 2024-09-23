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
        Schema::create('yacht_rates_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('yatch_id');
            $table->foreign('yatch_id')->references('id')->on('yatches')->onDelete('cascade');

         
            // Generate columns for each day and each time slot
            $days = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

            foreach ($days as $day) {

                // Add the status column for the day
                $table->boolean($day)->default(0);

                // Add the column for each hour of the day
                for ($hour = 1; $hour <= 24; $hour++) {
                    $column = "{$day}_{$hour}";
                    $table->boolean($column)->default(0);
                }
            }

            $table->timestamps();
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
