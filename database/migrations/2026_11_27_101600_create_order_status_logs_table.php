<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Live schema: myShop order_status_logs table (migration 001 +
     * migration 003 for admin_user_id). admin_user_id is the admin who
     * made the change; NULL means a system or user change.
     */
    public function up(): void
    {
        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('note')->nullable();
            $table->enum('actor_type', ['system', 'admin', 'user'])->default('system');
            $table->unsignedBigInteger('admin_user_id')->nullable()->comment('ادمین انجام‌دهنده تغییر وضعیت؛ NULL یعنی سیستم/کاربر');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['order_id', 'created_at'], 'idx_order_status_logs_order_created');
            $table->index('admin_user_id', 'idx_order_status_logs_admin');
            $table->foreign('order_id', 'fk_order_status_logs_order')
                ->references('id')->on('orders')
                ->cascadeOnDelete();
            $table->foreign('admin_user_id', 'fk_order_status_logs_admin')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
    }
};
