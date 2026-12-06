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
     * Live schema: myShop payment_reconciliation_events table
     * (schema_v2.sql). Append-only: updates and deletes are blocked
     * by triggers, and only admin users may create admin events.
     */
    public function up(): void
    {
        Schema::create('payment_reconciliation_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('payment_transaction_id')->nullable();
            $table->string('event_type', 60);
            $table->text('reason');
            $table->text('decision')->nullable();
            $table->enum('actor_type', ['system', 'admin']);
            $table->unsignedBigInteger('admin_user_id')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['order_id', 'created_at'], 'idx_reconciliation_order');
            $table->index('payment_transaction_id', 'idx_reconciliation_payment');
            $table->index('admin_user_id', 'idx_reconciliation_admin');
            $table->foreign('order_id', 'fk_reconciliation_order')
                ->references('id')->on('orders')
                ->restrictOnDelete();
            $table->foreign(['payment_transaction_id', 'order_id'], 'fk_reconciliation_payment')
                ->references(['id', 'order_id'])->on('payment_transactions')
                ->restrictOnDelete();
            $table->foreign('admin_user_id', 'fk_reconciliation_admin')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });

        // Laravel has no native CHECK or trigger support, so both are
        // added as raw statements and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE payment_reconciliation_events ADD CONSTRAINT chk_reconciliation_reason CHECK (CHAR_LENGTH(TRIM(reason)) > 0)');
            DB::statement("ALTER TABLE payment_reconciliation_events ADD CONSTRAINT chk_reconciliation_actor CHECK (
                (actor_type = 'system' AND admin_user_id IS NULL)
                OR
                (actor_type = 'admin' AND admin_user_id IS NOT NULL)
            )");

            DB::unprepared("CREATE TRIGGER trg_reconciliation_admin_check
                BEFORE INSERT ON payment_reconciliation_events
                FOR EACH ROW
                BEGIN
                    IF NEW.actor_type = 'admin'
                       AND NOT EXISTS (
                           SELECT 1
                           FROM users
                           WHERE id = NEW.admin_user_id
                             AND role = 'admin'
                       ) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Only admin users can create admin reconciliation events';
                    END IF;
                END");

            DB::unprepared("CREATE TRIGGER trg_reconciliation_no_update
                BEFORE UPDATE ON payment_reconciliation_events
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Reconciliation events are append-only';
                END");

            DB::unprepared("CREATE TRIGGER trg_reconciliation_no_delete
                BEFORE DELETE ON payment_reconciliation_events
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Reconciliation events cannot be deleted';
                END");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_reconciliation_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_reconciliation_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_reconciliation_admin_check');
        }

        Schema::dropIfExists('payment_reconciliation_events');
    }
};
