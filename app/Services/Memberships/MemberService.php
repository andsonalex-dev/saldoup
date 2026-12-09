<?php

namespace App\Services\Memberships;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\WorkspaceInvite;
use App\Repositories\Memberships\MemberRepository;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MemberService
{
    public function __construct(private readonly MemberRepository $repository) {}

    public function cancel(User $actor, int $workspace, int $invitation): void
    {
        $w = $this->workspace($actor, $workspace);
        DB::transaction(function () use ($actor, $w, $invitation) {
            $i = $this->repository->lockInvitation($w, $invitation);
            abort_if($i->accepted_at, 422);
            $this->repository->cancelInvitation($i);
            $this->audit($actor, $w->id, $i->id, 'invite_cancelled', ['cancelled_at']);
        });
    }

    public function invite(User $actor, int $workspace, array $data): bool
    {
        $w = $this->workspace($actor, $workspace);
        $data = $this->permittedData($actor, $w, $data);
        $email = mb_strtolower(trim($data['email']));
        $token = Str::random(64);
        $invite = DB::transaction(function () use ($actor, $w, $data, $email, $token) {
            $this->repository->lockWorkspace($w);
            app(Permissions::class)->authorize($actor, $w, 'members.manage');
            abort_if($this->repository->hasActiveMemberByEmail($w, $email), 422, 'Este usuário já é membro.');
            $this->repository->cancelPendingInvitations($w, $email);
            $invite = $this->repository->createInvitation($w, $email, $token, $data, $actor);
            $this->audit($actor, $w->id, $invite->id, 'invited', ['role', 'permissions']);

            return $invite;
        });
        try {
            Notification::route('mail', $email)->notify(new WorkspaceInvite($token, $w->name));
        } catch (TransportExceptionInterface) {
            return false;
        }

        return true;
    }

    public function remove(User $actor, int $workspace, int $member): void
    {
        $w = $this->workspace($actor, $workspace);
        DB::transaction(function () use ($actor, $w, $member) {
            $m = $this->repository->lockMemberForRemoval($w, $member);
            abort_if($m->role === WorkspaceRole::Owner || ($w->owner_id !== $actor->id && $m->role === WorkspaceRole::Administrator), 403);
            app(Permissions::class)->authorize($actor, $w, 'members.manage');
            $this->repository->deactivateMember($m);
            $this->audit($actor, $w->id, $m->id, 'removed', ['status']);
        });
    }

    public function update(User $actor, int $workspace, int $member, array $data): void
    {
        $w = $this->workspace($actor, $workspace);
        $data = $this->permittedData($actor, $w, $data);
        DB::transaction(function () use ($actor, $w, $member, $data) {
            $m = $this->repository->lockMemberForUpdate($w, $member);
            app(Permissions::class)->authorize($actor, $w, 'members.manage');
            abort_if($m->role === WorkspaceRole::Owner || ($w->owner_id !== $actor->id && $m->role === WorkspaceRole::Administrator), 403);
            $this->repository->updateMemberPermissions($m, $data);
            $this->audit($actor, $w->id, $m->id, 'permissions_updated', ['role', 'permissions']);
        });
    }

    public function index(User $actor, int $workspace): array
    {
        $w = $this->workspace($actor, $workspace);
        $members = $this->repository->membersWithUsers($w);

        return ['workspace' => $w, 'members' => $members, 'invitations' => $this->repository->paginateInvitations($w)];
    }

    private function permittedData(User $actor, Workspace $w, array $data): array
    {
        $data['permissions'] = array_values(array_unique($data['permissions'] ?? []));
        if ($data['role'] === 'reader') {
            $data['permissions'] = array_values(array_intersect($data['permissions'], ['accounts.view', 'transactions.view', 'cards.view', 'debts.view']));
        }
        if ($data['role'] !== 'administrator') {
            $data['permissions'] = array_values(array_diff($data['permissions'], ['members.manage']));
        }
        if ($w->owner_id !== $actor->id) {
            abort_if($data['role'] === 'administrator', 403);
            foreach ($data['permissions'] as $permission) {
                app(Permissions::class)->authorize($actor, $w, $permission);
            }
        }

        return $data;
    }

    private function audit(User $actor, int $workspace, int $entity, string $action, array $fields): void
    {
        app(AuditService::class)->workspace($actor, $workspace, str_contains($action, 'invite') ? 'invitation' : 'membership', $entity, $action, $fields);
    }

    public function workspace(User $actor, int $id): Workspace
    {
        $w = $this->repository->findAccessibleWorkspace($actor, $id);
        app(Permissions::class)->authorize($actor, $w, 'members.manage');

        return $w;
    }

    public function accessible(User $actor, int $workspace): Workspace
    {
        return $this->repository->accessibleWorkspace($actor, $workspace);
    }
}
