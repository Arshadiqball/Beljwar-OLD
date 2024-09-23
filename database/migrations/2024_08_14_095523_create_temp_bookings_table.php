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
        Schema::create('temp_bookings', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->string("booking_type")->default("package");
            $table->string("booking_id");
            $table->integer("yatch_id");
            $table->integer("package_id")->default(0);
            $table->date("booking_date");
            $table->time("slot_from");
            $table->time("slot_to");
            $table->integer("no_of_adults")->default(0);
            $table->integer("no_of_children")->default(0);
            $table->text("special_requests")->nullable();
            $table->integer("payment_mode")->default(0);
            $table->double("sub_total")->default(0);
            $table->double("tax")->default(0);
            $table->double("tax_percentage")->default(0);
            $table->double("grand_total")->default(0);
            $table->double("add_on_total")->default(0);
            $table->double("extra_product_prices")->default(0);
            $table->double("coupon_discount")->default(0);
            $table->integer("need_update_on_email_whatsap")->default(1);
            $table->integer("created_by")->default(0);
            $table->integer("created_for")->default(1)->comments("1-myself,2 for others");
            $table->string("profile_title")->nullable();
            $table->string("first_name")->nullable();
            $table->string("last_name")->nullable();
            $table->string("email")->nullable();
            $table->string("dial_code")->nullable();
            $table->string("phone_number")->nullable();
            $table->integer("offer_id")->default(0);
            $table->double("discount")->default(0);
            $table->string("profile_title")->change();
            $table->integer("booking_status")->default(0);
            $table->integer("is_manual")->default(0);
            $table->integer("provider_user_id")->default(0);
            $table->integer("payment_type")->default(0);
            $table->integer("coupon_id")->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temp_bookings');
    }
};
