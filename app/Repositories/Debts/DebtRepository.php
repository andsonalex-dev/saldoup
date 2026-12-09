<?php

namespace App\Repositories\Debts;

use App\Models\Debt;
use App\Models\DebtBalance;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DebtRepository
{
    private function visible(User $actor, Workspace $workspace): Builder
    {
        return Debt::where('workspace_id', $workspace->id)->where(fn ($query) => $query->where('visibility', 'shared')->orWhere('created_by', $actor->id));
    }

    public function paginate(User $actor, Workspace $workspace): LengthAwarePaginator
    {
        return $this->visible($actor, $workspace)->with('latestBalance')->latest('id')->paginate(20);
    }

    public function findVisible(User $actor, Workspace $workspace, int $id, bool $lock = false): Debt
    {
        return $this->visible($actor, $workspace)->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    public function findByKey(Workspace $workspace, string $key): ?Debt
    {
        return Debt::where('workspace_id', $workspace->id)->where('idempotency_key', $key)->first();
    }

    public function findBalanceByKey(Workspace $workspace, string $key): ?DebtBalance
    {
        return DebtBalance::where('workspace_id', $workspace->id)->where('idempotency_key', $key)->first();
    }

    public function create(array $attributes): Debt
    {
        return Debt::create($attributes);
    }

    public function createBalance(array $attributes): DebtBalance
    {
        return DebtBalance::create($attributes);
    }

    public function balances(Debt $debt): LengthAwarePaginator
    {
        return DebtBalance::where('workspace_id', $debt->workspace_id)->where('debt_id', $debt->id)->orderByDesc('as_of')->orderByDesc('id')->paginate(20);
    }

    public function sourceOptions(Builder $authorized): Collection
    {
        return $authorized->orderBy('name')->get(['id', 'name']);
    }
}
