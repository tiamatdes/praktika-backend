<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\TransactionFilterRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Support\TransactionCategories;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => TransactionCategories::LIST,
        ]);
    }

    public function index(TransactionFilterRequest $request): JsonResponse
    {
        $transactions = $this->filteredQuery($request)
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'transactions' => TransactionResource::collection($transactions),
        ]);
    }

    public function show(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorizeTransaction($request, $transaction);

        return response()->json([
            'transaction' => new TransactionResource($transaction),
        ]);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = $request->user()->transactions()->create([
            'type' => $request->type,
            'amount' => $request->amount,
            'category' => $request->category,
            'description' => $request->description,
            'date' => $request->date ?? now()->toDateString(),
        ]);

        return response()->json([
            'message' => 'Транзакция создана',
            'transaction' => new TransactionResource($transaction),
        ], 201);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorizeTransaction($request, $transaction);

        $transaction->update($request->validated());

        return response()->json([
            'message' => 'Транзакция обновлена',
            'transaction' => new TransactionResource($transaction->fresh()),
        ]);
    }

    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorizeTransaction($request, $transaction);

        $transaction->delete();

        return response()->json([
            'message' => 'Транзакция удалена',
        ]);
    }

    public function stats(TransactionFilterRequest $request): JsonResponse
    {
        $transactions = $this->filteredQuery($request)->get(['type', 'amount']);

        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($transactions as $transaction) {
            if ($transaction->type === 'income') {
                $totalIncome += $transaction->amount;
            } else {
                $totalExpense += $transaction->amount;
            }
        }

        $balance = $totalIncome - $totalExpense;

        return response()->json([
            'stats' => [
                'totalIncome' => round($totalIncome, 2),
                'totalExpense' => round($totalExpense, 2),
                'balance' => round($balance, 2),
                'transactionCount' => $transactions->count(),
            ],
        ]);
    }

    private function filteredQuery(TransactionFilterRequest $request)
    {
        $query = $request->user()->transactions()->newQuery();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('dateFrom')) {
            $query->whereDate('date', '>=', $request->dateFrom);
        }

        if ($request->filled('dateTo')) {
            $query->whereDate('date', '<=', $request->dateTo);
        }

        return $query;
    }

    private function authorizeTransaction(Request $request, Transaction $transaction): void
    {
        if ($transaction->user_id !== $request->user()->id) {
            abort(404, 'Транзакция не найдена');
        }
    }
}
