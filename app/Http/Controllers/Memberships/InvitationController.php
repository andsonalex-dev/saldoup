<?php

namespace App\Http\Controllers\Memberships;

use App\Http\Controllers\Controller;
use App\Services\Memberships\InvitationService;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function show(Request $r, string $token)
    {
        return view('workspaces.invitation', app(InvitationService::class)->show($r->user(), $token));
    }

    public function accept(Request $r, string $token)
    {
        $id = app(InvitationService::class)->accept($r->user(), $token);
        $r->session()->put('active_workspace_id', $id);

        return redirect()->route('dashboard')->with('status', 'Convite aceito.');
    }
}
