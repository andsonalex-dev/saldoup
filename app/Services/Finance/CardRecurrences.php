<?php

namespace App\Services\Finance;

use App\Models\CreditCard;
use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Finance\CardRecurrencesRepository;
use App\Services\Memberships\Permissions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CardRecurrences
{
    public function __construct(private readonly CardRecurrencesRepository $repository) {}

    private function lockCard(User $user, Workspace $workspace, int $id): CreditCard
    {
        app(Permissions::class)->authorize($user, $workspace, 'cards.purchase');
        app(Cards::class)->card($user, $workspace, $id, true);

        return $this->repository->lockCard($workspace, $id);
    }

    public function create(User $user, Workspace $workspace, int $cardId, array $data): void
    {
        DB::transaction(function () use ($user, $workspace, $cardId, $data): void {
            $card = $this->lockCard($user, $workspace, $cardId);
            $amount = Money::normalize($data['amount'], true);
            $months = isset($data['months']) ? (int) $data['months'] : null;
            $attributes = ['card_id' => $cardId, 'created_by' => $user->id, 'description' => $data['description'], 'amount' => $amount, 'starts_on' => $data['date'], 'months' => $months];
            $old = $this->repository->findRecurrenceByKey($workspace, $data);
            if ($old) {
                foreach ($attributes as $key => $value) {
                    abort_unless((string) $old->$key === (string) $value, 422, 'Esta operação já foi enviada com outros dados.');
                }

                return;
            }
            $id = $this->repository->createRecurrence($attributes, $workspace, $data);
            if ($data['date'] <= now($workspace->timezone)->toDateString()) {
                $this->ensureStatement($workspace, $card, $data['date']);
            }
            app(Ledger::class)->audit($user, $workspace->id, 'card_recurrence', $id, 'created', array_keys($attributes));
        }, 3);
    }

    private function occurrence(object $rule, CarbonImmutable $month): ?string
    {
        $start = CarbonImmutable::parse($rule->starts_on);
        $index = ($month->year - $start->year) * 12 + $month->month - $start->month;
        if ($index < 0 || ($rule->months !== null && $index >= $rule->months)) {
            return null;
        }
        $date = $start->addMonthsNoOverflow($index)->toDateString();
        if ($rule->ended_on !== null && $date > substr($rule->ended_on, 0, 10)) {
            return null;
        }

        return $date;
    }

    private function ensureStatement(Workspace $workspace, CreditCard $card, string $date): void
    {
        [$close, $due] = app(CardSchedule::class)->dates($date, $card->closing_day, $card->due_day, $card->due_month_offset, $card->purchase_on_closing_next);
        abort_if($due > '9999-12-31' || $close > '9999-12-31', 422, 'As datas excedem o intervalo suportado.');
        $statement = $this->repository->findStatementByClosingDate($workspace, $card, $close);
        abort_if($statement?->closed_at !== null, 422, 'Esta fatura já foi fechada. Informe a data da próxima cobrança em uma fatura aberta.');
        if (! $statement) {
            $this->repository->createStatement($workspace, $card, $close, $due);
        }
    }

    public function prepare(User $user, Workspace $workspace, int $cardId, string $month): void
    {
        DB::transaction(function () use ($user, $workspace, $cardId, $month): void {
            $card = $this->lockCard($user, $workspace, $cardId);
            abort_if($month > now($workspace->timezone)->format('Y-m'), 422, 'Prepare somente o mês atual ou meses anteriores.');
            $period = CarbonImmutable::createFromFormat('!Y-m', $month);
            $rules = $this->repository->cardRecurrences($workspace, $cardId);
            foreach ($rules as $rule) {
                $date = $this->occurrence($rule, $period);
                if ($date !== null) {
                    [$close] = app(CardSchedule::class)->dates($date, $card->closing_day, $card->due_day, $card->due_month_offset, $card->purchase_on_closing_next);
                    $closed = $this->repository->statementIsClosed($workspace, $cardId, $close);
                    if (! $closed) {
                        $this->ensureStatement($workspace, $card, $date);
                    }
                }
            }
            app(Ledger::class)->audit($user, $workspace->id, 'credit_card', $cardId, 'recurrences_prepared', ['month']);
        }, 3);
    }

    /** No writes: drafts do not affect statements, consumption or cash balances. */
    public function pending(CreditCard $card, object $statement, ?Collection $rules = null, ?Collection $reviewed = null): array
    {
        $rules ??= $this->repository->rulesForCard($card);
        $reviewed ??= $this->repository->reviewsForStatement($card, $statement);
        $handled = $reviewed->mapWithKeys(fn ($row) => [$row->recurrence_id.':'.$row->date => true]);
        $closingMonth = CarbonImmutable::parse($statement->closing_date)->startOfMonth();
        $pending = [];
        foreach ($rules as $rule) {
            foreach ([$closingMonth->subMonth(), $closingMonth] as $month) {
                $date = $this->occurrence($rule, $month);
                if ($date === null || isset($handled[$rule->id.':'.$date])) {
                    continue;
                }
                [$close] = app(CardSchedule::class)->dates($date, $card->closing_day, $card->due_day, $card->due_month_offset, $card->purchase_on_closing_next);
                if ($close === $statement->closing_date) {
                    $pending[$rule->id.':'.$date] = ['recurrence_id' => $rule->id, 'description' => $rule->description, 'amount' => $rule->amount, 'date' => $date];
                }
            }
        }

        return $pending;
    }

    public function close(User $user, Workspace $workspace, int $statementId, array $decisions): void
    {
        DB::transaction(function () use ($user, $workspace, $statementId, $decisions): void {
            $statement = $this->repository->findStatement($workspace, $statementId);
            $card = $this->lockCard($user, $workspace, $statement->card_id);
            $statement = $this->repository->lockStatement($statementId);
            if ($statement->closed_at !== null) {
                return;
            }
            abort_if($statement->closing_date > now($workspace->timezone)->toDateString(), 422, 'Aguarde a data de fechamento para conferir a fatura completa.');
            $pending = $this->pending($card, $statement);
            $expected = array_keys($pending);
            $received = array_keys($decisions);
            sort($expected);
            sort($received);
            if ($expected !== $received) {
                throw ValidationException::withMessages(['reviews' => 'As recorrências mudaram. Recarregue a página e confira todas as cobranças antes de fechar.']);
            }
            foreach ($pending as $key => $charge) {
                $include = filter_var($decisions[$key]['include'], FILTER_VALIDATE_BOOLEAN);
                $amount = $include ? Money::normalize($decisions[$key]['amount'], true) : $charge['amount'];
                $purchaseId = null;
                if ($include) {
                    $idempotencyKey = 'recurring:'.$key;
                    app(Cards::class)->purchase($user, $workspace, $card->id, ['description' => $charge['description'], 'amount' => $amount, 'date' => $charge['date'], 'installments' => 1, 'idempotency_key' => $idempotencyKey]);
                    $purchaseId = $this->repository->purchaseIdByKey($workspace, $idempotencyKey);
                }
                $id = $this->repository->createReview($workspace, $card, $charge, $statementId, $purchaseId, $user, $amount, $include);
                app(Ledger::class)->audit($user, $workspace->id, 'card_recurrence_review', $id, $include ? 'confirmed' : 'skipped', ['amount', 'date', 'status', 'purchase_id']);
            }
            $this->repository->markStatementClosed($statementId, $user);
            app(Ledger::class)->audit($user, $workspace->id, 'card_statement', $statementId, 'closed', ['closed_at', 'closed_by']);
        }, 3);
    }

    public function end(User $user, Workspace $workspace, int $recurrenceId): void
    {
        DB::transaction(function () use ($user, $workspace, $recurrenceId): void {
            $rule = $this->repository->findRecurrence($workspace, $recurrenceId);
            $this->lockCard($user, $workspace, $rule->card_id);
            $rule = $this->repository->lockRecurrence($recurrenceId);
            if ($rule->ended_on === null) {
                // Civil date of the workspace, independent of the UTC audit timestamp.
                $this->repository->markRecurrenceEnded($recurrenceId, $workspace);
                app(Ledger::class)->audit($user, $workspace->id, 'card_recurrence', $recurrenceId, 'ended', ['ended_on']);
            }
        }, 3);
    }
}
