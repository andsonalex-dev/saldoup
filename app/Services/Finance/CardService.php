<?php

namespace App\Services\Finance;

use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Finance\CardRepository;
use App\Services\Memberships\Permissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CardService
{
    public function __construct(private readonly CardRepository $repository) {}

    public function revoke(User $actor, Workspace $w, int $card, int $user): void
    {
        $ledger = app(Ledger::class);
        $service = app(Cards::class);

        $c = $service->card($actor, $w, $card);
        abort_unless($c->created_by === $actor->id, 403);
        DB::transaction(function () use ($actor, $w, $c, $user, $ledger) {
            $this->repository->revokeAccess($c, $user);
            $ledger->audit($actor, $w->id, 'credit_card', $c->id, 'access_revoked', ['user_id']);
        });
    }

    public function grant(User $actor, Workspace $w, int $card, array $data): void
    {
        $ledger = app(Ledger::class);
        $service = app(Cards::class);

        $c = $service->card($actor, $w, $card);
        abort_unless($c->visibility === 'private' && $c->created_by === $actor->id, 403);
        abort_unless($this->repository->hasActiveMember($w, $data), 404);
        DB::transaction(function () use ($actor, $w, $c, $data, $ledger) {
            $this->repository->grantAccess($c, $data, $w, $actor);
            $ledger->audit($actor, $w->id, 'credit_card', $c->id, 'access_granted', ['user_id', 'can_manage']);
        });
    }

    public function purchase(User $actor, Workspace $w, int $card, array $data): bool
    {
        $service = app(Cards::class);
        $data['installments'] = array_key_exists('is_installment', $data) && ! filter_var($data['is_installment'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : ($data['installments'] ?? 1);
        $data['amount_mode'] = $data['amount_mode'] ?? 'total';
        if (filter_var($data['recurring'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            if (filter_var($data['is_installment'] ?? false, FILTER_VALIDATE_BOOLEAN) || $data['installments'] > 1 || $data['amount_mode'] !== 'total') {
                throw ValidationException::withMessages(['recurring' => 'Recorrência e parcelamento são opções separadas.']);
            }
            $data['months'] = filter_var($data['has_duration'] ?? false, FILTER_VALIDATE_BOOLEAN) ? $data['months'] : null;
            app(CardRecurrences::class)->create($actor, $w, $card, $data);

            return true;
        }
        $service->purchase($actor, $w, $card, $data);

        return false;
    }

    public function store(User $actor, Workspace $w, array $data): void
    {
        $ledger = app(Ledger::class);

        app(Permissions::class)->authorize($actor, $w, 'cards.create');
        $data['credit_limit'] = Money::normalize($data['credit_limit'], true);
        abort_if((int) $data['due_month_offset'] === 0 && (int) $data['due_day'] < (int) $data['closing_day'], 422, 'Vencimento anterior ao fechamento exige o mês seguinte.');
        DB::transaction(function () use ($actor, $w, $data, $ledger) {
            $card = $this->repository->createCard($data, $w, $actor);
            $ledger->audit($actor, $w->id, 'credit_card', $card->id, 'created', array_keys($data));
        });
    }

    public function overview(User $actor, Workspace $w): array
    {
        $service = app(Cards::class);

        $allowed = app(Permissions::class)->snapshot($actor, $w);
        $cards = $service->paginateCards($actor, $w);
        $statements = $this->repository->paginateStatements($w, $service->query($actor, $w));
        $ids = $statements->getCollection()->pluck('id');
        $names = $service->visibleCardsByIds($actor, $w, $statements->getCollection()->pluck('card_id'))->pluck('name', 'id');
        $installments = $this->repository->statementInstallments($w, $ids);
        $totals = $this->repository->statementTotals($w, $ids);
        $paid = $this->repository->statementPayments($w, $ids);
        $today = now($w->timezone)->toDateString();
        $statementCards = $service->visibleCardsByIds($actor, $w, $statements->getCollection()->pluck('card_id'));
        $allCardIds = $cards->getCollection()->pluck('id')->merge($statements->getCollection()->pluck('card_id'))->unique();
        $recurrences = $this->repository->recurrencesForCards($w, $allCardIds);
        $reviews = $this->repository->statementReviews($w, $ids);
        $pending = [];
        foreach ($statements as $s) {
            $pending[$s->id] = $s->closed_at === null ? app(CardRecurrences::class)->pending($statementCards[$s->card_id], $s, $recurrences->get($s->card_id, collect()), $reviews->get($s->id, collect())) : [];
            $s->card_name = $names[$s->card_id];
            $s->total = (string) ($totals[$s->id] ?? '0.00');
            $s->paid = (string) ($paid[$s->id] ?? '0.00');
            $s->remaining = bcsub($s->total, $s->paid, 2);
            $s->status = bccomp($s->remaining, '0', 2) <= 0 ? 'Paga' : ($s->due_date < $today ? 'Vencida' : (bccomp($s->paid, '0', 2) > 0 ? 'Paga parcialmente' : ($s->closed_at !== null ? 'Fechada' : ($s->closing_date <= $today ? 'A conferir' : 'Aberta'))));
            if ($s->closed_at === null && (count($pending[$s->id]) > 0 || bccomp($s->total, '0', 2) === 0)) {
                $s->status = $s->closing_date <= $today ? 'A conferir' : 'Aberta';
            }
        }
        $accounts = app(Permissions::class)->allows($actor, $w, 'accounts.view') ? app(Ledger::class)->writableAccounts($actor, $w) : collect();
        $members = $this->repository->activeMembers($w);
        $writableCardIds = $service->writableIds($actor, $w, $cards->getCollection()->pluck('id')->merge($statements->getCollection()->pluck('card_id')));
        $grants = $this->repository->cardAuthorizations($w, $cards, $actor);

        return compact('cards', 'statements', 'accounts', 'w', 'members', 'grants', 'installments', 'allowed', 'writableCardIds', 'recurrences', 'reviews', 'pending');
    }
}
