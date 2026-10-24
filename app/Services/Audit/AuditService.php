<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Repositories\Audit\AuditRepository;

class AuditService
{
    public function __construct(private readonly AuditRepository $repository) {}

    /** Called inside the authorized use case's transaction, after its changes. */
    public function workspace(User $actor, int $workspace, string $entity, int $id, string $action, array $fields): AuditLog
    {
        $snapshot = $this->repository->workspaceContext($workspace, $actor->id);

        return $this->repository->createWorkspaceEvent([
            'workspace_id' => $workspace, 'actor_id' => $actor->id,
            'entity_type' => $entity, 'entity_id' => $id, 'action' => $action,
            'changed_fields' => $fields, 'created_at' => now(),
            'context' => [
                'version' => 1,
                'actor' => ['name' => $snapshot->actor_name, 'role' => $snapshot->role, 'membership_status' => $snapshot->status],
                'workspace' => [
                    'name' => $snapshot->workspace_name, 'timezone' => $snapshot->timezone,
                    'owner' => ['id' => $snapshot->owner_id, 'name' => $snapshot->owner_name],
                ],
            ],
        ]);
    }

    public function platform(User $actor, User $target, string $action, array $fields): void
    {
        $author = $this->repository->userContext($actor->id);
        $subject = $this->repository->userContext($target->id);
        $this->repository->createPlatformEvent([
            'actor_id' => $actor->id, 'user_id' => $target->id, 'action' => $action,
            'changed_fields' => json_encode($fields, JSON_THROW_ON_ERROR), 'created_at' => now(),
            'context' => json_encode([
                'version' => 1,
                'actor' => ['name' => $author->name, 'role' => $author->is_platform_admin ? 'administrator' : 'user'],
                'target' => ['name' => $subject->name],
            ], JSON_THROW_ON_ERROR),
        ]);
    }
}
