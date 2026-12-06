<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Live schema: myShop admin_audit_logs table (migration 005).
     * Currently only user role changes are logged here. details holds
     * at most 500 characters. Rows are never deleted with their admin:
     * the foreign key is RESTRICT so the audit trail survives.
     */
    public function up(): void
    {
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_user_id');
            $table->string('action', 64);
            $table->unsignedBigInteger('target_user_id')->nullable();
            $table->string('details', 500)->nullable();
            // Explicitly NOT NULL in the live schema (migration 005):
            // created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP.
            $table->timestamp('created_at')->useCurrent();

            $table->index(['admin_user_id', 'created_at'], 'idx_admin_audit_logs_admin_created');
            $table->index(['action', 'created_at'], 'idx_admin_audit_logs_action_created');
            $table->foreign('admin_user_id', 'fk_admin_audit_logs_admin')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
    }
};
