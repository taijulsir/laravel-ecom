<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'name', 'slug', 'sku', 'description', 'price_cents', 'stock', 'low_stock_threshold', 'status'];

    protected $attributes = [
        'status' => 'draft',
        'stock' => 0,
        'low_stock_threshold' => 5,
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'price_cents' => 'integer',
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'low_stock_notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('products.status', ProductStatus::Published)
            // NOT EXISTS lets MySQL read the (status, sort column) index instead of sorting every match.
            ->whereDoesntHave('category', fn (Builder $category) => $category->where('is_active', false));
    }

    public function isPurchasable(): bool
    {
        return $this->status === ProductStatus::Published && $this->category->is_active;
    }
}
