<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\CardRecurrences;
use App\Services\Finance\Cards;
use App\Services\Finance\CardService;
use App\Services\Memberships\ActiveWorkspace;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CardController extends Controller
{
    private function workspace(Request $r)
    {
        $w = app(ActiveWorkspace::class)->resolve($r);
        abort_unless($w, 409, 'Selecione um espaço financeiro.');

        return $w;
    }

    public function index(Request $r)
    {
        return view('finance.cards', app(CardService::class)->overview($r->user(), $this->workspace($r)));
    }

    public function store(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:100', 'visibility' => ['required', Rule::in(['private', 'shared'])], 'credit_limit' => 'required|string', 'closing_day' => 'required|integer|min:1|max:31', 'due_day' => 'required|integer|min:1|max:31', 'due_month_offset' => 'required|integer|min:0|max:1', 'purchase_on_closing_next' => 'required|boolean']);
        app(CardService::class)->store($r->user(), $this->workspace($r), $data);

        return back()->with('status', 'Cartão criado.');
    }

    public function purchase(Request $r, int $card)
    {

        $data = $r->validate([
            'description' => 'required|string|max:150', 'amount' => 'required|string',
            'date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:9999-12-31',
            'installments' => 'nullable|integer|min:1|max:120',
            'amount_mode' => ['nullable', Rule::in(['total', 'per_installment'])],
            'recurring' => 'nullable|boolean', 'is_installment' => 'nullable|boolean',
            'has_duration' => 'nullable|boolean', 'months' => 'nullable|required_if:has_duration,1|integer|min:1|max:120',
            'idempotency_key' => 'required|uuid',
        ]);
        $recurring = app(CardService::class)->purchase($r->user(), $this->workspace($r), $card, $data);

        return back()->with('status', $recurring ? 'Recorrência cadastrada. Confira a cobrança antes de fechar cada fatura.' : 'Compra e parcelas registradas.');
    }

    public function prepareRecurrences(Request $r, int $card)
    {
        $data = $r->validate(['month' => 'required|date_format:Y-m']);
        app(CardRecurrences::class)->prepare($r->user(), $this->workspace($r), $card, $data['month']);

        return back()->with('status', 'Mês preparado para conferência. Nenhuma cobrança foi confirmada automaticamente.');
    }

    public function close(Request $r, int $statement)
    {
        $data = $r->validate(['confirm_review' => 'accepted', 'reviews' => 'nullable|array', 'reviews.*.include' => 'required|boolean', 'reviews.*.amount' => 'required|string']);
        app(CardRecurrences::class)->close($r->user(), $this->workspace($r), $statement, $data['reviews'] ?? []);

        return back()->with('status', 'Recorrências conferidas e fatura fechada.');
    }

    public function endRecurrence(Request $r, int $recurrence)
    {
        app(CardRecurrences::class)->end($r->user(), $this->workspace($r), $recurrence);

        return back()->with('status', 'Recorrência encerrada para os próximos meses. Histórico preservado.');
    }

    public function pay(Request $r, int $statement, Cards $service)
    {
        $data = $r->validate(['amount' => 'required|string', 'account_id' => 'required|integer', 'date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:9999-12-31', 'idempotency_key' => 'required|uuid']);
        $service->pay($r->user(), $this->workspace($r), $statement, $data);

        return back()->with('status', 'Pagamento registrado sem duplicar despesa de consumo.');
    }

    public function grant(Request $r, int $card)
    {
        $data = $r->validate(['user_id' => 'required|integer', 'can_manage' => 'required|boolean', 'current_password' => 'required|string|current_password']);
        app(CardService::class)->grant($r->user(), $this->workspace($r), $card, $data);

        return back()->with('status', 'Acesso ao cartão autorizado.');
    }

    public function revoke(Request $r, int $card, int $user)
    {
        $r->validate(['current_password' => 'required|string|current_password']);
        app(CardService::class)->revoke($r->user(), $this->workspace($r), $card, $user);

        return back()->with('status', 'Acesso ao cartão revogado.');
    }
}
