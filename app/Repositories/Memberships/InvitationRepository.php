<?php

namespace App\Repositories\Memberships;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;

class InvitationRepository
{
    public function findByToken(string $token, bool $lock)
    {
        $q = WorkspaceInvitation::where('token_hash', hash('sha256', $token));
        if ($lock) {
            $q->lockForUpdate();
        } $i = $q->firstOrFail();

        return $i;
    }

    public function lockWorkspace(WorkspaceInvitation $i)
    {
        return Workspace::query()->lockForUpdate()->findOrFail($i->workspace_id);
    }

    public function findGrantor(WorkspaceInvitation $i)
    {
        return User::find($i->invited_by);
    }

    public function findMembership(Workspace $w, User $actor)
    {
        return $w->memberships()->where('user_id', $actor->id)->first();
    }

    public function reactivateMembership(WorkspaceMember $member, WorkspaceInvitation $i)
    {
        return $member->update(['role' => $i->role, 'permissions' => $i->permissions, 'status' => 'active']);
    }

    public function createMembership(Workspace $w, User $actor, WorkspaceInvitation $i)
    {
        return $w->memberships()->create(['user_id' => $actor->id, 'role' => $i->role, 'permissions' => $i->permissions, 'status' => 'active']);
    }

    public function markAccepted(WorkspaceInvitation $i)
    {
        return $i->update(['accepted_at' => now()]);
    }

    public function findWorkspace(WorkspaceInvitation $i)
    {
        return Workspace::findOrFail($i->workspace_id);
    }
}
