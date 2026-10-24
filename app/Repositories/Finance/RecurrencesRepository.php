<?php

namespace App\Repositories\Finance;

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class RecurrencesRepository
{
    public function lockAccount(Account $a)
    {
        return Account::whereKey($a->id)->lockForUpdate()->first();
    }

    public function findBatchByKey(Workspace $w, array $data)
    {
        return DB::table('recurrence_batches')->where('workspace_id', $w->id)->where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
    }

    public function createBatch(Workspace $w, User $u, array $data, string $fingerprint, int $count)
    {
        return DB::table('recurrence_batches')->insertGetId(['workspace_id' => $w->id, 'created_by' => $u->id, 'idempotency_key' => $data['idempotency_key'], 'payload_hash' => $fingerprint, 'occurrences' => $count, 'created_at' => now(), 'updated_at' => now()]);
    }
}
