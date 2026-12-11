<?php

namespace App\Services;

use App\Models\CapitalExpense;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CapitalExpenseService
{
    /**
     * Get paginated capital & expense entries with optional filters.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<CapitalExpense>
     */
    public function getExpenses(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = CapitalExpense::query()
            ->with('stockMovement.product')
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (! empty($filters['q'])) {
            $search = trim((string) $filters['q']);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['start_date'])) {
            $query->whereDate('expense_date', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('expense_date', '<=', $filters['end_date']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Get aggregated summary of capital spent for a date range.
     *
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     total_capital_spent: float,
     *     operational_expenses: float,
     *     stock_capital: float,
     *     initial_capital: float,
     *     count: int,
     *     items: Collection<int, CapitalExpense>
     * }
     */
    public function getPeriodSummary(?string $startDate = null, ?string $endDate = null): array
    {
        $start = $startDate ? Carbon::parse($startDate)->format('Y-m-d') : Carbon::today('Asia/Jakarta')->startOfMonth()->format('Y-m-d');
        $end = $endDate ? Carbon::parse($endDate)->format('Y-m-d') : Carbon::today('Asia/Jakarta')->format('Y-m-d');

        $items = CapitalExpense::query()
            ->whereDate('expense_date', '>=', $start)
            ->whereDate('expense_date', '<=', $end)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $operational = (float) $items->whereIn('category', ['operasional', 'lainnya'])->sum('amount');
        $stockCapital = (float) $items->where('category', 'kulakan')->sum('amount');
        $initialCapital = (float) $items->where('category', 'modal_awal')->sum('amount');

        return [
            'start_date' => $start,
            'end_date' => $end,
            'total_capital_spent' => round((float) $items->sum('amount'), 2),
            'operational_expenses' => round($operational, 2),
            'stock_capital' => round($stockCapital, 2),
            'initial_capital' => round($initialCapital, 2),
            'count' => $items->count(),
            'items' => $items,
        ];
    }

    /**
     * Record a new capital or expense entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordExpense(array $data): CapitalExpense
    {
        return CapitalExpense::create([
            'expense_date' => $data['expense_date'] ?? Carbon::today('Asia/Jakarta')->format('Y-m-d'),
            'category' => $data['category'] ?? 'operasional',
            'title' => $data['title'],
            'amount' => (float) $data['amount'],
            'payment_method' => $data['payment_method'] ?? 'cash',
            'stock_movement_id' => $data['stock_movement_id'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Update an existing capital or expense entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateExpense(CapitalExpense $expense, array $data): CapitalExpense
    {
        $expense->update($data);

        return $expense->fresh();
    }

    /**
     * Delete a capital or expense entry.
     */
    public function deleteExpense(CapitalExpense $expense): bool
    {
        return (bool) $expense->delete();
    }
}
