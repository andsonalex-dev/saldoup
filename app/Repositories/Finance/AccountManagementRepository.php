<?php

namespace App\Repositories\Finance;

use App\Models\Account;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AccountManagementRepository
{
    public function transactionsForMonth(Workspace $w, ?Account $activeAccount, CarbonImmutable $period, string $filter, string $search)
    {
        $query = FinancialTransaction::with('account:id,name')->where('workspace_id', $w->id)
            ->where('account_id', $activeAccount?->id ?? 0)
            ->whereBetween('date', [$period->toDateString(), $period->endOfMonth()->toDateString()]);
        if (in_array($filter, ['income', 'expense'], true)) {
            $query->where('type', $filter);
        } elseif ($filter === 'transfers') {
            $query->whereIn('type', ['transfer_in', 'transfer_out']);
        }
        if ($search !== '') {
            $query->where('description', 'like', '%'.$search.'%');
        }

        return $query->orderBy('date')->orderBy('id')->paginate(20, ['*'], 'transactions_page')->withQueryString();
    }

    public function createCategory(array $data, Workspace $w)
    {
        return DB::table('categories')->insertGetId($data + ['workspace_id' => $w->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function revokeAccess(Account $a, int $user)
    {
        return DB::table('account_access')->where('account_id', $a->id)->where('user_id', $user)->delete();
    }

    public function hasActiveMember(Workspace $w, array $data)
    {
        return $w->memberships()->where('status', 'active')->where('user_id', $data['user_id'])->exists();
    }

    public function grantAccess(Account $a, array $data, Workspace $w, User $actor)
    {
        return DB::table('account_access')->updateOrInsert(['account_id' => $a->id, 'user_id' => $data['user_id']], ['workspace_id' => $w->id, 'granted_by' => $actor->id, 'can_manage' => $data['can_manage'], 'created_at' => now(), 'updated_at' => now()]);
    }

    public function lockAccount(Account $a)
    {
        return Account::whereKey($a->id)->lockForUpdate()->firstOrFail();
    }

    public function renameAccount(Account $a, array $data)
    {
        return $a->update($data);
    }

    public function createAccount(array $data, Workspace $w, User $actor)
    {
        return Account::create($data + ['workspace_id' => $w->id, 'created_by' => $actor->id, 'currency' => 'BRL']);
    }

    public function activeMembers(Workspace $w)
    {
        return $w->memberships()->where('status', 'active')->with('user')->get();
    }

    public function accountAuthorizations(Workspace $w, ?Account $activeAccount, User $actor)
    {
        return DB::table('account_access')->where('account_access.workspace_id', $w->id)
            ->where('account_id', $activeAccount?->created_by === $actor->id ? $activeAccount->id : 0)
            ->join('users', 'users.id', '=', 'account_access.user_id')
            ->get(['account_access.account_id', 'users.name', 'users.id'])->groupBy('account_id');
    }

    public function categories(Workspace $w)
    {
        return DB::table('categories')->where('workspace_id', $w->id)->orderBy('name')->get();
    }
}
