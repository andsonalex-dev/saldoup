<?php

namespace App\Repositories\Audit;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class AuditRepository
{
    public function workspaceContext(int $workspace, int $actor): object
    {
        return DB::table('workspaces as w')
            ->join('users as owner', 'owner.id', '=', 'w.owner_id')
            ->join('users as actor', fn ($join) => $join->where('actor.id', $actor))
            ->leftJoin('workspace_members as m', function ($join) use ($actor): void {
                $join->on('m.workspace_id', '=', 'w.id')->where('m.user_id', $actor);
            })
            ->where('w.id', $workspace)
            ->firstOrFail(['w.name as workspace_name', 'w.timezone', 'w.owner_id', 'owner.name as owner_name', 'actor.name as actor_name', 'm.role', 'm.status']);
    }

    public function userContext(int $user): object
    {
        return DB::table('users')->where('id', $user)->firstOrFail(['id', 'name', 'is_platform_admin']);
    }

    public function createWorkspaceEvent(array $attributes): AuditLog
    {
        return AuditLog::create($attributes);
    }

    public function createPlatformEvent(array $attributes): void
    {
        DB::table('platform_audit_logs')->insert($attributes);
    }
}
