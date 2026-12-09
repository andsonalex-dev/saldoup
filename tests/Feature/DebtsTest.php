<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CreditCard;
use App\Models\Debt;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Debts\DebtService;
use App\Services\Finance\Ledger;
use App\Services\Memberships\WorkspaceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class DebtsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-10-24 12:00:00 UTC'));
        $this->owner = User::factory()->create();
        $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Família', 'timezone' => 'America/Sao_Paulo']);
        $this->asUser($this->owner);
    }

    private function asUser(User $user): static
    {
        return $this->actingAs($user)->withSession(['active_workspace_id' => $this->workspace->id]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['name' => 'Crédito pessoal', 'creditor' => 'Instituição informada', 'kind' => 'bank_loan', 'shared' => '0', 'amount' => '1234.56', 'as_of' => '2026-10-24', 'source' => 'Aplicativo do credor', 'is_overdue' => '0', 'idempotency_key' => (string) Str::uuid()];
    }

    private function member(array $permissions, string $role = 'member'): User
    {
        $user = User::factory()->create();
        $this->workspace->memberships()->create(['user_id' => $user->id, 'role' => $role, 'permissions' => $permissions, 'status' => 'active']);

        return $user;
    }

    public function test_create_unknown_principal_is_idempotent_and_does_not_create_cash_or_card_movements(): void
    {
        $data = $this->payload(['kind' => 'payroll_loan', 'is_overdue' => '1', 'workspace_id' => 999, 'created_by' => 999]);
        $this->post(route('debts.store'), $data)->assertRedirect();
        $debt = Debt::firstOrFail();
        $this->assertNull($debt->original_amount);
        $this->assertSame($this->owner->id, $debt->created_by);
        $this->assertSame($this->workspace->id, $debt->workspace_id);
        $this->assertSame('private', $debt->visibility);
        $this->assertSame('1234.56', $debt->latestBalance->amount);
        $this->assertTrue($debt->latestBalance->is_overdue);
        $this->post(route('debts.store'), $data)->assertRedirect(route('debts.show', $debt));
        $this->assertDatabaseCount('debts', 1);
        $this->assertDatabaseCount('debt_balances', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('card_purchases', 0);
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('Não informado')->assertSee('Consignado')->assertSee('Em atraso')->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('debts.index'))->assertOk()->assertSee('1234,56');
        $this->assertSame(2, AuditLog::whereIn('entity_type', ['debt', 'debt_balance'])->count());
    }

    public function test_custom_debt_type_accepts_informal_creditors_without_an_account_or_card(): void
    {
        $data = $this->payload(['kind' => 'other', 'kind_detail' => 'Empréstimo de amigo', 'creditor' => 'Pessoa conhecida']);
        $this->post(route('debts.store'), $data)->assertRedirect();
        $debt = Debt::firstOrFail();
        $this->assertSame('Empréstimo de amigo', $debt->kind_detail);
        $this->assertNull($debt->account_id);
        $this->assertNull($debt->card_id);
        $this->post(route('debts.store'), $data)->assertRedirect(route('debts.show', $debt));
        $this->assertDatabaseCount('debts', 1);
        $this->assertDatabaseCount('debt_balances', 1);
        $this->post(route('debts.store'), array_replace($data, ['kind_detail' => 'Empréstimo de parente']))->assertSessionHasErrors('idempotency_key');
        $this->get(route('debts.index'))->assertOk()->assertSee('Outros — Empréstimo de amigo');
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('Outros — Empréstimo de amigo')->assertSee('Sem vínculo cadastrado');
        $event = AuditLog::where('entity_type', 'debt')->firstOrFail();
        $this->assertContains('kind_detail', $event->changed_fields);
        $this->assertStringNotContainsString('Empréstimo de amigo', json_encode($event->context));
    }

    public function test_custom_type_is_required_only_for_others_and_is_escaped_on_output(): void
    {
        foreach ([null, '', '   ', str_repeat('a', 101)] as $detail) {
            $this->post(route('debts.store'), $this->payload(['kind' => 'other', 'kind_detail' => $detail]))->assertSessionHasErrors('kind_detail');
        }
        $this->post(route('debts.store'), $this->payload(['kind_detail' => 'Não deve persistir']))->assertRedirect();
        $this->assertNull(Debt::firstOrFail()->kind_detail);
        $this->post(route('debts.store'), $this->payload(['kind' => 'other', 'kind_detail' => '<script>alert(2)</script>']))->assertRedirect();
        $custom = Debt::where('kind', 'other')->firstOrFail();
        foreach ([route('debts.index'), route('debts.show', $custom)] as $route) {
            $this->get($route)->assertOk()->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)->assertDontSee('<script>alert(2)</script>', false);
        }
    }

    public function test_legacy_other_debt_without_custom_type_remains_readable(): void
    {
        $this->post(route('debts.store'), $this->payload())->assertRedirect();
        $debt = Debt::firstOrFail();
        $debt->update(['kind' => 'other']);
        $this->assertNull($debt->kind_detail);
        $this->assertSame('Outros', $debt->kindLabel());
        $this->get(route('debts.index'))->assertOk()->assertSee('Outros');
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('Outros');
    }

    public function test_family_and_personal_visibility_are_checked_on_every_read_and_write(): void
    {
        $member = $this->member(['debts.view', 'debts.create', 'debts.update']);
        $this->asUser($member)->post(route('debts.store'), $this->payload(['name' => 'Segredo pessoal']))->assertRedirect();
        $personal = Debt::firstOrFail();
        $this->asUser($this->owner)->get(route('debts.index'))->assertOk()->assertDontSee('Segredo pessoal');
        $this->get(route('debts.show', $personal))->assertNotFound();
        $this->post(route('debts.balances.store', $personal), $this->payload())->assertNotFound();
        $this->post(route('debts.store'), $this->payload(['name' => 'Dívida familiar', 'shared' => '1']))->assertRedirect();
        $shared = Debt::where('visibility', 'shared')->firstOrFail();
        $this->asUser($member)->get(route('debts.show', $shared))->assertOk()->assertSee('Dívida familiar');
        $this->post(route('debts.balances.store', $shared), $this->payload(['amount' => '1100.00']))->assertRedirect();
        $this->workspace->memberships()->where('user_id', $member->id)->update(['status' => 'inactive']);
        $this->get(route('debts.show', $shared))->assertStatus(409);
        $this->post(route('debts.balances.store', $shared), $this->payload())->assertStatus(409);
    }

    public function test_reader_and_member_without_permissions_cannot_mutate_debts(): void
    {
        $this->post(route('debts.store'), $this->payload(['shared' => '1']))->assertRedirect();
        $debt = Debt::firstOrFail();
        $reader = $this->member(['debts.view', 'debts.create', 'debts.update'], 'reader');
        $this->asUser($reader)->get(route('debts.index'))->assertOk();
        $this->post(route('debts.store'), $this->payload())->assertForbidden();
        $this->post(route('debts.balances.store', $debt), $this->payload())->assertForbidden();
        $unpermitted = $this->member([]);
        $this->asUser($unpermitted)->get(route('debts.index'))->assertForbidden();
        $this->get(route('debts.show', $debt))->assertForbidden();
        $this->assertDatabaseCount('debts', 1);
        $this->assertDatabaseCount('debt_balances', 1);
    }

    public function test_foreign_workspace_debts_and_source_ids_cannot_be_used(): void
    {
        $other = app(WorkspaceService::class)->create($this->owner, ['name' => 'Outro', 'timezone' => 'UTC']);
        $foreignDebt = app(DebtService::class)->create($this->owner, $other, $this->payload(['shared' => '1']));
        $this->get(route('debts.show', $foreignDebt))->assertNotFound();
        $this->post(route('debts.balances.store', $foreignDebt), $this->payload())->assertNotFound();
        $account = Account::create(['workspace_id' => $other->id, 'created_by' => $this->owner->id, 'name' => 'Conta externa', 'type' => 'checking', 'visibility' => 'shared', 'opening_balance' => '0.00']);
        $this->post(route('debts.store'), $this->payload(['account_id' => $account->id]))->assertNotFound();
        $this->assertDatabaseCount('debts', 1);
    }

    public function test_linked_account_requires_authorization_and_compatible_sharing(): void
    {
        $member = $this->member(['accounts.view', 'accounts.create']);
        $account = Account::create(['workspace_id' => $this->workspace->id, 'created_by' => $member->id, 'name' => 'Conta secreta', 'type' => 'checking', 'visibility' => 'private', 'opening_balance' => '100.00']);
        $this->get(route('debts.index'))->assertOk()->assertDontSee('Conta secreta');
        $this->post(route('debts.store'), $this->payload(['account_id' => $account->id]))->assertNotFound();
        $own = Account::create(['workspace_id' => $this->workspace->id, 'created_by' => $this->owner->id, 'name' => 'Pessoal', 'type' => 'checking', 'visibility' => 'private', 'opening_balance' => '100.00']);
        $this->post(route('debts.store'), $this->payload(['account_id' => $own->id, 'shared' => '1']))->assertSessionHasErrors('account_id');
        $this->post(route('debts.store'), $this->payload(['account_id' => $own->id]))->assertRedirect();
        $this->assertSame('100.00', app(Ledger::class)->balance($own));
    }

    public function test_card_link_is_informational_and_label_requires_separate_card_access(): void
    {
        $card = CreditCard::create(['workspace_id' => $this->workspace->id, 'created_by' => $this->owner->id, 'name' => 'Cartão associado', 'visibility' => 'shared', 'credit_limit' => '2000.00', 'closing_day' => 10, 'due_day' => 5, 'due_month_offset' => 1, 'purchase_on_closing_next' => false]);
        $this->post(route('debts.store'), $this->payload(['kind' => 'credit_card', 'card_id' => $card->id, 'shared' => '1']))->assertRedirect();
        $debt = Debt::firstOrFail();
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('Cartão associado');
        $reader = $this->member(['debts.view'], 'reader');
        $this->asUser($reader)->get(route('debts.show', $debt))->assertOk()->assertDontSee('Cartão associado')->assertSee('Recurso vinculado sem acesso');
        $this->assertDatabaseCount('card_statements', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_balance_history_preserves_older_rows_and_uses_reference_date_then_id(): void
    {
        $this->post(route('debts.store'), $this->payload(['original_amount' => '1500,01', 'originated_on' => '2026-01-01']))->assertRedirect();
        $debt = Debt::firstOrFail();
        $data = $this->payload(['amount' => '1000.01', 'is_overdue' => '1']);
        $this->post(route('debts.balances.store', $debt), $data)->assertRedirect();
        $this->post(route('debts.balances.store', $debt), $data)->assertRedirect();
        $this->post(route('debts.balances.store', $debt), $this->payload(['amount' => '1400.00', 'as_of' => '2026-02-01']))->assertRedirect();
        $this->assertDatabaseCount('debt_balances', 3);
        $this->assertSame('1500.01', $debt->original_amount);
        $this->assertSame('1000.01', $debt->fresh()->latestBalance->amount);
        $this->assertTrue($debt->fresh()->latestBalance->is_overdue);
        $this->assertDatabaseHas('debt_balances', ['debt_id' => $debt->id, 'amount' => '1234.56']);
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('1400,00')->assertSee('1000,01');
    }

    public function test_conflicting_retries_do_not_change_debt_or_balance_history(): void
    {
        $data = $this->payload();
        $this->post(route('debts.store'), $data)->assertRedirect();
        $this->post(route('debts.store'), array_replace($data, ['creditor' => 'Outro credor']))->assertSessionHasErrors('idempotency_key');
        $debt = Debt::firstOrFail();
        $balance = $this->payload(['amount' => '900.00']);
        $this->post(route('debts.balances.store', $debt), $balance)->assertRedirect();
        $this->post(route('debts.balances.store', $debt), array_replace($balance, ['amount' => '800.00']))->assertSessionHasErrors('idempotency_key');
        $this->assertDatabaseCount('debts', 1);
        $this->assertDatabaseCount('debt_balances', 2);
        $this->assertSame('900.00', $debt->fresh()->latestBalance->amount);
    }

    public function test_money_precision_dates_and_mutually_exclusive_links_are_validated(): void
    {
        foreach (['-1.00', '1.001', '10000000000000.00'] as $amount) {
            $this->post(route('debts.store'), $this->payload(['amount' => $amount]))->assertSessionHasErrors('amount');
        }
        $this->post(route('debts.store'), $this->payload(['original_amount' => '0']))->assertSessionHasErrors('original_amount');
        $this->post(route('debts.store'), $this->payload(['as_of' => '2026-10-25']))->assertSessionHasErrors('as_of');
        $this->post(route('debts.store'), $this->payload(['originated_on' => '2026-10-25']))->assertSessionHasErrors('originated_on');
        $this->post(route('debts.store'), $this->payload(['account_id' => 1, 'card_id' => 1]))->assertSessionHasErrors(['account_id', 'card_id']);
        $this->assertDatabaseCount('debts', 0);
        $this->post(route('debts.store'), $this->payload(['amount' => '0.00']))->assertRedirect();
        $this->assertSame('0.00', Debt::firstOrFail()->latestBalance->amount);
    }

    public function test_debt_and_snapshot_roll_back_if_auditing_fails(): void
    {
        AuditLog::creating(function (AuditLog $event): void {
            if ($event->entity_type === 'debt_balance') {
                throw new RuntimeException('Falha de auditoria');
            }
        });
        try {
            app(DebtService::class)->create($this->owner, $this->workspace, $this->payload());
            $this->fail('A gravação deveria falhar.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Falha de auditoria', $exception->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertDatabaseCount('debts', 0);
        $this->assertDatabaseCount('debt_balances', 0);
    }

    public function test_debt_text_is_escaped_in_views_and_private_responses_are_not_cached(): void
    {
        $this->post(route('debts.store'), $this->payload(['name' => '<script>alert(1)</script>', 'creditor' => '<b>Credor</b>']))->assertRedirect();
        foreach ([route('debts.index'), route('debts.show', Debt::firstOrFail())] as $route) {
            $this->get($route)->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertHeader('Cache-Control', 'no-store, private');
        }
    }
}
