<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Finance\LedgerRepository;
use App\Services\Audit\AuditService;
use App\Services\Memberships\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Ledger
{
    public function __construct(private readonly LedgerRepository $repository) {}

    private array $balanceCache = [];

    public function preloadBalances(iterable $accounts): void
    {
        $accounts = collect($accounts);
        $sums = $this->repository->balanceChangesByAccount($accounts);
        foreach ($accounts as $account) {
            $posted = '0.00';
            $planned = '0.00';
            foreach ($sums->get($account->id, collect()) as $sum) {
                if ($sum->status === 'posted') {
                    $posted = (string) $sum->total;
                } else {
                    $planned = (string) $sum->total;
                }
            }
            $this->balanceCache[$account->id.':0'] = bcadd($account->opening_balance, $posted, 2);
            $this->balanceCache[$account->id.':1'] = bcadd($this->balanceCache[$account->id.':0'], $planned, 2);
        }
    }

    public function accounts(User $user, Workspace $workspace): Builder
    {
        app(Permissions::class)->authorize($user, $workspace, 'accounts.view');

        return $this->repository->visibleTo($user, $workspace);
    }

    public function account(User $user, Workspace $workspace, int $id, bool $write = false): Account
    {
        app(Permissions::class)->authorize($user, $workspace, 'accounts.view');
        $a = $this->repository->findVisible($user, $workspace, $id);
        if ($write && $a->visibility === 'private' && $a->created_by !== $user->id) {
            abort_unless($this->repository->managementGrant($a, $user), 403);
        }

        return $a;
    }

    public function writable(User $user, Workspace $workspace): Builder
    {
        app(Permissions::class)->authorize($user, $workspace, 'accounts.view');

        return $this->repository->writableTo($user, $workspace);
    }

    public function balance(Account $account, bool $projected = false): string
    {
        if (isset($this->balanceCache[$account->id.':'.(int) $projected])) {
            return $this->balanceCache[$account->id.':'.(int) $projected];
        }
        $sum = $this->repository->postedBalanceChange($account, $projected);

        return bcadd($account->opening_balance, $sum, 2);
    }

    public function audit(User $user, int $workspace, string $entity, int $id, string $action, array $fields): void
    {
        app(AuditService::class)->workspace($user, $workspace, $entity, $id, $action, $fields);
    }

    public function transaction(User $user, Workspace $workspace, array $data): FinancialTransaction
    {
        return DB::transaction(function () use ($user, $workspace, $data) {
            app(Permissions::class)->authorize($user, $workspace, 'transactions.create');
            $a = $this->account($user, $workspace, (int) $data['account_id'], true);
            $this->repository->lockAccount($a);
            $data['amount'] = Money::normalize($data['amount'], true);
            if ($data['status'] === 'posted') {
                FinancialDates::assertActual($data['date'], $workspace);
            }
            if (! empty($data['category_id'])) {
                abort_unless($this->repository->categoryExists($workspace, $data), 404);
            }
            $attributes = ['workspace_id' => $workspace->id, 'account_id' => $a->id, 'created_by' => $user->id, 'type' => $data['type'], 'status' => $data['status'], 'description' => $data['description'], 'amount' => $data['amount'], 'date' => $data['date'], 'category_id' => $data['category_id'] ?? null, 'idempotency_key' => $data['idempotency_key']];
            $existing = $this->repository->findTransactionByKey($workspace, $data);
            if ($existing) {
                foreach ($attributes as $key => $value) {
                    $actual = $key === 'date' ? $existing->date->format('Y-m-d') : $existing->getAttribute($key);
                    if ((string) $actual !== (string) $value) {
                        throw ValidationException::withMessages(['idempotency_key' => 'Esta operação já foi enviada com outros dados. Recarregue o formulário.']);
                    }
                }

                return $existing;
            }
            $tx = $this->repository->createTransaction($attributes + ['expected_date' => $data['status'] === 'planned' ? $data['date'] : null]);
            $this->audit($user, $workspace->id, 'transaction', $tx->id, 'created', array_keys($attributes));

            return $tx;
        }, 3);
    }

    public function changeStatus(User $user, Workspace $workspace, int $id, string $action, ?string $actualDate = null): void
    {
        DB::transaction(function () use ($user, $workspace, $id, $action, $actualDate) {
            app(Permissions::class)->authorize($user, $workspace, 'transactions.reverse');
            $tx = $this->repository->lockTransaction($workspace, $id);
            $this->account($user, $workspace, $tx->account_id, true);
            abort_unless(in_array($tx->type, ['income', 'expense'], true), 422, 'Esta operação usa seu fluxo específico.');
            abort_if($tx->transfer_id || $tx->reversal_of || $tx->statement_id, 422, 'Esta operação exige seu fluxo específico.');
            if ($action === 'post') {
                if ($tx->status === 'posted') {
                    return;
                } abort_unless($tx->status === 'planned', 422);
                $date = $actualDate ?? now($workspace->timezone)->toDateString();
                FinancialDates::assertActual($date, $workspace);
                $this->repository->postTransaction($tx, $date);
                $this->audit($user, $workspace->id, 'transaction', $tx->id, 'posted', ['status', 'date']);
            } elseif ($action === 'cancel') {
                if ($tx->status === 'cancelled') {
                    return;
                } abort_unless($tx->status === 'planned', 422, 'Movimentos efetivados devem ser estornados.');
                $this->repository->cancelTransaction($tx);
                $this->audit($user, $workspace->id, 'transaction', $tx->id, 'cancelled', ['status']);
            } else {
                abort_unless($tx->status === 'posted', 422);
                if ($this->repository->hasReversal($tx)) {
                    return;
                }
                $reverse = $this->repository->createReversal(['workspace_id' => $workspace->id, 'account_id' => $tx->account_id, 'created_by' => $user->id, 'type' => $tx->type === 'income' ? 'expense' : 'income', 'status' => 'posted', 'description' => 'Estorno do lançamento '.$tx->id, 'amount' => $tx->amount, 'date' => now($workspace->timezone)->toDateString(), 'reversal_of' => $tx->id, 'idempotency_key' => 'reversal:'.$tx->id]);
                $this->audit($user, $workspace->id, 'transaction', $reverse->id, 'reversed', ['reversal_of']);
            }
        }, 3);
    }

    public function transfer(User $user, Workspace $workspace, array $data): void
    {
        DB::transaction(function () use ($user, $workspace, $data) {
            app(Permissions::class)->authorize($user, $workspace, 'transactions.create');
            $from = $this->account($user, $workspace, (int) $data['from_account_id'], true);
            $to = $this->account($user, $workspace, (int) $data['to_account_id'], true);
            abort_if($from->id === $to->id, 422, 'Escolha contas diferentes.');
            abort_if($from->visibility !== $to->visibility || ($from->visibility === 'private' && $from->created_by !== $to->created_by), 422, 'As contas devem ter a mesma privacidade e, quando privadas, o mesmo dono.');
            if ($from->visibility === 'private') {
                $access = fn ($id) => $this->repository->accountAccessSignature($id);
                abort_unless($access($from->id) === $access($to->id), 422, 'As autorizações privadas das duas contas devem ser iguais.');
            }
            $this->repository->lockTransferAccounts($from, $to);
            $amount = Money::normalize($data['amount'], true);
            FinancialDates::assertActual($data['date'], $workspace);
            $existing = $this->repository->findTransferByKey($workspace, $data);
            if ($existing) {
                $legs = $this->repository->transferLegs($existing);
                abort_unless($existing->created_by === $user->id && $legs->count() === 2 && $legs->where('type', 'transfer_out')->first()->account_id === $from->id && $legs->where('type', 'transfer_in')->first()->account_id === $to->id && $legs->first()->amount === $amount && $legs->first()->date->format('Y-m-d') === $data['date'], 422);

                return;
            }
            $id = $this->repository->createTransfer($workspace, $user, $data);
            foreach ([[$from, 'transfer_out'], [$to, 'transfer_in']] as [$account,$type]) {
                $this->repository->createTransferLeg($workspace, $account, $user, $type, $amount, $data, $id);
            }
            $this->audit($user, $workspace->id, 'transfer', $id, 'created', ['from_account_id', 'to_account_id', 'amount', 'date']);
        }, 3);
    }

    public function paginateAccounts(User $user, Workspace $workspace)
    {
        app(Permissions::class)->authorize($user, $workspace, 'accounts.view');

        return $this->repository->paginateVisible($user, $workspace);
    }

    public function writableIds(User $user, Workspace $workspace, iterable $ids)
    {
        app(Permissions::class)->authorize($user, $workspace, 'accounts.view');

        return $this->repository->writableIds($user, $workspace, $ids);
    }

    public function writableAccounts(User $user, Workspace $workspace)
    {
        app(Permissions::class)->authorize($user, $workspace, 'accounts.view');

        return $this->repository->writableAccounts($user, $workspace);
    }

    public function summaryAccounts(User $user, Workspace $workspace, bool $sharedOnly)
    {
        app(Permissions::class)->authorize($user, $workspace, 'accounts.view');

        return $this->repository->summaryAccounts($user, $workspace, $sharedOnly);
    }
}
