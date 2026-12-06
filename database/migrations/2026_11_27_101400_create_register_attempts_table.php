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
     * Live schema: myShop register_attempts table (migration 004).
     * Separate from login_attempts on purpose: the thresholds and
     * windows differ (10 registrations/hour per IP, 5/hour per email).
     */
    public function up(): void
    {
        Schema::create('register_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190);
            $table->string('ip', 45);
            $table->integer('attempts')->default(1);
            $table->dateTime('last_attempt_at')->useCurrent();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['email', 'ip'], 'uq_register_attempts_email_ip');
            $table->index(['ip', 'last_attempt_at'], 'idx_register_attempts_ip_time');
            $table->index(['email', 'last_attempt_at'], 'idx_register_attempts_email_time');
            $table->index('last_attempt_at', 'idx_register_attempts_cleanup');
        });

        // Laravel has no native CHECK support, so the constraint is
        // added as a raw statement and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE register_attempts ADD CONSTRAINT chk_register_attempts_count CHECK (attempts >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('register_attempts');
    }
};
