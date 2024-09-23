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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string("coupon_title")->nullable();
            $table->string("coupon_code")->nullable();
            $table->text("coupon_description")->nullable();
            $table->date("coupon_start_date")->nullable();
            $table->date("coupon_end_date")->nullable();
            $table->integer("amount_type")->default(0);
            $table->double("coupon_amount")->default(0);
            $table->double("minimum_amount")->default(0);
            $table->double("coupon_minimum_spend")->default(0);
            $table->double("coupon_maximum_spend")->default(0);
            $table->integer("usage_per_coupon")->nullable();
            $table->integer("usage_per_user")->nullable();
            $table->integer("provider_id")->default(0);
            $table->integer("coupon_status")->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
