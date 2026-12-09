<?php

namespace App\Http\Controllers\Debts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Debts\CreateDebtRequest;
use App\Http\Requests\Debts\DebtBalanceRequest;
use App\Models\Workspace;
use App\Services\Debts\DebtService;
use App\Services\Memberships\ActiveWorkspace;
use Illuminate\Http\Request;

class DebtController extends Controller
{
    public function __construct(private readonly DebtService $service, private readonly ActiveWorkspace $context) {}

    public function index(Request $request)
    {
        return view('debts.index', $this->service->overview($request->user(), $this->workspace($request)));
    }

    public function show(Request $request, int $debt)
    {
        return view('debts.show', $this->service->detail($request->user(), $this->workspace($request), $debt));
    }

    public function store(CreateDebtRequest $request)
    {
        $debt = $this->service->create($request->user(), $this->workspace($request), $request->validated());

        return redirect()->route('debts.show', $debt)->with('status', 'Dívida cadastrada com saldo informado e histórico preservado.');
    }

    public function balance(DebtBalanceRequest $request, int $debt)
    {
        $this->service->recordBalance($request->user(), $this->workspace($request), $debt, $request->validated());

        return back()->with('status', 'Novo saldo informado registrado. O histórico anterior foi preservado.');
    }

    private function workspace(Request $request): Workspace
    {
        $workspace = $this->context->resolve($request);
        abort_unless($workspace, 409, 'Selecione um espaço financeiro primeiro.');

        return $workspace;
    }
}
