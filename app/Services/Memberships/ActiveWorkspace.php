<?php

namespace App\Services\Memberships;

use App\Models\Workspace;
use App\Repositories\Memberships\WorkspaceRepository;
use Illuminate\Http\Request;

class ActiveWorkspace
{
    public function __construct(private readonly WorkspaceRepository $repository) {}

    public function initialize(Request $request): ?Workspace
    {
        $workspace = $this->resolve($request);
        if ($workspace !== null) {
            return $workspace;
        }

        $workspace = $this->repository->firstAccessible($request->user());
        if ($workspace !== null) {
            $request->session()->put('active_workspace_id', $workspace->id);
        }

        return $workspace;
    }

    public function resolve(Request $request): ?Workspace
    {
        $id = $request->session()->get('active_workspace_id');
        if ($id === null) {
            return null;
        }

        $workspace = $this->repository->findContext($request->user(), (int) $id);
        if ($workspace === null) {
            $request->session()->forget('active_workspace_id');
        }

        return $workspace;
    }
}
