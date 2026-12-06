<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Live schema: myShop users table (schema_v2.sql + migration 004
     * for email_verified_at). There is no remember_token column here:
     * remember tokens live in the separate remember_tokens table.
     * password_reset_tokens and sessions are intentionally not created:
     * they are not part of the live simple_shop schema.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 190)->unique('uq_users_email');
            $table->string('password');
            $table->enum('role', ['customer', 'admin'])->default('customer');
            $table->string('mobile', 20)->nullable();
            $table->dateTime('email_verified_at')->nullable()->comment('زمان تایید ایمیل؛ NULL یعنی هنوز تایید نشده');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
