<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapitalExpense extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'expense_date',
        'category',
        'title',
        'amount',
        'payment_method',
        'stock_movement_id',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Related stock movement if generated from restock / initial stock.
     *
     * @return BelongsTo<StockMovement, $this>
     */
    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }

    /**
     * Scope for operational expenses that deduct from gross profit to yield net profit.
     *
     * @param  Builder<CapitalExpense>  $query
     */
    public function scopeOperational(Builder $query): void
    {
        $query->whereIn('category', ['operasional', 'lainnya']);
    }

    /**
     * Scope for stock purchase (kulakan) capital outflows.
     *
     * @param  Builder<CapitalExpense>  $query
     */
    public function scopeStockCapital(Builder $query): void
    {
        $query->where('category', 'kulakan');
    }

    /**
     * Readable category label.
     */
    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'operasional' => 'Biaya Operasional',
            'kulakan' => 'Belanja Stok (Kulakan)',
            'modal_awal' => 'Modal Awal / Alat',
            'lainnya' => 'Pengeluaran Lainnya',
            default => ucfirst($this->category),
        };
    }

    /**
     * UI badge metadata for category.
     *
     * @return array{label: string, class: string}
     */
    public function getCategoryBadgeAttribute(): array
    {
        return match ($this->category) {
            'operasional' => ['label' => 'Operasional', 'class' => 'badge-warning'],
            'kulakan' => ['label' => 'Belanja Stok', 'class' => 'badge-primary'],
            'modal_awal' => ['label' => 'Modal Awal / Alat', 'class' => 'badge-info'],
            'lainnya' => ['label' => 'Lainnya', 'class' => 'badge-secondary'],
            default => ['label' => ucfirst($this->category), 'class' => 'badge-secondary'],
        };
    }

    /**
     * Readable payment method label.
     */
    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cash' => 'Tunai',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            default => ucfirst($this->payment_method),
        };
    }

    /**
     * Whether this expense deducts directly from gross profit in net profit calculation.
     */
    public function isOperationalExpense(): bool
    {
        return in_array($this->category, ['operasional', 'lainnya'], true);
    }
}
