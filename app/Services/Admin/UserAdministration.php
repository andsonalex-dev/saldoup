<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Repositories\Admin\UserAdministrationRepository;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

class UserAdministration
{
    public function __construct(private readonly UserAdministrationRepository $repository) {}

    public function update(User $actor, User $user, array $data): void
    {
        abort_unless($actor->is_platform_admin, 403);
        abort_if($user->id === $actor->id, 403, 'Seu próprio acesso administrativo não pode ser alterado neste painel.');
        DB::transaction(function () use ($actor, $user, $data): void {
            $administrators = $this->repository->lockActiveAdministrators();
            abort_unless($administrators->contains('id', $actor->id), 403);
            $user = $this->repository->lockUser($user);
            $user->forceFill(['is_active' => $data['is_active'], 'is_platform_admin' => $data['is_platform_admin'] ?? $user->is_platform_admin]);
            $fields = array_keys($user->getDirty());
            if ($fields !== []) {
                $this->repository->saveUser($user);
                app(AuditService::class)->platform($actor, $user, 'access_updated', $fields);
            }
        });
    }

    public function users(User $actor)
    {
        abort_unless($actor->is_platform_admin, 403);

        return $this->repository->paginateUsers();
    }

    public function createLocal(array $data): User
    {
        abort_unless(app()->environment(['local', 'testing']), 403);

        return DB::transaction(function () use ($data): User {
            $user = $this->repository->createLocalAdministrator($data);
            app(AuditService::class)->platform($user, $user, 'local_admin_created', ['is_platform_admin']);

            return $user;
        });
    }
}
