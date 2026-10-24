<?php

namespace App\Services\Memberships;

use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Repositories\Memberships\InvitationRepository;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

class InvitationService
{
    public function __construct(private readonly InvitationRepository $repository) {}

    public function accept(User $actor, string $token): int
    {
        $id = DB::transaction(function () use ($actor, $token) {
            $i = $this->invitation($actor, $token, true);
            $w = $this->repository->lockWorkspace($i);
            $grantor = $this->repository->findGrantor($i);
            abort_unless($grantor && $grantor->is_active && app(Permissions::class)->allows($grantor, $w, 'members.manage'), 410, 'O responsável pelo convite não tem mais autorização.');
            foreach ($i->permissions as $permission) {
                abort_unless(app(Permissions::class)->allows($grantor, $w, $permission), 410, 'As permissões do responsável pelo convite mudaram.');
            }
            abort_if($i->role === 'administrator' && $w->owner_id !== $grantor->id, 410);
            $member = $this->repository->findMembership($w, $actor);
            if ($member) {
                abort_if($member->status === 'active', 422, 'Você já é membro deste espaço.');
                $this->repository->reactivateMembership($member, $i);
            } else {
                $member = $this->repository->createMembership($w, $actor, $i);
            }
            $this->repository->markAccepted($i);
            app(AuditService::class)->workspace($actor, $w->id, 'membership', $member->id, 'invite_accepted', ['status', 'role', 'permissions']);

            return $w->id;
        });

        return $id;
    }

    public function show(User $actor, string $token): array
    {
        $i = $this->invitation($actor, $token);

        return ['invitation' => $i, 'workspace' => $this->repository->findWorkspace($i), 'token' => $token];
    }

    private function invitation(User $actor, string $token, bool $lock = false): WorkspaceInvitation
    {
        $i = $this->repository->findByToken($token, $lock);
        abort_if($i->accepted_at || $i->cancelled_at || $i->expires_at->isPast(), 410, 'Convite expirado ou indisponível.');
        abort_unless(hash_equals($i->email, $actor->email), 403, 'Entre com o e-mail destinatário do convite.');

        return $i;
    }
}
