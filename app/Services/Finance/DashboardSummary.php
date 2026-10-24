<?php

namespace App\Services\Finance;

use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Finance\DashboardSummaryRepository;
use App\Services\Memberships\Permissions;
use Carbon\CarbonImmutable;

class DashboardSummary
{
    public function __construct(private readonly DashboardSummaryRepository $repository) {}

    public function forMonth(User $u, Workspace $w, string $month, bool $sharedOnly = true): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month, $w->timezone);
        $from = $start->toDateString();
        $to = $start->endOfMonth()->toDateString();
        $permissions = app(Permissions::class);
        $result = ['expense_categories' => null, 'accounts' => [], 'month' => $month, 'balance' => null, 'projected' => null, 'income' => null, 'expense' => null, 'expected_income' => null, 'expected_expense' => null, 'card_purchases' => null, 'card_outstanding' => null, 'cash_card_payments' => null];
        if ($permissions->allows($u, $w, 'accounts.view')) {
            $accounts = app(Ledger::class)->summaryAccounts($u, $w, $sharedOnly);
            $ledger = app(Ledger::class);
            $ledger->preloadBalances($accounts);
            $balance = '0.00';
            foreach ($accounts as $a) {
                $accountBalance = $ledger->balance($a);
                $balance = bcadd($balance, $accountBalance, 2);
                $result['accounts'][] = ['id' => $a->id, 'name' => $a->name, 'balance' => $accountBalance];
            }$result['balance'] = $balance;
            if ($permissions->allows($u, $w, 'transactions.view')) {
                $rows = $this->repository->monthlyTransactions($w, $accounts, $from, $to);
                $result['income'] = (string) ($rows->get('posted')?->income ?? '0.00');
                $result['expense'] = (string) ($rows->get('posted')?->expense ?? '0.00');
                $result['cash_card_payments'] = (string) ($rows->get('posted')?->card_payments ?? '0.00');
                $result['expected_income'] = (string) ($rows->get('planned')?->income ?? '0.00');
                $result['expected_expense'] = (string) ($rows->get('planned')?->expense ?? '0.00');
                // Reversals inherit the original category, even when posted in a later month.
                $categories = $this->repository->monthlyExpenseCategories($w, $accounts, $from, $to);
                $positiveTotal = '0.00';
                foreach ($categories as $category) {
                    if (bccomp((string) $category->amount, '0', 2) > 0) {
                        $positiveTotal = bcadd($positiveTotal, (string) $category->amount, 2);
                    }
                }
                $result['expense_categories'] = $categories->map(fn ($category) => [
                    'name' => $category->name,
                    'amount' => (string) $category->amount,
                    'percentage' => bccomp((string) $category->amount, '0', 2) > 0
                        ? bcdiv(bcmul((string) $category->amount, '100', 6), $positiveTotal, 4) : '0.0000',
                ])->all();
                $result['projected'] = bcsub(bcadd($balance, $result['expected_income'], 2), $result['expected_expense'], 2);
            }
        }
        if ($permissions->allows($u, $w, 'cards.view')) {
            $cards = app(Cards::class)->summaryCardIds($u, $w, $sharedOnly);
            $result['card_purchases'] = (string) ($this->repository->monthlyCardPurchases($w, $cards, $from, $to) ?? '0');
            $statements = $this->repository->monthlyStatementIds($w, $cards, $from, $to);
            $due = (string) ($this->repository->statementAmount($w, $statements) ?? '0');
            $paid = (string) ($this->repository->statementPayments($w, $statements) ?? '0');
            $result['card_outstanding'] = bcsub($due, $paid, 2);
        }

        return $result;
    }
}
