<?php

namespace App\Services\Debts;

use App\Models\Debt;
use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Debts\DebtRepository;
use App\Services\Audit\AuditService;
use App\Services\Finance\Cards;
use App\Services\Finance\Ledger;
use App\Services\Finance\Money;
use App\Services\Memberships\Permissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DebtService
{
    public function __construct(private readonly DebtRepository $repository, private readonly Permissions $permissions, private readonly AuditService $audit) {}

    public function overview(User $actor, Workspace $workspace): array
    {
        $this->permissions->authorize($actor, $workspace, 'debts.view');

        return ['workspace' => $workspace, 'debts' => $this->repository->paginate($actor, $workspace), 'allowed' => $this->permissions->snapshot($actor, $workspace), 'today' => now($workspace->timezone)->toDateString()] + $this->sources($actor, $workspace);
    }

    public function detail(User $actor, Workspace $workspace, int $id): array
    {
        $this->permissions->authorize($actor, $workspace, 'debts.view');
        $debt = $this->repository->findVisible($actor, $workspace, $id);
        $sources = $this->sources($actor, $workspace);
        $linkedName = $debt->account_id ? $sources['accounts']->firstWhere('id', $debt->account_id)?->name : ($debt->card_id ? $sources['cards']->firstWhere('id', $debt->card_id)?->name : null);

        return ['workspace' => $workspace, 'debt' => $debt, 'balances' => $this->repository->balances($debt), 'linkedName' => $linkedName, 'allowed' => $this->permissions->snapshot($actor, $workspace), 'today' => now($workspace->timezone)->toDateString()];
    }

    public function create(User $actor, Workspace $workspace, array $data): Debt
    {
        return DB::transaction(function () use ($actor, $workspace, $data): Debt {
            $this->permissions->authorize($actor, $workspace, 'debts.view');
            $this->permissions->authorize($actor, $workspace, 'debts.create');
            $balance = $this->balanceAttributes($workspace, $data);
            $attributes = [
                'workspace_id' => $workspace->id, 'created_by' => $actor->id,
                'name' => $data['name'], 'creditor' => $data['creditor'], 'kind' => $data['kind'],
                'visibility' => filter_var($data['shared'], FILTER_VALIDATE_BOOLEAN) ? 'shared' : 'private',
                'currency' => 'BRL', 'original_amount' => (! isset($data['original_amount']) || $data['original_amount'] === '') ? null : $this->money($data['original_amount'], 'original_amount', true),
                'originated_on' => $data['originated_on'] ?? null,
                'account_id' => empty($data['account_id']) ? null : (int) $data['account_id'],
                'card_id' => empty($data['card_id']) ? null : (int) $data['card_id'],
            ];
            if ($data['kind'] === 'other') {
                $detail = trim($data['kind_detail'] ?? '');
                if ($detail === '') {
                    throw ValidationException::withMessages(['kind_detail' => 'Informe o tipo da dívida ao selecionar Outros.']);
                }
                $attributes['kind_detail'] = $detail;
            }
            if ($attributes['originated_on'] && $attributes['originated_on'] > $balance['as_of']) {
                throw ValidationException::withMessages(['originated_on' => 'A origem não pode ser posterior à data do saldo informado.']);
            }
            $this->validateLink($actor, $workspace, $attributes);
            $hash = hash('sha256', json_encode([$attributes, $balance], JSON_THROW_ON_ERROR));
            $old = $this->repository->findByKey($workspace, $data['idempotency_key']);
            if ($old) {
                $this->assertReplay($old->created_by === $actor->id && hash_equals($old->payload_hash, $hash));

                return $old;
            }
            $debt = $this->repository->create($attributes + ['idempotency_key' => $data['idempotency_key'], 'payload_hash' => $hash]);
            $this->appendBalance($actor, $workspace, $debt, $balance, $data['idempotency_key']);
            $this->audit->workspace($actor, $workspace->id, 'debt', $debt->id, 'created', array_keys($attributes));

            return $debt;
        }, 3);
    }

    public function recordBalance(User $actor, Workspace $workspace, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $workspace, $id, $data): void {
            $this->permissions->authorize($actor, $workspace, 'debts.view');
            $this->permissions->authorize($actor, $workspace, 'debts.update');
            $debt = $this->repository->findVisible($actor, $workspace, $id, true);
            $balance = $this->balanceAttributes($workspace, $data);
            if ($debt->originated_on && $balance['as_of'] < $debt->originated_on->toDateString()) {
                throw ValidationException::withMessages(['as_of' => 'A data do saldo não pode ser anterior à origem da dívida.']);
            }
            $this->appendBalance($actor, $workspace, $debt, $balance, $data['idempotency_key']);
        }, 3);
    }

    private function appendBalance(User $actor, Workspace $workspace, Debt $debt, array $balance, string $key): void
    {
        $attributes = ['workspace_id' => $workspace->id, 'debt_id' => $debt->id, 'created_by' => $actor->id] + $balance;
        $hash = hash('sha256', json_encode($attributes, JSON_THROW_ON_ERROR));
        $old = $this->repository->findBalanceByKey($workspace, $key);
        if ($old) {
            $this->assertReplay(hash_equals($old->payload_hash, $hash));

            return;
        }
        $snapshot = $this->repository->createBalance($attributes + ['idempotency_key' => $key, 'payload_hash' => $hash]);
        $this->audit->workspace($actor, $workspace->id, 'debt_balance', $snapshot->id, 'created', ['debt_id', 'amount', 'as_of', 'source', 'is_overdue']);
    }

    private function balanceAttributes(Workspace $workspace, array $data): array
    {
        if ($data['as_of'] > now($workspace->timezone)->toDateString()) {
            throw ValidationException::withMessages(['as_of' => 'Informe uma data atual ou passada para o saldo.']);
        }

        return ['amount' => $this->money($data['amount'], 'amount'), 'as_of' => $data['as_of'], 'source' => $data['source'], 'is_overdue' => filter_var($data['is_overdue'], FILTER_VALIDATE_BOOLEAN)];
    }

    private function money(string $value, string $field, bool $positive = false): string
    {
        try {
            $amount = Money::normalize($value, $positive);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([$field => $exception->errors()['amount']]);
        }
        if (bccomp($amount, '0', 2) < 0) {
            throw ValidationException::withMessages([$field => 'Informe um valor maior ou igual a zero.']);
        }

        return $amount;
    }

    private function validateLink(User $actor, Workspace $workspace, array $attributes): void
    {
        if ($attributes['account_id'] && $attributes['card_id']) {
            throw ValidationException::withMessages(['card_id' => 'Vincule somente uma conta ou um cartão.']);
        }
        foreach (['account_id' => Ledger::class, 'card_id' => Cards::class] as $field => $service) {
            if (! $attributes[$field]) {
                continue;
            }
            $linked = $field === 'account_id' ? app($service)->account($actor, $workspace, $attributes[$field]) : app($service)->card($actor, $workspace, $attributes[$field]);
            if ($attributes['visibility'] === 'shared' && $linked->visibility !== 'shared') {
                throw ValidationException::withMessages([$field => 'Uma dívida familiar não pode vincular um recurso privado.']);
            }
        }
    }

    private function sources(User $actor, Workspace $workspace): array
    {
        return [
            'accounts' => $this->permissions->allows($actor, $workspace, 'accounts.view') ? $this->repository->sourceOptions(app(Ledger::class)->accounts($actor, $workspace)) : collect(),
            'cards' => $this->permissions->allows($actor, $workspace, 'cards.view') ? $this->repository->sourceOptions(app(Cards::class)->query($actor, $workspace)) : collect(),
        ];
    }

    private function assertReplay(bool $matches): void
    {
        if (! $matches) {
            throw ValidationException::withMessages(['idempotency_key' => 'Esta operação já foi enviada com outros dados. Recarregue o formulário.']);
        }
    }
}
