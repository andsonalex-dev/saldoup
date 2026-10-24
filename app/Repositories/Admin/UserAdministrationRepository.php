<?php

namespace App\Repositories\Admin;

use App\Models\User;

class UserAdministrationRepository
{
    public function lockActiveAdministrators()
    {
        return User::where('is_platform_admin', true)->where('is_active', true)->orderBy('id')->lockForUpdate()->get();
    }

    public function lockUser(User $user)
    {
        return User::query()->lockForUpdate()->findOrFail($user->id);
    }

    public function saveUser(User $user)
    {
        return $user->save();
    }

    public function paginateUsers()
    {
        return User::orderBy('name')->paginate(20);
    }

    public function createLocalAdministrator(array $data): User
    {
        $user = new User($data);
        $user->forceFill(['is_platform_admin' => true, 'is_active' => true])->save();

        return $user;
    }
}
