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
     * Live schema: myShop download_tokens table (migration 001).
     * Only the sha256 hash of the token is stored, never the token.
     */
    public function up(): void
    {
        Schema::create('download_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrollment_id');
            $table->char('token_hash', 64)->unique('uq_download_token_hash');
            $table->enum('scope', ['course_file', 'lesson_file'])->default('course_file');
            $table->unsignedBigInteger('lesson_id')->nullable();
            $table->dateTime('expires_at');
            $table->integer('max_downloads')->default(5);
            $table->integer('download_count')->default(0);
            $table->dateTime('revoked_at')->nullable();
            $table->dateTime('last_used_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('enrollment_id', 'idx_download_tokens_enrollment');
            $table->index('lesson_id', 'idx_download_tokens_lesson');
            $table->foreign('enrollment_id', 'fk_download_tokens_enrollment')
                ->references('id')->on('enrollments')
                ->cascadeOnDelete();
            $table->foreign('lesson_id', 'fk_download_tokens_lesson')
                ->references('id')->on('course_lessons')
                ->nullOnDelete();
        });

        // Laravel has no native CHECK support, so the constraint is
        // added as a raw statement and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE download_tokens ADD CONSTRAINT chk_download_tokens_count CHECK (download_count >= 0 AND download_count <= max_downloads)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('download_tokens');
    }
};
