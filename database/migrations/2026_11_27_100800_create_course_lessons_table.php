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
     * Live schema: myShop course_lessons table (migration 001).
     * file_ref is only a reference to the file, not the file itself.
     */
    public function up(): void
    {
        Schema::create('course_lessons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chapter_id');
            $table->unsignedBigInteger('product_id');
            $table->string('title', 255);
            $table->integer('sort_order')->default(0);
            $table->integer('duration_seconds')->nullable();
            $table->boolean('is_preview')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('file_ref', 255)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index(['chapter_id', 'sort_order'], 'idx_lessons_chapter_order');
            $table->index(['product_id', 'sort_order'], 'idx_lessons_product_order');
            $table->foreign('chapter_id', 'fk_lessons_chapter')
                ->references('id')->on('course_chapters')
                ->cascadeOnDelete();
            $table->foreign('product_id', 'fk_lessons_product')
                ->references('id')->on('products')
                ->cascadeOnDelete();
        });

        // Laravel has no native CHECK support, so constraints are added
        // as raw statements and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE course_lessons ADD CONSTRAINT chk_lessons_active CHECK (is_active IN (0, 1))');
            DB::statement('ALTER TABLE course_lessons ADD CONSTRAINT chk_lessons_preview CHECK (is_preview IN (0, 1))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_lessons');
    }
};
