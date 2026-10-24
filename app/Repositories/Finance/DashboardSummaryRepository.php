<?php

namespace App\Repositories\Finance;

use App\Models\FinancialTransaction;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardSummaryRepository
{
    public function monthlyTransactions(Workspace $w, Collection $accounts, string $from, string $to)
    {
        return FinancialTransaction::where('workspace_id', $w->id)->whereIn('account_id', $accounts->modelKeys())->whereBetween('date', [$from, $to])->whereIn('status', ['posted', 'planned'])->selectRaw("status, COALESCE(SUM(CASE WHEN type='income' AND reversal_of IS NULL THEN amount WHEN type='expense' AND reversal_of IS NOT NULL THEN -amount ELSE 0 END),0) AS income, COALESCE(SUM(CASE WHEN type='expense' AND reversal_of IS NULL THEN amount WHEN type='income' AND reversal_of IS NOT NULL THEN -amount ELSE 0 END),0) AS expense, COALESCE(SUM(CASE WHEN type='card_payment' THEN amount ELSE 0 END),0) AS card_payments")->groupBy('status')->get()->keyBy('status');
    }

    public function monthlyExpenseCategories(Workspace $w, Collection $accounts, string $from, string $to)
    {
        return DB::table('transactions as t')
            ->leftJoin('transactions as original', function ($join) use ($w) {
                $join->on('original.id', '=', 't.reversal_of')->where('original.workspace_id', $w->id);
            })
            ->leftJoin('categories as c', function ($join) use ($w) {
                $join->on('c.id', '=', DB::raw('COALESCE(original.category_id, t.category_id)'))->where('c.workspace_id', $w->id);
            })
            ->where('t.workspace_id', $w->id)->whereIn('t.account_id', $accounts->modelKeys())
            ->whereBetween('t.date', [$from, $to])->where('t.status', 'posted')
            ->selectRaw("COALESCE(c.name, 'Sem categoria') AS name, SUM(CASE WHEN t.type = 'expense' AND t.reversal_of IS NULL THEN t.amount WHEN t.type = 'income' AND t.reversal_of IS NOT NULL THEN -t.amount ELSE 0 END) AS amount")
            ->groupBy('c.name')->havingRaw('amount <> 0')->orderByDesc('amount')->orderBy('c.name')->get();
    }

    public function monthlyCardPurchases(Workspace $w, Collection $cards, string $from, string $to)
    {
        return DB::table('card_purchases')->where('workspace_id', $w->id)->whereIn('card_id', $cards)->whereBetween('date', [$from, $to])->sum('amount');
    }

    public function monthlyStatementIds(Workspace $w, Collection $cards, string $from, string $to)
    {
        return DB::table('card_statements')->where('workspace_id', $w->id)->whereIn('card_id', $cards)->whereBetween('due_date', [$from, $to])->pluck('id');
    }

    public function statementAmount(Workspace $w, iterable $statements)
    {
        return DB::table('card_installments')->where('workspace_id', $w->id)->whereIn('statement_id', $statements)->sum('amount');
    }

    public function statementPayments(Workspace $w, iterable $statements)
    {
        return FinancialTransaction::where('workspace_id', $w->id)->whereIn('statement_id', $statements)->where('status', 'posted')->where('type', 'card_payment')->sum('amount');
    }
}
