<?php

namespace App\Http\Controllers;

use App\Http\Requests\CapitalExpenseRequest;
use App\Models\CapitalExpense;
use App\Services\CapitalExpenseService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function __construct(
        protected CapitalExpenseService $expenseService
    ) {}

    /**
     * Display capital & expense ledger with summary cards.
     */
    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::today('Asia/Jakarta')->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::today('Asia/Jakarta')->format('Y-m-d'));

        $filters = [
            'q' => $request->input('q'),
            'category' => $request->input('category'),
            'payment_method' => $request->input('payment_method'),
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        $expenses = $this->expenseService->getExpenses($filters, 20);
        $summary = $this->expenseService->getPeriodSummary($startDate, $endDate);

        return view('expenses.index', compact('expenses', 'summary', 'filters', 'startDate', 'endDate'));
    }

    /**
     * Store a new capital / expense entry.
     */
    public function store(CapitalExpenseRequest $request): RedirectResponse
    {
        $expense = $this->expenseService->recordExpense($request->validated());

        return back()->with('success', "Modal keluar [{$expense->title}] sebesar Rp ".number_format((float) $expense->amount, 0, ',', '.').' berhasil dicatat.');
    }

    /**
     * Update an existing capital / expense entry.
     */
    public function update(CapitalExpenseRequest $request, CapitalExpense $expense): RedirectResponse
    {
        $this->expenseService->updateExpense($expense, $request->validated());

        return redirect()->route('expenses.index')
            ->with('success', "Catatan modal [{$expense->title}] berhasil diperbarui.");
    }

    /**
     * Delete a capital / expense entry.
     */
    public function destroy(CapitalExpense $expense): RedirectResponse
    {
        $title = $expense->title;
        $this->expenseService->deleteExpense($expense);

        return back()->with('success', "Catatan modal [{$title}] berhasil dihapus.");
    }
}
