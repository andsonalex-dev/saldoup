<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Admin\UserAdministration;
use App\Services\Finance\Ledger;
use App\Services\Memberships\OwnershipTransfer;
use App\Services\Memberships\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_events_preserve_names_and_owner_after_later_changes(): void
    {
        $actor = User::factory()->create(['name' => 'Nome original']);
        $service = app(WorkspaceService::class);
        $workspace = $service->create($actor, ['name' => 'Casa original', 'timezone' => 'UTC']);
        $event = AuditLog::where('workspace_id', $workspace->id)->firstOrFail();
        $expected = [
            'version' => 1,
            'actor' => ['name' => 'Nome original', 'role' => 'owner', 'membership_status' => 'active'],
            'workspace' => ['name' => 'Casa original', 'timezone' => 'UTC', 'owner' => ['id' => $actor->id, 'name' => 'Nome original']],
        ];
        $this->assertEquals($expected, $event->context);
        $actor->update(['name' => 'Novo nome']);
        $service->update($actor, $workspace, ['name' => 'Nova casa', 'timezone' => 'America/Sao_Paulo']);
        $this->assertEquals($expected, $event->fresh()->context);
        $latest = AuditLog::where('workspace_id', $workspace->id)->latest('id')->firstOrFail();
        $this->assertSame('Novo nome', $latest->context['actor']['name']);
        $this->assertSame('Nova casa', $latest->context['workspace']['name']);
        $this->assertSame('America/Sao_Paulo', $latest->context['workspace']['timezone']);
    }

    public function test_financial_context_uses_persisted_identity_and_contains_only_allowed_metadata(): void
    {
        $actor = User::factory()->create(['name' => 'Autor']);
        $workspace = app(WorkspaceService::class)->create($actor, ['name' => 'Espaço', 'timezone' => 'UTC']);
        $account = Account::create(['workspace_id' => $workspace->id, 'created_by' => $actor->id, 'name' => 'Conta privada', 'type' => 'cash', 'visibility' => 'private', 'opening_balance' => '0.00']);
        User::whereKey($actor->id)->update(['name' => 'Nome persistido']);
        $tx = app(Ledger::class)->transaction($actor, $workspace, [
            'account_id' => $account->id, 'type' => 'expense', 'status' => 'posted',
            'description' => 'Descrição financeira privada', 'amount' => '123.45', 'date' => now('UTC')->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $event = AuditLog::where('entity_type', 'transaction')->where('entity_id', $tx->id)->firstOrFail();
        $this->assertSame($workspace->id, $event->workspace_id);
        $this->assertSame($actor->id, $event->actor_id);
        $this->assertSame('Nome persistido', $event->context['actor']['name']);
        $this->assertEqualsCanonicalizing(['version', 'actor', 'workspace'], array_keys($event->context));
        $this->assertEqualsCanonicalizing(['name', 'role', 'membership_status'], array_keys($event->context['actor']));
        $this->assertEqualsCanonicalizing(['name', 'timezone', 'owner'], array_keys($event->context['workspace']));
        $this->assertEqualsCanonicalizing(['id', 'name'], array_keys($event->context['workspace']['owner']));
        $payload = json_encode($event->context);
        foreach ([$actor->email, $actor->password, 'Descrição financeira privada', '123.45', 'cpf', 'token'] as $excluded) {
            $this->assertStringNotContainsString($excluded, $payload);
        }
    }

    public function test_ownership_transfer_records_post_operation_context_without_rewriting_past_events(): void
    {
        $actor = User::factory()->create(['name' => 'Proprietário anterior']);
        $workspace = app(WorkspaceService::class)->create($actor, ['name' => 'Família', 'timezone' => 'UTC']);
        $original = AuditLog::firstOrFail();
        $target = User::factory()->create(['name' => 'Novo proprietário']);
        $workspace->memberships()->create(['user_id' => $target->id, 'role' => 'member', 'status' => 'active', 'permissions' => []]);
        app(OwnershipTransfer::class)->transfer($actor, $workspace->id, $target->id, []);
        $event = AuditLog::where('action', 'ownership_transferred')->firstOrFail();
        $this->assertSame('member', $event->context['actor']['role']);
        $this->assertSame(['id' => $target->id, 'name' => 'Novo proprietário'], $event->context['workspace']['owner']);
        $this->assertSame($actor->id, $original->fresh()->context['workspace']['owner']['id']);
    }

    public function test_platform_events_snapshot_author_and_target_without_workspace_or_secrets(): void
    {
        $admin = app(UserAdministration::class)->createLocal(['name' => 'Administrador', 'email' => 'admin@example.test', 'password' => 'senha-segura-12345']);
        $target = User::factory()->create(['name' => 'Usuário afetado']);
        app(UserAdministration::class)->update($admin, $target, ['is_active' => false]);
        $event = DB::table('platform_audit_logs')->where('action', 'access_updated')->firstOrFail();
        $expected = ['version' => 1, 'actor' => ['name' => 'Administrador', 'role' => 'administrator'], 'target' => ['name' => 'Usuário afetado']];
        $this->assertEquals($expected, json_decode($event->context, true));
        $target->update(['name' => 'Outro nome']);
        $this->assertSame($event->context, DB::table('platform_audit_logs')->where('id', $event->id)->value('context'));
        $created = DB::table('platform_audit_logs')->where('action', 'local_admin_created')->firstOrFail();
        $this->assertSame('Administrador', json_decode($created->context, true)['actor']['name']);
    }

    public function test_legacy_events_remain_readable_with_null_context(): void
    {
        $actor = User::factory()->create();
        $workspace = app(WorkspaceService::class)->create($actor, ['name' => 'Espaço', 'timezone' => 'UTC']);
        $id = DB::table('audit_logs')->insertGetId(['workspace_id' => $workspace->id, 'actor_id' => $actor->id, 'entity_type' => 'workspace', 'entity_id' => $workspace->id, 'action' => 'legacy', 'changed_fields' => '[]', 'created_at' => now()]);
        $this->assertNull(AuditLog::findOrFail($id)->context);
        $this->assertSame([], AuditLog::findOrFail($id)->changed_fields);
    }
}
