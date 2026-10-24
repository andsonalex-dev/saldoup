<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Finance\AccountManagementRepository;
use App\Services\Memberships\Permissions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function __construct(private readonly AccountManagementRepository $repository) {}

    public function category(User $actor, Workspace $w, array $data): void
    {
        $ledger = app(Ledger::class);

        app(Permissions::class)->authorize($actor, $w, 'transactions.create');
        DB::transaction(function () use ($actor, $w, $data, $ledger) {
            $id = $this->repository->createCategory($data, $w);
            $ledger->audit($actor, $w->id, 'category', $id, 'created', ['name']);
        });
    }

    public function revoke(User $actor, Workspace $w, int $account, int $user): void
    {
        $ledger = app(Ledger::class);

        $a = $ledger->account($actor, $w, $account);
        abort_unless($a->created_by === $actor->id, 403);
        DB::transaction(function () use ($actor, $w, $a, $user, $ledger) {
            $this->repository->revokeAccess($a, $user);
            $ledger->audit($actor, $w->id, 'account', $a->id, 'access_revoked', ['user_id']);
        });
    }

    public function grant(User $actor, Workspace $w, int $account, array $data): void
    {
        $ledger = app(Ledger::class);

        $a = $ledger->account($actor, $w, $account);
        abort_unless($a->created_by === $actor->id && $a->visibility === 'private', 403);
        abort_unless($this->repository->hasActiveMember($w, $data), 404);
        DB::transaction(function () use ($actor, $w, $a, $data, $ledger) {
            $this->repository->grantAccess($a, $data, $w, $actor);
            $ledger->audit($actor, $w->id, 'account', $a->id, 'access_granted', ['user_id', 'can_manage']);
        });
    }

    public function updateAccount(User $actor, Workspace $w, int $account, array $data): void
    {
        $ledger = app(Ledger::class);

        app(Permissions::class)->authorize($actor, $w, 'accounts.update');
        DB::transaction(function () use ($actor, $w, $account, $ledger, $data) {
            $a = $ledger->account($actor, $w, $account, true);
            $this->repository->lockAccount($a);
            $this->repository->renameAccount($a, $data);
            $ledger->audit($actor, $w->id, 'account', $a->id, 'renamed', ['name']);
        });
    }

    public function createAccount(User $actor, Workspace $w, array $data): Account
    {
        $ledger = app(Ledger::class);

        app(Permissions::class)->authorize($actor, $w, 'accounts.create');
        $data['opening_balance'] = Money::normalize($data['opening_balance']);
        abort_if(bccomp($data['opening_balance'], '0', 2) < 0, 422, 'Saldos iniciais negativos ainda não estão disponíveis.');
        $account = DB::transaction(function () use ($actor, $w, $data, $ledger) {
            $a = $this->repository->createAccount($data, $w, $actor);
            $ledger->audit($actor, $w->id, 'account', $a->id, 'created', array_keys($data));

            return $a;
        });

        return $account;
    }

    public function overview(User $actor, Workspace $w, array $filters): array
    {
        $ledger = app(Ledger::class);
        $month = $filters['month'] ?? now($w->timezone)->format('Y-m');
        $period = CarbonImmutable::createFromFormat('!Y-m', $month, $w->timezone);
        $filter = $filters['filter'] ?? 'all';
        $search = $filters['search'] ?? '';
        $accounts = $ledger->paginateAccounts($actor, $w);
        $activeAccount = isset($filters['account'])
            ? $ledger->account($actor, $w, (int) $filters['account'])
            : $accounts->first();
        $ledger->preloadBalances($accounts->getCollection());
        $allowed = app(Permissions::class)->snapshot($actor, $w);
        $canView = $allowed['transactions.view'];
        $members = $this->repository->activeMembers($w);
        $authorizations = $this->repository->accountAuthorizations($w, $activeAccount, $actor);

        $transactions = $canView ? $this->repository->transactionsForMonth($w, $activeAccount, $period, $filter, $search) : null;
        $accountIds = $accounts->getCollection()->pluck('id')->push($activeAccount?->id)->merge($transactions?->getCollection()->pluck('account_id') ?? []);
        $writableAccountIds = $ledger->writableIds($actor, $w, $accountIds);
        $writableAccounts = $accounts->getCollection()->whereIn('id', $writableAccountIds);

        return ['activeAccount' => $activeAccount, 'month' => $month, 'period' => $period, 'filter' => $filter, 'search' => $search, 'workspace' => $w, 'accounts' => $accounts, 'transactions' => $transactions, 'categories' => $this->repository->categories($w), 'ledger' => $ledger, 'members' => $members, 'authorizations' => $authorizations, 'allowed' => $allowed, 'writableAccountIds' => $writableAccountIds, 'writableAccounts' => $writableAccounts];

    }
}
