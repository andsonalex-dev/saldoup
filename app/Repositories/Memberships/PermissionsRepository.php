<?php

namespace App\Repositories\Memberships;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class PermissionsRepository
{
    public function activeMembership(Workspace $workspace, User $user)
    {
        $query = $workspace->memberships()->where('user_id', $user->id)->where('status', 'active');
        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        return $query->first();
    }
}
