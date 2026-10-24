<?php

namespace App\Repositories\Memberships;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;

class WorkspaceRepository
{
    public function createWorkspace(array $data, User $actor)
    {
        return Workspace::create([
            'name' => $data['name'], 'timezone' => $data['timezone'],
            'owner_id' => $actor->id, 'created_by' => $actor->id,
        ]);
    }

    public function createOwnerMembership(Workspace $workspace, User $actor)
    {
        return $workspace->memberships()->create([
            'user_id' => $actor->id, 'role' => WorkspaceRole::Owner, 'status' => 'active',
        ]);
    }

    public function lockWorkspace(Workspace $workspace)
    {
        return Workspace::query()->lockForUpdate()->findOrFail($workspace->id);
    }

    public function saveWorkspace(Workspace $workspace)
    {
        return $workspace->save();
    }

    public function paginateAccessible(User $actor)
    {
        return $actor->workspaces()->orderBy('workspaces.name')->paginate(10);
    }

    public function findAccessible(User $actor, int $id)
    {
        return $actor->workspaces()->where('workspaces.id', $id)->firstOrFail();
    }

    public function firstAccessible(User $actor): ?Workspace
    {
        return $actor->workspaces()->orderBy('workspaces.id')->first();
    }

    public function findContext(User $actor, int $id): ?Workspace
    {
        return $actor->workspaces()->where('workspaces.id', $id)->first();
    }
}
