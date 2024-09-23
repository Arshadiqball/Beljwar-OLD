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
     
        Schema::create('yacht_offers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('yacht_id');
            $table->foreign('yacht_id')->references('id')->on('yatches')->onDelete('cascade');

            $table->string('name');
            $table->string('description');
            $table->decimal('price', 10, 2);
            $table->decimal('offer_price', 10, 2);
            $table->string('image');
            $table->tinyInteger('status')->default(1);

            $table->timestamps();

            // Use soft delete
            $table->softDeletes();

            // add index
            $table->index('price');
            $table->index('offer_price');
            $table->index('yacht_id');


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
