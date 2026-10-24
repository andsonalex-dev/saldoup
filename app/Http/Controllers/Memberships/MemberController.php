<?php

namespace App\Http\Controllers\Memberships;

use App\Http\Controllers\Controller;
use App\Services\Memberships\MemberService;
use App\Services\Memberships\OwnershipTransfer;
use App\Services\Memberships\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $r, int $workspace)
    {

        return view('workspaces.members', app(MemberService::class)->index($r->user(), $workspace));
    }

    public function update(Request $r, int $workspace, int $member)
    {
        $data = $r->validate(['role' => ['required', Rule::in(['administrator', 'member', 'reader'])], 'permissions' => 'array', 'permissions.*' => Rule::in(array_keys(Permissions::LABELS)), 'current_password' => 'required|string|current_password']);
        app(MemberService::class)->update($r->user(), $workspace, $member, $data);

        return back()->with('status', 'Permissões atualizadas.');
    }

    public function remove(Request $r, int $workspace, int $member)
    {
        $r->validate(['current_password' => 'required|string|current_password']);
        app(MemberService::class)->remove($r->user(), $workspace, $member);

        return back()->with('status', 'Membership desativada; histórico preservado.');
    }

    public function invite(Request $r, int $workspace)
    {
        $data = $r->validate(['role' => ['required', Rule::in(['administrator', 'member', 'reader'])], 'permissions' => 'array', 'permissions.*' => Rule::in(array_keys(Permissions::LABELS)), 'current_password' => 'required|string|current_password']);
        $data += $r->validate(['email' => 'required|string|email|max:255']);
        $sent = app(MemberService::class)->invite($r->user(), $workspace, $data);

        return back()->with('status', $sent ? 'Convite enviado.' : 'Convite registrado, mas a entrega falhou. Confira o SMTP e envie outro convite.');
    }

    public function cancel(Request $r, int $workspace, int $invitation)
    {
        $r->validate(['current_password' => 'required|string|current_password']);
        app(MemberService::class)->cancel($r->user(), $workspace, $invitation);

        return back()->with('status', 'Convite cancelado.');
    }

    public function transferOwnership(Request $r, int $workspace)
    {

        $w = app(MemberService::class)->accessible($r->user(), $workspace);
        $data = $r->validate(['user_id' => 'required|integer', 'current_password' => 'required|string|current_password', 'confirm_transfer' => 'required|accepted', 'former_owner_permissions' => 'array', 'former_owner_permissions.*' => Rule::in(array_keys(Permissions::LABELS))]);
        app(OwnershipTransfer::class)->transfer($r->user(), $w->id, (int) $data['user_id'], $data['former_owner_permissions'] ?? []);

        return redirect()->route('dashboard')->with('status', 'Propriedade transferida; registros privados preservam seus donos e autorizações.');
    }
}
