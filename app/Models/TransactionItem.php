<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'item_type',
        'product_id',
        'service_id',
        'item_name',
        'sku',
        'cost_price',
        'unit_price',
        'quantity',
        'discount',
        'subtotal',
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
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Transaction parent.
     *
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Associated product if item is a product.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Associated service if item is a service.
     *
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Profit per unit (pcs / service) at the time of transaction.
     */
    public function getUnitProfitAttribute(): float
    {
        return round((float) $this->unit_price - (float) $this->cost_price, 2);
    }

    /**
     * Total modal (HPP) for this line item.
     */
    public function getTotalCostAttribute(): float
    {
        return round((float) $this->cost_price * (int) $this->quantity, 2);
    }

    /**
     * Total profit for this line item.
     */
    public function getTotalProfitAttribute(): float
    {
        return round((float) $this->subtotal - $this->total_cost, 2);
    }
}
