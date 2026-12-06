<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'title',
        'description',
        'price',
        'image',
        'category_id',
        'stock',
        'is_active',
        'product_type',
        'slug',
        'access_duration_days',
        'capacity',
        'file_ref',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'product_type' => ProductType::class,
            'access_duration_days' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(CourseChapter::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, ProductType $type): Builder
    {
        return $query->where('product_type', $type);
    }

    public function isCourse(): bool
    {
        return $this->product_type === ProductType::Course;
    }

    public function isNew(): bool
    {
        return $this->created_at !== null
            && $this->created_at->diffInDays(now()) <= 30;
    }
}
