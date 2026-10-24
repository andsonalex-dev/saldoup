<?php

namespace App\Services\Memberships;

use App\Models\User;
use App\Models\Workspace;
use App\Repositories\Memberships\WorkspaceRepository;
use App\Services\Audit\AuditService;
use App\Services\Finance\DefaultCategories;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WorkspaceService
{
    public function __construct(private readonly WorkspaceRepository $repository) {}

    public function create(User $actor, array $data): Workspace
    {
        return DB::transaction(function () use ($actor, $data): Workspace {
            $workspace = $this->repository->createWorkspace($data, $actor);
            app(DefaultCategories::class)->ensure($workspace->id);
            $this->repository->createOwnerMembership($workspace, $actor);
            $this->audit($actor, $workspace, 'created', ['name', 'timezone', 'owner_id', 'created_by']);

            return $workspace;
        });
    }

    public function update(User $actor, Workspace $workspace, array $data): void
    {
        DB::transaction(function () use ($actor, $workspace, $data): void {
            $workspace = $this->repository->lockWorkspace($workspace);
            Gate::forUser($actor)->authorize('update', $workspace);
            $workspace->fill(['name' => $data['name'], 'timezone' => $data['timezone']]);
            $changed = array_keys($workspace->getDirty());

            if ($changed !== []) {
                $this->repository->saveWorkspace($workspace);
                $this->audit($actor, $workspace, 'updated', $changed);
            }
        });
    }

    private function audit(User $actor, Workspace $workspace, string $action, array $fields): void
    {
        app(AuditService::class)->workspace($actor, $workspace->id, 'workspace', $workspace->id, $action, $fields);
    }

    public function listing(User $actor)
    {
        return $this->repository->paginateAccessible($actor);
    }

    public function accessible(User $actor, int $id): Workspace
    {
        $workspace = $this->repository->findAccessible($actor, $id);
        Gate::forUser($actor)->authorize('view', $workspace);

        return $workspace;
    }
}
