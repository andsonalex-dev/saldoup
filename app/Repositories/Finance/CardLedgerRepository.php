<?php

namespace App\Repositories\Finance;

use App\Models\Account;
use App\Models\CreditCard;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CardLedgerRepository
{
    public function managementGrant(int $id, User $u)
    {
        $authorization = DB::table('card_access')->where('card_id', $id)->where('user_id', $u->id)->where('can_manage', true);
        if (DB::transactionLevel() > 0) {
            $authorization->lockForUpdate();
        }

        return $authorization->first();
    }

    public function visibleTo(User $u, Workspace $w)
    {
        return CreditCard::where('workspace_id', $w->id)->where(function ($q) use ($u) {
            $q->where('visibility', 'shared')->orWhere('created_by', $u->id)->orWhereExists(fn ($q) => $q->selectRaw('1')->from('card_access')->whereColumn('card_access.card_id', 'credit_cards.id')->where('card_access.user_id', $u->id));
        });
    }

    public function lockCard(int $cardId)
    {
        return CreditCard::whereKey($cardId)->lockForUpdate()->firstOrFail();
    }

    public function findPurchaseByKey(Workspace $w, array $data)
    {
        return DB::table('card_purchases')->where('workspace_id', $w->id)->where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
    }

    public function createPurchase(Workspace $w, int $cardId, User $u, array $data, string $total, string $mode)
    {
        return DB::table('card_purchases')->insertGetId(['workspace_id' => $w->id, 'card_id' => $cardId, 'created_by' => $u->id, 'description' => $data['description'], 'amount' => $total, 'amount_mode' => $mode, 'installments' => $data['installments'], 'date' => $data['date'], 'idempotency_key' => $data['idempotency_key'], 'created_at' => now(), 'updated_at' => now()]);
    }

    public function lockStatementByClosingDate(int $cardId, string $close)
    {
        return DB::table('card_statements')->where('card_id', $cardId)->where('closing_date', $close)->lockForUpdate()->first();
    }

    public function createStatement(Workspace $w, int $cardId, string $close, string $due)
    {
        return DB::table('card_statements')->insertGetId(['workspace_id' => $w->id, 'card_id' => $cardId, 'closing_date' => $close, 'due_date' => $due, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function createInstallment(Workspace $w, int $cardId, int $purchase, int $id, int $index, string $part)
    {
        return DB::table('card_installments')->insert(['workspace_id' => $w->id, 'card_id' => $cardId, 'purchase_id' => $purchase, 'statement_id' => $id, 'number' => $index + 1, 'amount' => $part, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function statementInstallments(int $workspace, int $statement, bool $lock)
    {
        return DB::table('card_installments')->where('workspace_id', $workspace)->where('statement_id', $statement)->when($lock, fn ($query) => $query->lockForUpdate())->get();
    }

    public function statementPayments(int $workspace, int $statement, bool $lock)
    {
        return FinancialTransaction::where('workspace_id', $workspace)->where('statement_id', $statement)->where('type', 'card_payment')->where('status', 'posted')->when($lock, fn ($query) => $query->lockForUpdate())->get();
    }

    public function findStatement(Workspace $w, int $statement)
    {
        return DB::table('card_statements')->where('workspace_id', $w->id)->where('id', $statement)->firstOrFail();
    }

    public function lockPaymentCard(CreditCard $card)
    {
        return CreditCard::whereKey($card->id)->lockForUpdate()->firstOrFail();
    }

    public function lockStatement(int $statement)
    {
        return DB::table('card_statements')->where('id', $statement)->lockForUpdate()->first();
    }

    public function lockPaymentAccount(Account $a)
    {
        return Account::whereKey($a->id)->lockForUpdate()->first();
    }

    public function accountAccessSignature(Account $a)
    {
        return DB::table('account_access')->where('account_id', $a->id)->orderBy('user_id')->get(['user_id', 'can_manage'])->toJson();
    }

    public function cardAccessSignature(CreditCard $card)
    {
        return DB::table('card_access')->where('card_id', $card->id)->orderBy('user_id')->get(['user_id', 'can_manage'])->toJson();
    }

    public function findPaymentByKey(Workspace $w, string $key)
    {
        return FinancialTransaction::where('workspace_id', $w->id)->where('idempotency_key', $key)->lockForUpdate()->first();
    }

    public function createPayment(Workspace $w, Account $a, User $u, string $amount, array $data, int $statement, string $key)
    {
        return FinancialTransaction::create(['workspace_id' => $w->id, 'account_id' => $a->id, 'created_by' => $u->id, 'type' => 'card_payment', 'status' => 'posted', 'description' => 'Pagamento de fatura', 'amount' => $amount, 'date' => $data['date'], 'statement_id' => $statement, 'idempotency_key' => $key]);
    }

    public function writableTo(User $user, Workspace $workspace): Builder
    {
        return $this->visibleTo($user, $workspace)->where(function ($query) use ($user): void {
            $query->where('visibility', 'shared')->orWhere('created_by', $user->id)->orWhereExists(function ($query) use ($user): void {
                $query->selectRaw('1')->from('card_access')->whereColumn('card_access.card_id', 'credit_cards.id')->where('user_id', $user->id)->where('can_manage', true);
            });
        });
    }

    public function findVisible(User $user, Workspace $workspace, int $id)
    {
        return $this->visibleTo($user, $workspace)->findOrFail($id);
    }

    public function paginateVisible(User $user, Workspace $workspace)
    {
        return $this->visibleTo($user, $workspace)->orderBy('name')->paginate(20, ['*'], 'cards_page');
    }

    public function visibleCardsByIds(User $user, Workspace $workspace, iterable $ids)
    {
        return $this->visibleTo($user, $workspace)->whereIn('credit_cards.id', $ids)->get()->keyBy('id');
    }

    public function writableIds(User $user, Workspace $workspace, iterable $ids): array
    {
        return $this->writableTo($user, $workspace)->whereIn('credit_cards.id', $ids)->pluck('id')->all();
    }

    public function summaryCardIds(User $user, Workspace $workspace, bool $sharedOnly)
    {
        return $this->visibleTo($user, $workspace)->when($sharedOnly, fn ($query) => $query->where('visibility', 'shared'))->pluck('id');
    }
}
