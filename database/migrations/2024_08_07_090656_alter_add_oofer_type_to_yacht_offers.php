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
        Schema::table('yacht_offers', function (Blueprint $table) {
            //
            $table->string("offer_type")->default('percentage');
            $table->integer("package_id")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('yacht_offers', function (Blueprint $table) {
            //
            $table->dropColumn("offer_type");
            $table->dropColumn("package_id");
        });
    }
};
