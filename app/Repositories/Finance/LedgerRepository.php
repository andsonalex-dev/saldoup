<?php

namespace App\Repositories\Finance;

use App\Models\Account;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LedgerRepository
{
    public function postedBalanceChange(Account $account, bool $projected)
    {
        $q = FinancialTransaction::where('account_id', $account->id)->where('workspace_id', $account->workspace_id)->whereIn('status', $projected ? ['posted', 'planned'] : ['posted']);
        $sum = (string) ($q->selectRaw("COALESCE(SUM(CASE WHEN type IN ('income','transfer_in','adjustment_in') THEN amount ELSE -amount END),0) AS balance")->value('balance') ?? '0');

        return $sum;
    }

    public function managementGrant(Account $a, User $user)
    {
        $authorization = DB::table('account_access')->where('account_id', $a->id)->where('user_id', $user->id)->where('can_manage', true);
        if (DB::transactionLevel() > 0) {
            $authorization->lockForUpdate();
        }

        return $authorization->first();
    }

    public function visibleTo(User $user, Workspace $workspace)
    {
        return Account::where('workspace_id', $workspace->id)->where(function ($q) use ($user) {
            $q->where('visibility', 'shared')->orWhere('created_by', $user->id)->orWhereExists(function ($q) use ($user) {
                $q->selectRaw('1')->from('account_access')->whereColumn('account_access.account_id', 'accounts.id')->where('account_access.user_id', $user->id);
            });
        });
    }

    public function balanceChangesByAccount(Collection $accounts)
    {
        return FinancialTransaction::whereIn('account_id', $accounts->pluck('id'))
            ->whereIn('workspace_id', $accounts->pluck('workspace_id')->unique())
            ->whereIn('status', ['posted', 'planned'])
            ->selectRaw("account_id, status, SUM(CASE WHEN type IN ('income','transfer_in','adjustment_in') THEN amount ELSE -amount END) AS total")
            ->groupBy('account_id', 'status')->get()->groupBy('account_id');
    }

    public function lockAccount(Account $a)
    {
        return Account::whereKey($a->id)->lockForUpdate()->firstOrFail();
    }

    public function categoryExists(Workspace $workspace, array $data)
    {
        return DB::table('categories')->where('workspace_id', $workspace->id)->where('id', $data['category_id'])->exists();
    }

    public function findTransactionByKey(Workspace $workspace, array $data)
    {
        return FinancialTransaction::where('workspace_id', $workspace->id)->where('idempotency_key', $data['idempotency_key'])->first();
    }

    public function createTransaction(array $attributes): FinancialTransaction
    {
        return FinancialTransaction::create($attributes);
    }

    public function lockTransaction(Workspace $workspace, int $id)
    {
        return FinancialTransaction::where('workspace_id', $workspace->id)->lockForUpdate()->findOrFail($id);
    }

    public function postTransaction(FinancialTransaction $tx, string $date)
    {
        return $tx->update(['status' => 'posted', 'date' => $date]);
    }

    public function cancelTransaction(FinancialTransaction $tx)
    {
        return $tx->update(['status' => 'cancelled']);
    }

    public function hasReversal(FinancialTransaction $tx)
    {
        return FinancialTransaction::where('reversal_of', $tx->id)->exists();
    }

    public function createReversal(array $attributes): FinancialTransaction
    {
        return FinancialTransaction::create($attributes);
    }

    public function accountAccessSignature(int $id)
    {
        return DB::table('account_access')->where('account_id', $id)->orderBy('user_id')->get(['user_id', 'can_manage'])->toJson();
    }

    public function lockTransferAccounts(Account $from, Account $to)
    {
        return Account::whereIn('id', [$from->id, $to->id])->orderBy('id')->lockForUpdate()->get();
    }

    public function findTransferByKey(Workspace $workspace, array $data)
    {
        return DB::table('transfers')->where('workspace_id', $workspace->id)->where('idempotency_key', $data['idempotency_key'])->first();
    }

    public function transferLegs(object $existing)
    {
        return FinancialTransaction::where('transfer_id', $existing->id)->get();
    }

    public function createTransfer(Workspace $workspace, User $user, array $data)
    {
        return DB::table('transfers')->insertGetId(['workspace_id' => $workspace->id, 'created_by' => $user->id, 'idempotency_key' => $data['idempotency_key'], 'created_at' => now(), 'updated_at' => now()]);
    }

    public function createTransferLeg(Workspace $workspace, Account $account, User $user, string $type, string $amount, array $data, int $id)
    {
        return FinancialTransaction::create(['workspace_id' => $workspace->id, 'account_id' => $account->id, 'created_by' => $user->id, 'type' => $type, 'status' => 'posted', 'description' => 'Transferência entre contas', 'amount' => $amount, 'date' => $data['date'], 'transfer_id' => $id, 'idempotency_key' => 'transfer:'.$id.':'.$type]);
    }

    public function writableTo(User $user, Workspace $workspace): Builder
    {
        return $this->visibleTo($user, $workspace)->where(function ($query) use ($user): void {
            $query->where('visibility', 'shared')->orWhere('created_by', $user->id)->orWhereExists(function ($query) use ($user): void {
                $query->selectRaw('1')->from('account_access')->whereColumn('account_access.account_id', 'accounts.id')->where('user_id', $user->id)->where('can_manage', true);
            });
        });
    }

    public function findVisible(User $user, Workspace $workspace, int $id)
    {
        return $this->visibleTo($user, $workspace)->findOrFail($id);
    }

    public function paginateVisible(User $user, Workspace $workspace)
    {
        return $this->visibleTo($user, $workspace)->orderBy('name')->paginate(20, ['*'], 'accounts_page');
    }

    public function writableIds(User $user, Workspace $workspace, iterable $ids): array
    {
        return $this->writableTo($user, $workspace)->whereIn('accounts.id', $ids)->pluck('id')->all();
    }

    public function writableAccounts(User $user, Workspace $workspace)
    {
        return $this->writableTo($user, $workspace)->orderBy('name')->get();
    }

    public function summaryAccounts(User $user, Workspace $workspace, bool $sharedOnly)
    {
        return $this->visibleTo($user, $workspace)->when($sharedOnly, fn ($query) => $query->where('visibility', 'shared'))->get();
    }
}
