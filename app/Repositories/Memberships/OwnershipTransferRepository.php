<?php

namespace App\Repositories\Memberships;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;

class OwnershipTransferRepository
{
    public function lockWorkspace(int $workspace)
    {
        return Workspace::query()->lockForUpdate()->findOrFail($workspace);
    }

    public function lockActiveUser(int $user)
    {
        return User::where('is_active', true)->lockForUpdate()->findOrFail($user);
    }

    public function lockMembers(Workspace $w, User $actor, int $user)
    {
        return $w->memberships()->whereIn('user_id', [$actor->id, $user])->orderBy('user_id')->lockForUpdate()->get()->keyBy('user_id');
    }

    public function updateFormerOwner(WorkspaceMember $current, array $permissions)
    {
        return $current->update(['role' => 'member', 'permissions' => $permissions]);
    }

    public function updateNewOwner(WorkspaceMember $target)
    {
        return $target->update(['role' => 'owner', 'permissions' => []]);
    }

    public function updateWorkspaceOwner(Workspace $w, int $user)
    {
        return $w->update(['owner_id' => $user]);
    }
}
