<?php

namespace App\Services\Finance;

use App\Models\CreditCard;
use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Finance\CardLedgerRepository;
use App\Services\Memberships\Permissions;
use Illuminate\Support\Facades\DB;

class Cards
{
    public function __construct(private readonly CardLedgerRepository $repository) {}

    public function writable(User $user, Workspace $workspace)
    {
        app(Permissions::class)->authorize($user, $workspace, 'cards.view');

        return $this->repository->writableTo($user, $workspace);
    }

    public function query(User $u, Workspace $w)
    {
        app(Permissions::class)->authorize($u, $w, 'cards.view');

        return $this->repository->visibleTo($u, $w);
    }

    public function card(User $u, Workspace $w, int $id, bool $write = false): CreditCard
    {
        app(Permissions::class)->authorize($u, $w, 'cards.view');
        $c = $this->repository->findVisible($u, $w, $id);
        if ($write && $c->visibility === 'private' && $c->created_by !== $u->id) {
            abort_unless($this->repository->managementGrant($id, $u), 403);
        }

        return $c;
    }

    public function purchase(User $u, Workspace $w, int $cardId, array $data): void
    {
        DB::transaction(function () use ($u, $w, $cardId, $data) {
            app(Permissions::class)->authorize($u, $w, 'cards.purchase');
            $card = $this->card($u, $w, $cardId, true);
            $this->repository->lockCard($cardId);
            $amount = Money::normalize($data['amount'], true);
            $mode = $data['amount_mode'] ?? 'total';
            abort_unless(in_array($mode, ['total', 'per_installment'], true), 422);
            abort_unless((int) $data['installments'] >= 1 && (int) $data['installments'] <= 120, 422);
            $parts = app(CardSchedule::class)->installments($amount, (int) $data['installments'], $mode === 'per_installment');
            $total = $mode === 'per_installment' ? Money::normalize(bcmul($amount, (string) $data['installments'], 2), true) : $amount;
            FinancialDates::assertActual($data['date'], $w);
            $old = $this->repository->findPurchaseByKey($w, $data);
            if ($old) {
                abort_unless($old->created_by === $u->id && $old->card_id === $cardId && $old->amount === $total && $old->amount_mode === $mode && $old->installments === (int) $data['installments'] && $old->date === $data['date'] && $old->description === $data['description'], 422);

                return;
            }
            $purchase = $this->repository->createPurchase($w, $cardId, $u, $data, $total, $mode);
            $schedule = app(CardSchedule::class);
            foreach ($parts as $index => $part) {
                [$close,$due] = $schedule->dates($data['date'], $card->closing_day, $card->due_day, $card->due_month_offset, $card->purchase_on_closing_next, $index);
                abort_if($close > '9999-12-31' || $due > '9999-12-31', 422, 'As datas da fatura excedem o intervalo suportado.');
                $statement = $this->repository->lockStatementByClosingDate($cardId, $close);
                abort_if($statement?->closed_at !== null, 422, 'Esta fatura já foi conferida e fechada.');
                $id = $statement?->id ?? $this->repository->createStatement($w, $cardId, $close, $due);
                $this->repository->createInstallment($w, $cardId, $purchase, $id, $index, $part);
            }
            app(Ledger::class)->audit($u, $w->id, 'card_purchase', $purchase, 'created', ['amount', 'amount_mode', 'installments', 'date', 'card_id']);
        }, 3);
    }

    public function totals(int $workspace, int $statement, bool $lock = false): array
    {
        $parts = $this->repository->statementInstallments($workspace, $statement, $lock);
        $payments = $this->repository->statementPayments($workspace, $statement, $lock);
        $total = '0.00';
        $paid = '0.00';
        foreach ($parts as $part) {
            $total = bcadd($total, $part->amount, 2);
        }foreach ($payments as $payment) {
            $paid = bcadd($paid, $payment->amount, 2);
        }

        return ['total' => $total, 'paid' => $paid, 'remaining' => bcsub($total, $paid, 2)];
    }

    public function pay(User $u, Workspace $w, int $statement, array $data): void
    {
        DB::transaction(function () use ($u, $w, $statement, $data) {
            app(Permissions::class)->authorize($u, $w, 'cards.pay');
            $s = $this->repository->findStatement($w, $statement);
            $card = $this->card($u, $w, $s->card_id, true);
            $this->repository->lockPaymentCard($card);
            $this->repository->lockStatement($statement);
            app(Permissions::class)->authorize($u, $w, 'transactions.create');
            $a = app(Ledger::class)->account($u, $w, (int) $data['account_id'], true);
            $this->repository->lockPaymentAccount($a);
            abort_unless($a->visibility === $card->visibility && ($a->visibility === 'shared' || $a->created_by === $card->created_by), 422, 'Cartão e conta devem ter privacidade compatível.');
            if ($a->visibility === 'private') {
                $accountAccess = $this->repository->accountAccessSignature($a);
                $cardAccess = $this->repository->cardAccessSignature($card);
                abort_unless($accountAccess === $cardAccess, 422, 'As autorizações privadas da conta e do cartão devem ser iguais.');
            }
            $amount = Money::normalize($data['amount'], true);
            FinancialDates::assertActual($data['date'], $w);
            $key = 'card:payment:'.$data['idempotency_key'];
            $old = $this->repository->findPaymentByKey($w, $key);
            if ($old) {
                abort_unless($old->created_by === $u->id && $old->statement_id === $statement && $old->amount === $amount && $old->account_id === $a->id && $old->date->format('Y-m-d') === $data['date'], 422);

                return;
            }
            abort_if(bccomp($amount, $this->totals($w->id, $statement, true)['remaining'], 2) > 0, 422, 'O pagamento não pode exceder o saldo da fatura.');
            $tx = $this->repository->createPayment($w, $a, $u, $amount, $data, $statement, $key);
            app(Ledger::class)->audit($u, $w->id, 'transaction', $tx->id, 'card_payment', ['amount', 'statement_id', 'account_id', 'date']);
        }, 3);
    }

    public function paginateCards(User $user, Workspace $workspace)
    {
        app(Permissions::class)->authorize($user, $workspace, 'cards.view');

        return $this->repository->paginateVisible($user, $workspace);
    }

    public function visibleCardsByIds(User $user, Workspace $workspace, iterable $ids)
    {
        app(Permissions::class)->authorize($user, $workspace, 'cards.view');

        return $this->repository->visibleCardsByIds($user, $workspace, $ids);
    }

    public function writableIds(User $user, Workspace $workspace, iterable $ids)
    {
        app(Permissions::class)->authorize($user, $workspace, 'cards.view');

        return $this->repository->writableIds($user, $workspace, $ids);
    }

    public function summaryCardIds(User $user, Workspace $workspace, bool $sharedOnly)
    {
        app(Permissions::class)->authorize($user, $workspace, 'cards.view');

        return $this->repository->summaryCardIds($user, $workspace, $sharedOnly);
    }
}
