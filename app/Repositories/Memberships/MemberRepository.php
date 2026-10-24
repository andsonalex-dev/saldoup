<?php

namespace App\Repositories\Memberships;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;

class MemberRepository
{
    public function lockInvitation(Workspace $w, int $invitation)
    {
        return WorkspaceInvitation::where('workspace_id', $w->id)->lockForUpdate()->findOrFail($invitation);
    }

    public function cancelInvitation(WorkspaceInvitation $i)
    {
        return $i->update(['cancelled_at' => now()]);
    }

    public function lockWorkspace(Workspace $w)
    {
        return DB::table('workspaces')->where('id', $w->id)->lockForUpdate()->first();
    }

    public function hasActiveMemberByEmail(Workspace $w, string $email)
    {
        return $w->memberships()->where('status', 'active')->whereHas('user', fn ($q) => $q->where('email', $email))->exists();
    }

    public function cancelPendingInvitations(Workspace $w, string $email)
    {
        return WorkspaceInvitation::where('workspace_id', $w->id)->where('email', $email)->whereNull('accepted_at')->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
    }

    public function createInvitation(Workspace $w, string $email, string $token, array $data, User $actor)
    {
        return WorkspaceInvitation::create(['workspace_id' => $w->id, 'email' => $email, 'token_hash' => hash('sha256', $token), 'role' => $data['role'], 'permissions' => $data['permissions'], 'invited_by' => $actor->id, 'expires_at' => now()->addDays(7)]);
    }

    public function lockMemberForRemoval(Workspace $w, int $member)
    {
        return $w->memberships()->lockForUpdate()->findOrFail($member);
    }

    public function deactivateMember(WorkspaceMember $m)
    {
        return $m->update(['status' => 'inactive']);
    }

    public function lockMemberForUpdate(Workspace $w, int $member)
    {
        return $w->memberships()->lockForUpdate()->findOrFail($member);
    }

    public function updateMemberPermissions(WorkspaceMember $m, array $data)
    {
        return $m->fill(['role' => $data['role'], 'permissions' => $data['permissions']])->save();
    }

    public function membersWithUsers(Workspace $w)
    {
        return DB::table('workspace_members')->join('users', 'users.id', '=', 'workspace_members.user_id')->where('workspace_id', $w->id)->select('workspace_members.*', 'users.name', 'users.email', 'users.is_active')->orderBy('workspace_members.id')->get();
    }

    public function paginateInvitations(Workspace $w)
    {
        return WorkspaceInvitation::where('workspace_id', $w->id)->latest()->paginate(10);
    }

    public function findAccessibleWorkspace(User $actor, int $id)
    {
        return $actor->workspaces()->findOrFail($id);
    }

    public function accessibleWorkspace(User $actor, int $workspace)
    {
        return $actor->workspaces()->findOrFail($workspace);
    }
}
