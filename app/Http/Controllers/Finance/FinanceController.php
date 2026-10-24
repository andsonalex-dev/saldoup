<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\BalanceAdjustments;
use App\Services\Finance\FinanceService;
use App\Services\Finance\Ledger;
use App\Services\Finance\Recurrences;
use App\Services\Memberships\ActiveWorkspace;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    private function workspace(Request $r)
    {
        $w = app(ActiveWorkspace::class)->resolve($r);
        abort_unless($w, 409, 'Selecione um espaço financeiro primeiro.');

        return $w;
    }

    public function index(Request $r)
    {
        $filters = $r->validate([
            'account' => 'nullable|integer|min:1',
            'month' => 'nullable|date_format:Y-m',
            'filter' => ['nullable', Rule::in(['all', 'income', 'expense', 'transfers'])],
            'search' => 'nullable|string|max:150',
        ]);

        return view('finance.index', app(FinanceService::class)->overview($r->user(), $this->workspace($r), $filters));
    }

    public function createAccount(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:100', 'type' => ['required', Rule::in(['checking', 'savings', 'cash', 'investment'])], 'visibility' => ['required', Rule::in(['private', 'shared'])], 'opening_balance' => 'required|string']);
        $account = app(FinanceService::class)->createAccount($r->user(), $this->workspace($r), $data);

        return redirect()->route('finance.index', ['account' => $account->id])->with('status', 'Conta criada.');
    }

    public function updateAccount(Request $r, int $account)
    {
        $data = $r->validate(['name' => 'required|string|max:100']);
        app(FinanceService::class)->updateAccount($r->user(), $this->workspace($r), $account, $data);

        return back()->with('status', 'Conta atualizada.');
    }

    public function grant(Request $r, int $account)
    {
        $data = $r->validate(['user_id' => 'required|integer', 'can_manage' => 'required|boolean', 'current_password' => 'required|string|current_password']);
        app(FinanceService::class)->grant($r->user(), $this->workspace($r), $account, $data);

        return back()->with('status', 'Acesso explícito registrado.');
    }

    public function revoke(Request $r, int $account, int $user)
    {
        $r->validate(['current_password' => 'required|string|current_password']);
        app(FinanceService::class)->revoke($r->user(), $this->workspace($r), $account, $user);

        return back()->with('status', 'Autorização revogada.');
    }

    public function category(Request $r)
    {
        $w = $this->workspace($r);
        $data = $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('workspace_id', $w->id)]]);
        app(FinanceService::class)->category($r->user(), $this->workspace($r), $data);

        return back()->with('status', 'Categoria criada.');
    }

    public function store(Request $r, Ledger $ledger)
    {
        $data = $r->validate(['account_id' => 'required|integer', 'category_id' => 'nullable|integer', 'type' => ['required', Rule::in(['income', 'expense'])], 'status' => ['required', Rule::in(['planned', 'posted'])], 'description' => 'required|string|max:150', 'amount' => 'required|string', 'date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:9999-12-31', 'idempotency_key' => 'required|uuid']);
        $ledger->transaction($r->user(), $this->workspace($r), $data);

        return back()->with('status', 'Lançamento registrado.');
    }

    public function status(Request $r, int $transaction, Ledger $ledger)
    {
        $data = $r->validate(['action' => ['required', Rule::in(['post', 'cancel', 'reverse'])], 'date' => 'nullable|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:9999-12-31']);
        $ledger->changeStatus($r->user(), $this->workspace($r), $transaction, $data['action'], $data['date'] ?? null);

        return back()->with('status', 'Operação aplicada.');
    }

    public function transfer(Request $r, Ledger $ledger)
    {
        $data = $r->validate(['from_account_id' => 'required|integer', 'to_account_id' => 'required|integer', 'amount' => 'required|string', 'date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:9999-12-31', 'idempotency_key' => 'required|uuid']);
        $ledger->transfer($r->user(), $this->workspace($r), $data);

        return back()->with('status', 'Transferência registrada.');
    }

    public function recurrence(Request $r)
    {
        $data = $r->validate(['account_id' => 'required|integer', 'category_id' => 'nullable|integer', 'type' => ['required', Rule::in(['income', 'expense'])], 'description' => 'required|string|max:150', 'amount' => 'required|string', 'date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:9999-12-31', 'until' => 'required|date_format:Y-m-d|after_or_equal:date|before_or_equal:9999-12-31', 'frequency' => ['required', Rule::in(['monthly', 'weekly'])], 'idempotency_key' => 'required|uuid']);
        $count = app(Recurrences::class)->generate($r->user(), $this->workspace($r), $data);

        return back()->with('status', $count.' ocorrências previstas geradas.');
    }

    public function adjust(Request $r, int $account)
    {
        $data = $r->validate(['target_balance' => 'required|string', 'current_password' => 'required|string|current_password', 'idempotency_key' => 'required|uuid']);
        app(BalanceAdjustments::class)->set($r->user(), $this->workspace($r), $account, $data);

        return back()->with('status', 'Saldo informado registrado com ajuste e histórico preservado.');
    }
}
