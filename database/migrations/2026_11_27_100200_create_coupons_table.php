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
     * Live schema: myShop coupons table (migration 002 + migration 003
     * for per_user_limit_* + migration 005 for the extra CHECKs).
     * Amounts are in Toman (integer). Deliberately no
     * used_count <= usage_limit CHECK: an admin may lower the limit
     * below used_count (only a warning is shown, new uses are rejected
     * in code), so that rule is enforced in code, not in the database.
     */
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            // Signed BIGINT on purpose: the live schema defines coupons.id
            // as signed BIGINT (not UNSIGNED), and orders.coupon_id /
            // coupon_usages.coupon_id must match it exactly, or InnoDB
            // rejects the foreign key (errno 150).
            $table->bigInteger('id', true);
            $table->string('code', 32)->unique('uq_coupons_code');
            $table->enum('type', ['percent', 'fixed']);
            $table->integer('value');
            $table->integer('min_order_amount')->default(0)->comment('حداقل مبلغ سبد (تومان)؛ ۰ یعنی بدون حداقل');
            $table->integer('max_discount_amount')->nullable()->comment('سقف تخفیف (تومان) برای نوع درصدی؛ NULL یعنی بدون سقف');
            $table->integer('usage_limit')->nullable()->comment('NULL یعنی نامحدود');
            $table->integer('used_count')->default(0);
            $table->enum('per_user_limit_mode', ['none', 'once', 'limit'])->default('none')->comment('سقف مصرف به‌ازای هر کاربر: none=بدون سقف، once=یک‌بار، limit=N بار');
            $table->integer('per_user_limit_value')->nullable()->comment('تعداد مجاز مصرف به‌ازای هر کاربر وقتی mode=limit است');
            $table->dateTime('valid_from')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index('is_active', 'idx_coupons_active');
        });

        // Laravel has no native CHECK support, so constraints are added
        // as raw statements and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_value CHECK (value > 0)');
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_min_order CHECK (min_order_amount >= 0)');
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_max_discount CHECK (max_discount_amount IS NULL OR max_discount_amount > 0)');
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_used_count CHECK (used_count >= 0)');
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_active CHECK (is_active IN (0, 1))');
            DB::statement("ALTER TABLE coupons ADD CONSTRAINT chk_coupons_percent_value CHECK (type <> 'percent' OR value <= 100)");
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_valid_range CHECK (valid_from IS NULL OR valid_until IS NULL OR valid_from <= valid_until)');
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_usage_limit CHECK (usage_limit IS NULL OR usage_limit > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
