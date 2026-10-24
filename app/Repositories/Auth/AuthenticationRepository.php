<?php

namespace App\Repositories\Auth;

use App\Models\User;
use Illuminate\Support\Str;

class AuthenticationRepository
{
    public function createUser(array $data)
    {
        return User::create($data);
    }

    public function updatePassword(User $user, string $password)
    {
        return $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
    }
}
