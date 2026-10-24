<?php

namespace App\Repositories\Finance;

use App\Models\Account;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class BalanceAdjustmentsRepository
{
    public function lockAccount(Workspace $w, int $id)
    {
        return Account::where('workspace_id', $w->id)->lockForUpdate()->findOrFail($id);
    }

    public function findAdjustmentByKey(Workspace $w, array $data)
    {
        return DB::table('balance_adjustments')->where('workspace_id', $w->id)->where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
    }

    public function postedTransactionsForUpdate(Workspace $w, int $id)
    {
        return FinancialTransaction::where('workspace_id', $w->id)->where('account_id', $id)->where('status', 'posted')->lockForUpdate()->get();
    }

    public function createAdjustment(Workspace $w, int $id, User $u, string $target, array $data)
    {
        return DB::table('balance_adjustments')->insertGetId(['workspace_id' => $w->id, 'account_id' => $id, 'created_by' => $u->id, 'target_balance' => $target, 'idempotency_key' => $data['idempotency_key'], 'created_at' => now(), 'updated_at' => now()]);
    }

    public function createAdjustmentTransaction(array $attributes): FinancialTransaction
    {
        return FinancialTransaction::create($attributes);
    }
}
