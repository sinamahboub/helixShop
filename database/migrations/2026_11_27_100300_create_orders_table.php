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
     * Live schema: myShop orders table (schema_v2.sql + migration 002
     * for discount_amount/coupon_id). Amounts are in Toman (integer).
     * The two reconciliation triggers enforce the admin-only rule for
     * resolved reconciliations at the database level.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 64)->unique('uq_orders_number');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name', 255);
            $table->string('user_email', 190)->nullable();
            $table->string('user_mobile', 20);
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('payable_amount');
            $table->integer('discount_amount')->default(0)->comment('مبلغ تخفیف کوپن (تومان)');
            $table->bigInteger('coupon_id')->nullable();
            $table->enum('order_status', ['pending', 'processing', 'completed', 'cancelled'])->default('pending');
            $table->enum('payment_status', ['unpaid', 'pending', 'successful', 'failed', 'cancelled', 'refunded'])->default('unpaid');
            $table->enum('inventory_status', ['reserved', 'committed', 'released'])->default('reserved');
            $table->dateTime('inventory_reserved_until')->nullable();
            $table->dateTime('inventory_released_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->enum('reconciliation_status', ['none', 'required', 'resolved'])->default('none');
            $table->text('reconciliation_note')->nullable();
            $table->dateTime('reconciled_at')->nullable();
            $table->unsignedBigInteger('reconciled_by_user_id')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index(['user_id', 'created_at'], 'idx_orders_user_created');
            $table->index(['user_email', 'created_at'], 'idx_orders_email_created');
            $table->index(['order_status', 'created_at'], 'idx_orders_status_created');
            $table->index(['inventory_status', 'inventory_reserved_until'], 'idx_orders_inventory_expiry');
            $table->foreign('user_id', 'fk_orders_user')
                ->references('id')->on('users')
                ->nullOnDelete();
            $table->foreign('coupon_id', 'fk_orders_coupon')
                ->references('id')->on('coupons')
                ->nullOnDelete();
            $table->foreign('reconciled_by_user_id', 'fk_orders_reconciled_by')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });

        // Laravel has no native CHECK or trigger support, so both are
        // added as raw statements and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders ADD CONSTRAINT chk_orders_inventory_state CHECK (
                (inventory_status = 'reserved'
                    AND inventory_reserved_until IS NOT NULL
                    AND inventory_released_at IS NULL)
                OR
                (inventory_status = 'committed'
                    AND inventory_released_at IS NULL)
                OR
                (inventory_status = 'released'
                    AND inventory_released_at IS NOT NULL)
            )");
            DB::statement("ALTER TABLE orders ADD CONSTRAINT chk_orders_reconciliation CHECK (
                (reconciliation_status = 'none'
                    AND reconciliation_note IS NULL
                    AND reconciled_at IS NULL
                    AND reconciled_by_user_id IS NULL)
                OR
                (reconciliation_status = 'required'
                    AND reconciliation_note IS NOT NULL
                    AND CHAR_LENGTH(TRIM(reconciliation_note)) > 0
                    AND reconciled_at IS NULL
                    AND reconciled_by_user_id IS NULL)
                OR
                (reconciliation_status = 'resolved'
                    AND reconciliation_note IS NOT NULL
                    AND CHAR_LENGTH(TRIM(reconciliation_note)) > 0
                    AND reconciled_at IS NOT NULL
                    AND reconciled_by_user_id IS NOT NULL)
            )");

            DB::unprepared("CREATE TRIGGER trg_orders_reconciliation_admin_insert
                BEFORE INSERT ON orders
                FOR EACH ROW
                BEGIN
                    IF NEW.reconciliation_status = 'resolved'
                       AND NOT EXISTS (
                           SELECT 1 FROM users
                           WHERE id = NEW.reconciled_by_user_id
                             AND role = 'admin'
                       ) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Only admin users can resolve order reconciliation';
                    END IF;
                END");

            DB::unprepared("CREATE TRIGGER trg_orders_reconciliation_admin_update
                BEFORE UPDATE ON orders
                FOR EACH ROW
                BEGIN
                    IF NEW.reconciliation_status = 'resolved'
                       AND (
                           OLD.reconciliation_status <> 'resolved'
                           OR NOT (NEW.reconciled_by_user_id <=> OLD.reconciled_by_user_id)
                       )
                       AND NOT EXISTS (
                           SELECT 1 FROM users
                           WHERE id = NEW.reconciled_by_user_id
                             AND role = 'admin'
                       ) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Only admin users can resolve order reconciliation';
                    END IF;
                END");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_reconciliation_admin_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_reconciliation_admin_insert');
        }

        Schema::dropIfExists('orders');
    }
};
