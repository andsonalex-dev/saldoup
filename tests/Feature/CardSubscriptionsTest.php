<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CreditCard;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Finance\CardRecurrences;
use App\Services\Finance\Cards;
use App\Services\Memberships\WorkspaceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CardSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Workspace $workspace;

    private CreditCard $card;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-10-14 12:00:00 UTC'));
        $this->user = User::factory()->create();
        $this->workspace = app(WorkspaceService::class)->create($this->user, ['name' => 'Pessoal', 'timezone' => 'America/Sao_Paulo']);
        $this->card = CreditCard::create(['workspace_id' => $this->workspace->id, 'created_by' => $this->user->id, 'name' => 'Banco', 'visibility' => 'shared', 'credit_limit' => '5000.00', 'closing_day' => 10, 'due_day' => 5, 'due_month_offset' => 1, 'purchase_on_closing_next' => false]);
        $this->actingAs($this->user)->withSession(['active_workspace_id' => $this->workspace->id]);
    }

    private function data(array $extra = []): array
    {
        return $extra + ['description' => 'Assinatura', 'amount' => '50.00', 'date' => '2026-10-10', 'installments' => 1, 'idempotency_key' => (string) Str::uuid()];
    }

    private function rule(array $extra = []): object
    {
        $this->post(route('cards.purchase', $this->card), $this->data($extra + ['recurring' => 1]))->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('card_recurrences')->orderByDesc('id')->first();
    }

    public function test_keep_installment_amount_registers_remaining_total_exactly_and_retries_safely(): void
    {
        $data = $this->data(['amount' => '500,00', 'installments' => 2, 'amount_mode' => 'per_installment']);
        $this->post(route('cards.purchase', $this->card), $data)->assertRedirect();
        $this->post(route('cards.purchase', $this->card), $data)->assertRedirect();
        $this->assertDatabaseCount('card_purchases', 1);
        $this->assertDatabaseHas('card_purchases', ['amount' => '1000.00', 'amount_mode' => 'per_installment']);
        $this->assertSame(['500.00', '500.00'], DB::table('card_installments')->orderBy('number')->pluck('amount')->all());
        $this->assertDatabaseCount('transactions', 0);
        $this->post(route('cards.purchase', $this->card), array_replace($data, ['amount_mode' => 'total', 'amount' => '1000.00']))->assertUnprocessable();
        $this->post(route('cards.purchase', $this->card), $this->data(['amount' => '9999999999999.99', 'installments' => 2, 'amount_mode' => 'per_installment']))->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('card_purchases', 1);
    }

    public function test_recurring_and_installments_are_exclusive_and_duration_requires_valid_month_count(): void
    {
        $this->post(route('cards.purchase', $this->card), $this->data(['recurring' => 1, 'is_installment' => 1, 'installments' => 2]))->assertSessionHasErrors('recurring');
        $this->post(route('cards.purchase', $this->card), $this->data(['recurring' => 1, 'has_duration' => 1]))->assertSessionHasErrors('months');
        $this->post(route('cards.purchase', $this->card), $this->data(['recurring' => 1, 'has_duration' => 1, 'months' => 121]))->assertSessionHasErrors('months');
        $this->assertDatabaseCount('card_recurrences', 0);
        $this->assertDatabaseCount('card_purchases', 0);
    }

    public function test_recurrences_are_drafts_until_close_with_edited_and_skipped_charges_and_audit(): void
    {
        $first = $this->rule();
        $second = $this->rule(['description' => 'Cancelar neste mês']);
        $statement = DB::table('card_statements')->sole();
        $this->assertDatabaseCount('card_purchases', 0);
        $this->assertDatabaseCount('card_installments', 0);
        $this->assertSame('0.00', app(Cards::class)->totals($this->workspace->id, $statement->id)['total']);
        $this->get(route('cards.index'))->assertOk()->assertSee('Conferir e fechar fatura')->assertSee('2 cobrança(s)')
            ->assertViewHas('statements', fn ($statements) => $statements->first()->status === 'A conferir');
        $body = ['confirm_review' => 1, 'reviews' => [
            $first->id.':2026-10-10' => ['include' => 1, 'amount' => '59,90'],
            $second->id.':2026-10-10' => ['include' => 0, 'amount' => '50.00'],
        ]];
        $this->post(route('cards.close', $statement->id), $body)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('cards.close', $statement->id), $body)->assertRedirect();
        $this->assertDatabaseCount('card_purchases', 1);
        $this->assertDatabaseCount('card_recurrence_reviews', 2);
        $this->assertDatabaseHas('card_recurrence_reviews', ['recurrence_id' => $first->id, 'status' => 'confirmed', 'amount' => '59.90']);
        $this->assertDatabaseHas('card_recurrence_reviews', ['recurrence_id' => $second->id, 'status' => 'skipped', 'purchase_id' => null]);
        $this->assertSame('59.90', app(Cards::class)->totals($this->workspace->id, $statement->id)['total']);
        $this->assertNotNull(DB::table('card_statements')->find($statement->id)->closed_at);
        $this->assertSame('50.00', DB::table('card_recurrences')->find($first->id)->amount);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'card_statement', 'entity_id' => $statement->id, 'action' => 'closed', 'actor_id' => $this->user->id]);
        $this->assertDatabaseCount('transactions', 0);
        $this->get(route('cards.index'))->assertOk()->assertSee('Fatura conferida e fechada');
        $this->post(route('cards.purchase', $this->card), $this->data())->assertUnprocessable();
        $this->assertDatabaseCount('card_purchases', 1);
    }

    public function test_manual_close_requires_date_confirmation_and_complete_current_review(): void
    {
        $rule = $this->rule();
        $statement = DB::table('card_statements')->sole();
        $this->post(route('cards.close', $statement->id), [])->assertSessionHasErrors('confirm_review');
        $this->post(route('cards.close', $statement->id), ['confirm_review' => 1])->assertSessionHasErrors('reviews');
        $this->assertNull(DB::table('card_statements')->find($statement->id)->closed_at);
        $this->travelTo(CarbonImmutable::parse('2026-10-09 12:00:00 UTC'));
        $this->post(route('cards.close', $statement->id), ['confirm_review' => 1, 'reviews' => [$rule->id.':2026-10-10' => ['include' => 1, 'amount' => '50.00']]])->assertUnprocessable();
        $this->assertDatabaseCount('card_purchases', 0);
    }

    public function test_duration_limits_month_by_month_preparation_and_no_future_batch_is_created(): void
    {
        $rule = $this->rule(['has_duration' => 1, 'months' => 2]);
        $this->assertDatabaseCount('card_statements', 1);
        $this->post(route('cards.recurrences.prepare', $this->card), ['month' => '2026-11'])->assertUnprocessable();
        $this->travelTo(CarbonImmutable::parse('2026-11-14 12:00:00 UTC'));
        $this->post(route('cards.recurrences.prepare', $this->card), ['month' => '2026-11'])->assertRedirect();
        $this->post(route('cards.recurrences.prepare', $this->card), ['month' => '2026-11'])->assertRedirect();
        $this->assertDatabaseCount('card_statements', 2);
        $statement = DB::table('card_statements')->where('closing_date', '2026-11-10')->sole();
        $this->assertCount(1, app(CardRecurrences::class)->pending($this->card, $statement));
        $this->travelTo(CarbonImmutable::parse('2026-12-14 12:00:00 UTC'));
        $this->post(route('cards.recurrences.prepare', $this->card), ['month' => '2026-12'])->assertRedirect();
        $this->assertDatabaseCount('card_statements', 2);
        $this->assertDatabaseCount('card_purchases', 0);
    }

    public function test_short_months_preserve_original_day_and_can_put_two_occurrences_in_same_statement(): void
    {
        $this->card->update(['closing_day' => 30]);
        $this->travelTo(CarbonImmutable::parse('2027-01-31 12:00:00 UTC'));
        $rule = $this->rule(['date' => '2027-01-31']);
        $statement = DB::table('card_statements')->sole();
        $pending = app(CardRecurrences::class)->pending($this->card, $statement);
        $this->assertSame(['2027-01-31', '2027-02-28'], array_column($pending, 'date'));
        $this->travelTo(CarbonImmutable::parse('2027-03-31 12:00:00 UTC'));
        $this->post(route('cards.recurrences.prepare', $this->card), ['month' => '2027-03'])->assertRedirect();
        $marchChargeStatement = DB::table('card_statements')->where('closing_date', '2027-04-30')->sole();
        $this->assertContains('2027-03-31', array_column(app(CardRecurrences::class)->pending($this->card, $marchChargeStatement), 'date'));
    }

    public function test_read_only_grants_foreign_workspaces_and_revoked_members_cannot_manage_recurrences_or_close(): void
    {
        $rule = $this->rule();
        $statement = DB::table('card_statements')->sole();
        $this->card->update(['visibility' => 'private']);
        $reader = User::factory()->create();
        $this->workspace->memberships()->create(['user_id' => $reader->id, 'role' => 'member', 'status' => 'active', 'permissions' => ['cards.view', 'cards.purchase']]);
        DB::table('card_access')->insert(['workspace_id' => $this->workspace->id, 'card_id' => $this->card->id, 'user_id' => $reader->id, 'granted_by' => $this->user->id, 'can_manage' => false]);
        $this->actingAs($reader)->post(route('cards.close', $statement->id), ['confirm_review' => 1])->assertForbidden();
        $this->post(route('cards.recurrences.end', $rule->id))->assertForbidden();
        $this->post(route('cards.recurrences.prepare', $this->card), ['month' => '2026-10'])->assertForbidden();
        $this->post(route('cards.purchase', $this->card), $this->data(['recurring' => 1]))->assertForbidden();
        $foreign = app(WorkspaceService::class)->create($reader, ['name' => 'Outro', 'timezone' => 'UTC']);
        $this->withSession(['active_workspace_id' => $foreign->id])->post(route('cards.close', $statement->id), ['confirm_review' => 1])->assertNotFound();
        $this->post(route('cards.recurrences.end', $rule->id))->assertNotFound();
        $this->workspace->memberships()->where('user_id', $reader->id)->update(['status' => 'inactive']);
        $this->withSession(['active_workspace_id' => $this->workspace->id])->post(route('cards.recurrences.prepare', $this->card), ['month' => '2026-10'])->assertStatus(409);
        $this->assertNull(DB::table('card_statements')->find($statement->id)->closed_at);
    }

    public function test_closing_rolls_back_all_charges_if_audit_fails(): void
    {
        $rule = $this->rule();
        $statement = DB::table('card_statements')->sole();
        AuditLog::creating(function ($log): void {
            if ($log->action === 'closed') {
                throw new \RuntimeException('Falha simulada no fechamento');
            }
        });
        try {
            app(CardRecurrences::class)->close($this->user, $this->workspace, $statement->id, [$rule->id.':2026-10-10' => ['include' => 1, 'amount' => '50.00']]);
            $this->fail('Era esperado rollback.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Falha simulada no fechamento', $e->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertDatabaseCount('card_purchases', 0);
        $this->assertDatabaseCount('card_recurrence_reviews', 0);
        $this->assertNull(DB::table('card_statements')->find($statement->id)->closed_at);
    }

    public function test_ending_indefinite_recurrence_preserves_past_reviews_and_stops_next_month(): void
    {
        $rule = $this->rule();
        $data = $this->data(['idempotency_key' => $rule->idempotency_key, 'recurring' => 1]);
        $this->post(route('cards.purchase', $this->card), $data)->assertRedirect();
        $this->assertDatabaseCount('card_recurrences', 1);
        $this->post(route('cards.recurrences.end', $rule->id))->assertRedirect();
        $this->assertNotNull(DB::table('card_recurrences')->find($rule->id)->ended_on);
        $this->travelTo(CarbonImmutable::parse('2026-11-14 12:00:00 UTC'));
        $this->post(route('cards.recurrences.prepare', $this->card), ['month' => '2026-11'])->assertRedirect();
        $this->assertDatabaseCount('card_statements', 1);
    }
}
