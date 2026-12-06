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
     * Live schema: myShop products table (schema_v2.sql + migration 001
     * for product_type/slug/access_duration_days/capacity + migration 006
     * for file_ref + migration 005 for the price CHECK).
     * Prices are in Toman (integer); free products are not allowed.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->string('image', 255)->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->enum('product_type', ['course', 'download'])->default('course');
            $table->string('slug', 180)->nullable()->unique('uq_products_slug');
            $table->integer('access_duration_days')->nullable()->comment('NULL = دسترسی دائمی');
            $table->integer('capacity')->nullable()->comment('NULL = ظرفیت نامحدود');
            $table->string('file_ref', 255)->nullable()->comment('مسیر نسبی فایل دوره تک‌فایلی داخل پوشه خصوصی؛ NULL یعنی فایل مشخص نشده');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index(['category_id', 'is_active'], 'idx_products_category_active');
            $table->index(['is_active', 'created_at'], 'idx_products_active_created');
            $table->foreign('category_id', 'fk_products_category')
                ->references('id')->on('categories')
                ->nullOnDelete();
        });

        // Laravel has no native CHECK support, so constraints are added
        // as raw statements and only on MySQL/MariaDB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_active CHECK (is_active IN (0, 1))');
            DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_price_positive CHECK (price > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
