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
     * Live schema: myShop payment_transactions table (schema_v2.sql).
     * Amounts are in Toman (integer). Identity, amount, authority and
     * ref_id are immutable once written; the canonical marker may only
     * be assigned after successful verification. The three triggers
     * enforce this at the database level.
     */
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('gateway', 40);
            $table->enum('request_status', ['created', 'requesting', 'authority_received', 'rejected', 'unknown'])->default('created');
            $table->enum('payment_status', ['pending', 'successful', 'failed', 'cancelled', 'refunded'])->default('pending');
            $table->string('authority', 255)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('ref_id', 255)->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->unsignedBigInteger('canonical_order_id')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['gateway', 'authority'], 'uq_payment_gateway_authority');
            $table->unique(['gateway', 'ref_id'], 'uq_payment_gateway_ref');
            $table->unique('canonical_order_id', 'uq_payment_canonical_order');
            $table->unique(['id', 'order_id'], 'uq_payment_id_order');
            $table->index('order_id', 'idx_payment_order');
            $table->index(['order_id', 'payment_status'], 'idx_payment_order_status');
            $table->foreign('order_id', 'fk_payment_order')
                ->references('id')->on('orders')
                ->restrictOnDelete();
            $table->foreign('canonical_order_id', 'fk_payment_canonical_order')
                ->references('id')->on('orders')
                ->restrictOnDelete();
        });

        // Laravel has no native CHECK or trigger support, so both are
        // added as raw statements and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE payment_transactions ADD CONSTRAINT chk_payment_canonical_order CHECK (canonical_order_id IS NULL OR canonical_order_id = order_id)');
            DB::statement("ALTER TABLE payment_transactions ADD CONSTRAINT chk_payment_canonical_success CHECK (canonical_order_id IS NULL OR payment_status IN ('successful', 'refunded'))");
            DB::statement("ALTER TABLE payment_transactions ADD CONSTRAINT chk_payment_verified_at CHECK (payment_status NOT IN ('successful', 'refunded') OR verified_at IS NOT NULL)");

            DB::unprepared("CREATE TRIGGER trg_payment_canonical_insert
                BEFORE INSERT ON payment_transactions
                FOR EACH ROW
                BEGIN
                    IF NEW.canonical_order_id IS NOT NULL THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Canonical order marker must be assigned after payment verification';
                    END IF;
                END");

            DB::unprepared("CREATE TRIGGER trg_payment_canonical_update
                BEFORE UPDATE ON payment_transactions
                FOR EACH ROW
                BEGIN
                    IF NEW.order_id <> OLD.order_id
                       OR NEW.amount <> OLD.amount
                       OR NEW.gateway <> OLD.gateway THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Payment transaction identity and amount are immutable';
                    END IF;

                    IF (OLD.authority IS NOT NULL AND NOT (NEW.authority <=> OLD.authority))
                       OR (OLD.ref_id IS NOT NULL AND NOT (NEW.ref_id <=> OLD.ref_id)) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Payment authority and reference ID are immutable once assigned';
                    END IF;

                    IF OLD.canonical_order_id IS NOT NULL
                       AND (
                           NEW.canonical_order_id IS NULL
                           OR NEW.canonical_order_id <> OLD.canonical_order_id
                           OR NEW.order_id <> OLD.order_id
                       ) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Canonical payment marker is immutable';
                    END IF;

                    IF OLD.canonical_order_id IS NULL
                       AND NEW.canonical_order_id IS NOT NULL
                       AND (
                           NEW.canonical_order_id <> NEW.order_id
                           OR NEW.payment_status <> 'successful'
                       ) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Invalid canonical payment assignment';
                    END IF;
                END");

            DB::unprepared("CREATE TRIGGER trg_payment_no_delete
                BEFORE DELETE ON payment_transactions
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Payment transactions cannot be deleted';
                END");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_payment_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_payment_canonical_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_payment_canonical_insert');
        }

        Schema::dropIfExists('payment_transactions');
    }
};
