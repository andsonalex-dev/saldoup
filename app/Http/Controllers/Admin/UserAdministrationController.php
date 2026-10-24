<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\UserAdministration;
use Illuminate\Http\Request;

class UserAdministrationController extends Controller
{
    public function index(Request $r)
    {
        return view('admin.users', ['users' => app(UserAdministration::class)->users($r->user())]);
    }

    public function update(Request $r, User $user)
    {
        $data = $r->validate(['is_active' => 'required|boolean', 'is_platform_admin' => 'sometimes|boolean', 'current_password' => 'required|string|current_password']);
        app(UserAdministration::class)->update($r->user(), $user, $data);

        return back()->with('status', 'Status de acesso atualizado.');
    }
}
