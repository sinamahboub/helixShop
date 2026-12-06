<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Live schema: myShop email_verification_tokens table (migration
     * 004). Only the sha256 hash of the token is stored; the raw token
     * only goes into the email. Tokens live 24 hours, are single-use
     * (used_at), and a fresh request revokes the user's previous
     * unused tokens.
     */
    public function up(): void
    {
        Schema::create('email_verification_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('email', 190);
            $table->char('token_hash', 64)->unique('uq_email_verification_token_hash');
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['user_id', 'created_at'], 'idx_email_verification_user');
            $table->index('expires_at', 'idx_email_verification_cleanup');
            $table->foreign('user_id', 'fk_email_verification_user')
                ->references('id')->on('users')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_verification_tokens');
    }
};
