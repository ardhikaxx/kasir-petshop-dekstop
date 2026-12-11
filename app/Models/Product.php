<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'sku',
        'barcode',
        'name',
        'type',
        'unit',
        'cost_price',
        'selling_price',
        'stock',
        'min_stock',
        'description',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Category of the product.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Stock movements history.
     *
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Transaction items referencing this product.
     *
     * @return HasMany<TransactionItem, $this>
     */
    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    /**
     * Scope for active products.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Scope for low-stock products.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'min_stock')
            ->where('stock', '>', 0);
    }

    /**
     * Scope for out of stock products.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeOutOfStock(Builder $query): void
    {
        $query->where('stock', '<=', 0);
    }

    /**
     * Scope for in-stock products.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeInStock(Builder $query): void
    {
        $query->where('stock', '>', 0);
    }

    /**
     * Check if product is in low stock.
     */
    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= $this->min_stock;
    }

    /**
     * Check if product is out of stock.
     */
    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    /**
     * Get stock status string: 'out_of_stock', 'low_stock', 'in_stock'.
     */
    public function getStockStatusAttribute(): string
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        }

        if ($this->isLowStock()) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    /**
     * Get badge representation for UI.
     *
     * @return array{label: string, class: string}
     */
    public function getStockBadgeAttribute(): array
    {
        if ($this->isOutOfStock()) {
            return ['label' => 'Habis', 'class' => 'badge-danger'];
        }

        if ($this->isLowStock()) {
            return ['label' => 'Menipis', 'class' => 'badge-warning'];
        }

        return ['label' => 'Tersedia', 'class' => 'badge-success'];
    }

    /**
     * Estimated profit per unit (selling price minus cost price).
     */
    public function getProfitPerUnitAttribute(): float
    {
        return round((float) $this->selling_price - (float) $this->cost_price, 2);
    }

    /**
     * Profit margin percentage relative to selling price.
     */
    public function getMarginPercentageAttribute(): float
    {
        $selling = (float) $this->selling_price;
        if ($selling <= 0) {
            return 0.0;
        }

        return round(($this->profit_per_unit / $selling) * 100, 1);
    }

    /**
     * Total capital tied up in current stock.
     */
    public function getTotalStockCapitalAttribute(): float
    {
        return round((float) $this->cost_price * max(0, (int) $this->stock), 2);
    }
}
