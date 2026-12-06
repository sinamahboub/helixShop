<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Live schema: myShop coupon_usages table (migration 002 + migration
     * 003 for the status column). At most one coupon per order.
     * Rows are never physically deleted; status moves reserved ->
     * consumed or released instead.
     */
    public function up(): void
    {
        Schema::create('coupon_usages', function (Blueprint $table) {
            // Signed BIGINT on purpose: the live schema defines
            // coupon_usages.id as signed BIGINT (not UNSIGNED).
            $table->bigInteger('id', true);
            $table->bigInteger('coupon_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id');
            $table->integer('discount_amount')->comment('مبلغ تخفیف (تومان)');
            $table->enum('status', ['reserved', 'consumed', 'released'])->default('reserved')->comment('وضعیت مصرف کوپن؛ به‌جای حذف فیزیکی ردیف');
            $table->dateTime('counted_at')->nullable()->comment('زمان شمرده‌شدن مصرف بعد از پرداخت موفق؛ NULL یعنی هنوز شمرده نشده');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique('order_id', 'uq_coupon_usages_order');
            $table->index('coupon_id', 'idx_coupon_usages_coupon');
            $table->index('user_id', 'idx_coupon_usages_user');
            $table->foreign('coupon_id', 'fk_coupon_usages_coupon')
                ->references('id')->on('coupons')
                ->restrictOnDelete();
            $table->foreign('order_id', 'fk_coupon_usages_order')
                ->references('id')->on('orders')
                ->cascadeOnDelete();
            $table->foreign('user_id', 'fk_coupon_usages_user')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });

        // Laravel has no native CHECK support, so the constraint is
        // added as a raw statement and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE coupon_usages ADD CONSTRAINT chk_coupon_usages_discount CHECK (discount_amount > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
    }
};
