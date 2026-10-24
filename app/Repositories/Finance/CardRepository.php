<?php

namespace App\Repositories\Finance;

use App\Models\CreditCard;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CardRepository
{
    public function revokeAccess(CreditCard $c, int $user)
    {
        return DB::table('card_access')->where('card_id', $c->id)->where('user_id', $user)->delete();
    }

    public function hasActiveMember(Workspace $w, array $data)
    {
        return $w->memberships()->where('status', 'active')->where('user_id', $data['user_id'])->exists();
    }

    public function grantAccess(CreditCard $c, array $data, Workspace $w, User $actor)
    {
        return DB::table('card_access')->updateOrInsert(['card_id' => $c->id, 'user_id' => $data['user_id']], ['workspace_id' => $w->id, 'can_manage' => $data['can_manage'], 'granted_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function createCard(array $data, Workspace $w, User $actor)
    {
        return CreditCard::create($data + ['workspace_id' => $w->id, 'created_by' => $actor->id]);
    }

    public function paginateStatements(Workspace $w, Builder $visibleCards)
    {
        return DB::table('card_statements')->where('workspace_id', $w->id)->whereIn('card_id', $visibleCards->select('credit_cards.id'))->orderBy('due_date')->paginate(20, ['*'], 'statements_page');
    }

    public function statementInstallments(Workspace $w, iterable $ids)
    {
        return DB::table('card_installments as i')->join('card_purchases as p', 'p.id', '=', 'i.purchase_id')
            ->where('i.workspace_id', $w->id)->whereIn('i.statement_id', $ids)->orderBy('p.date')->orderBy('i.number')
            ->get(['i.statement_id', 'i.number', 'i.amount', 'p.description', 'p.installments', 'p.date'])->groupBy('statement_id');
    }

    public function statementTotals(Workspace $w, iterable $ids)
    {
        return DB::table('card_installments')->where('workspace_id', $w->id)->whereIn('statement_id', $ids)->groupBy('statement_id')->selectRaw('statement_id, SUM(amount) AS total')->pluck('total', 'statement_id');
    }

    public function statementPayments(Workspace $w, iterable $ids)
    {
        return FinancialTransaction::where('workspace_id', $w->id)->whereIn('statement_id', $ids)->where('status', 'posted')->where('type', 'card_payment')->groupBy('statement_id')->selectRaw('statement_id, SUM(amount) AS total')->pluck('total', 'statement_id');
    }

    public function recurrencesForCards(Workspace $w, iterable $allCardIds)
    {
        return DB::table('card_recurrences')->where('workspace_id', $w->id)->whereIn('card_id', $allCardIds)->orderBy('description')->get()->groupBy('card_id');
    }

    public function statementReviews(Workspace $w, iterable $ids)
    {
        return DB::table('card_recurrence_reviews')->where('workspace_id', $w->id)->whereIn('statement_id', $ids)->get()->groupBy('statement_id');
    }

    public function activeMembers(Workspace $w)
    {
        return $w->memberships()->where('status', 'active')->with('user')->get();
    }

    public function cardAuthorizations(Workspace $w, LengthAwarePaginator $cards, User $actor)
    {
        return DB::table('card_access')->where('card_access.workspace_id', $w->id)->whereIn('card_id', $cards->getCollection()->where('created_by', $actor->id)->pluck('id'))->join('users', 'users.id', '=', 'card_access.user_id')->get(['card_access.card_id', 'users.name', 'users.id'])->groupBy('card_id');
    }
}
