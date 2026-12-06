<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Live schema: myShop enrollments table (migration 001 + migration
     * 003 for the (user_id, product_id, status) unique key + migration
     * 004 for download_count). A re-purchase creates a fresh active
     * row while the revoked/expired one keeps its reason.
     * download_count counts successful downloads over the whole access
     * lifetime (limit 5, enforced in code).
     */
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id')->nullable();
            $table->enum('status', ['active', 'expired', 'revoked'])->default('active');
            $table->dateTime('granted_at')->useCurrent();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->string('revoked_reason', 255)->nullable();
            $table->integer('download_count')->default(0)->comment('تعداد دانلودهای موفق در کل عمر دسترسی؛ سقف ۵');

            $table->unique(['user_id', 'product_id', 'status'], 'uq_enrollments_user_product_status');
            $table->index(['user_id', 'status'], 'idx_enrollments_user_status');
            $table->index(['product_id', 'status'], 'idx_enrollments_product_status');
            $table->foreign('user_id', 'fk_enrollments_user')
                ->references('id')->on('users')
                ->cascadeOnDelete();
            $table->foreign('product_id', 'fk_enrollments_product')
                ->references('id')->on('products')
                ->restrictOnDelete();
            $table->foreign('order_id', 'fk_enrollments_order')
                ->references('id')->on('orders')
                ->restrictOnDelete();
            $table->foreign('order_item_id', 'fk_enrollments_order_item')
                ->references('id')->on('order_items')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
