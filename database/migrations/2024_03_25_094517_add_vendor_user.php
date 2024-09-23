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
        \DB::table('users')->insert([
            'name' => 'Vendor B',
            'email' => 'vendor2@vendor.com',
            'dial_code' => '971',
            'phone' => '1146563345345',
            'role' => '2',
            'user_type_id' => 3,
            'verified' => 1,
            'password' => '$2y$10$4CKClSnfh0w959jNrsJyl.8/oowWbizHIg4FrOlXxfgtYYBU6Y6jK', // Password: Hello@1985
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
