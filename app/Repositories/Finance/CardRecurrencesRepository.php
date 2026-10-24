<?php

namespace App\Repositories\Finance;

use App\Models\CreditCard;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class CardRecurrencesRepository
{
    public function lockCard(Workspace $workspace, int $id)
    {
        return CreditCard::where('workspace_id', $workspace->id)->lockForUpdate()->findOrFail($id);
    }

    public function findRecurrenceByKey(Workspace $workspace, array $data)
    {
        return DB::table('card_recurrences')->where('workspace_id', $workspace->id)->where('idempotency_key', $data['idempotency_key'])->first();
    }

    public function createRecurrence(array $attributes, Workspace $workspace, array $data)
    {
        return DB::table('card_recurrences')->insertGetId($attributes + ['workspace_id' => $workspace->id, 'idempotency_key' => $data['idempotency_key'], 'created_at' => now(), 'updated_at' => now()]);
    }

    public function findStatementByClosingDate(Workspace $workspace, CreditCard $card, string $close)
    {
        return DB::table('card_statements')->where('workspace_id', $workspace->id)->where('card_id', $card->id)->where('closing_date', $close)->first();
    }

    public function createStatement(Workspace $workspace, CreditCard $card, string $close, string $due)
    {
        return DB::table('card_statements')->insert(['workspace_id' => $workspace->id, 'card_id' => $card->id, 'closing_date' => $close, 'due_date' => $due, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function cardRecurrences(Workspace $workspace, int $cardId)
    {
        return DB::table('card_recurrences')->where('workspace_id', $workspace->id)->where('card_id', $cardId)->get();
    }

    public function statementIsClosed(Workspace $workspace, int $cardId, string $close)
    {
        return DB::table('card_statements')->where('workspace_id', $workspace->id)->where('card_id', $cardId)->where('closing_date', $close)->whereNotNull('closed_at')->exists();
    }

    public function rulesForCard(CreditCard $card)
    {
        return DB::table('card_recurrences')->where('workspace_id', $card->workspace_id)->where('card_id', $card->id)->get();
    }

    public function reviewsForStatement(CreditCard $card, object $statement)
    {
        return DB::table('card_recurrence_reviews')->where('workspace_id', $card->workspace_id)->where('statement_id', $statement->id)->get();
    }

    public function findStatement(Workspace $workspace, int $statementId)
    {
        return DB::table('card_statements')->where('workspace_id', $workspace->id)->where('id', $statementId)->firstOrFail();
    }

    public function lockStatement(int $statementId)
    {
        return DB::table('card_statements')->where('id', $statementId)->lockForUpdate()->first();
    }

    public function purchaseIdByKey(Workspace $workspace, string $idempotencyKey)
    {
        return DB::table('card_purchases')->where('workspace_id', $workspace->id)->where('idempotency_key', $idempotencyKey)->value('id');
    }

    public function createReview(Workspace $workspace, CreditCard $card, array $charge, int $statementId, ?int $purchaseId, User $user, string $amount, bool $include)
    {
        return DB::table('card_recurrence_reviews')->insertGetId(['workspace_id' => $workspace->id, 'card_id' => $card->id, 'recurrence_id' => $charge['recurrence_id'], 'statement_id' => $statementId, 'purchase_id' => $purchaseId, 'reviewed_by' => $user->id, 'date' => $charge['date'], 'amount' => $amount, 'status' => $include ? 'confirmed' : 'skipped', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function markStatementClosed(int $statementId, User $user)
    {
        return DB::table('card_statements')->where('id', $statementId)->update(['closed_at' => now(), 'closed_by' => $user->id, 'updated_at' => now()]);
    }

    public function findRecurrence(Workspace $workspace, int $recurrenceId)
    {
        return DB::table('card_recurrences')->where('workspace_id', $workspace->id)->where('id', $recurrenceId)->firstOrFail();
    }

    public function lockRecurrence(int $recurrenceId)
    {
        return DB::table('card_recurrences')->where('id', $recurrenceId)->lockForUpdate()->first();
    }

    public function markRecurrenceEnded(int $recurrenceId, Workspace $workspace)
    {
        return DB::table('card_recurrences')->where('id', $recurrenceId)->update(['ended_on' => now($workspace->timezone)->toDateString(), 'updated_at' => now()]);
    }
}
