<?php

namespace App\Http\Controllers;

use App\Services\Finance\DashboardSummary;
use App\Services\Memberships\ActiveWorkspace;
use App\Services\Memberships\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ActiveWorkspace $context): View
    {
        $data = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'scope' => ['nullable', Rule::in(['personal', 'shared'])],
        ]);
        $scope = $data['scope'] ?? 'personal';
        $workspace = $context->initialize($request);
        $summary = $workspace ? app(DashboardSummary::class)->forMonth($request->user(), $workspace, $data['month'] ?? now($workspace->timezone)->format('Y-m'), $scope === 'shared') : null;

        $allowed = $workspace ? app(Permissions::class)->snapshot($request->user(), $workspace) : [];

        return view('dashboard', compact('workspace', 'summary', 'allowed', 'scope'));
    }
}
