<x-layout title="Cartões e faturas">
    <section class="workspace-panel finance-page cards-page">
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ $w->name }} · Finanças</p>
                <h1 class="form-title">Cartões e faturas</h1>
                <p class="field-help">Acompanhe compras, parcelas e pagamentos dos cartões.</p>
            </div>
            @if ($allowed['cards.create'])
                <details class="create-card">
                    <summary class="button"><x-finance-icon name="plus" /> Criar cartão</summary>
                    <form class="card-form-grid" method="POST" action="{{ route('cards.store') }}">@csrf
                        <div class="card-form-field">
                            <label for="card-name">Nome</label>
                            <input id="card-name" name="name" maxlength="100" required>
                        </div>
                        <div class="card-form-field">
                            <label for="card-visibility">Visibilidade</label>
                            <select id="card-visibility" name="visibility">
                                <option value="private">Privado</option>
                                <option value="shared">Compartilhado</option>
                            </select>
                        </div>
                        <div class="card-form-field">
                            <label for="card-limit">Limite cadastrado (R$)</label>
                            <input id="card-limit" name="credit_limit" inputmode="decimal" required>
                        </div>
                        <div class="card-form-field">
                            <label for="closing-day">Dia de fechamento</label>
                            <input id="closing-day" name="closing_day" type="number" min="1" max="31" required>
                        </div>
                        <div class="card-form-field">
                            <label for="due-day">Dia de vencimento</label>
                            <input id="due-day" name="due_day" type="number" min="1" max="31" required>
                        </div>
                        <div class="card-form-field">
                            <label for="due-offset">Mês do vencimento</label>
                            <select id="due-offset" name="due_month_offset">
                                <option value="1">Mês seguinte ao fechamento</option>
                                <option value="0">Mesmo mês do fechamento</option>
                            </select>
                        </div>
                        <div class="card-form-field">
                            <label for="closing-purchase">Compra no dia do fechamento</label>
                            <select id="closing-purchase" name="purchase_on_closing_next">
                                <option value="1">Próxima fatura</option>
                                <option value="0">Fatura desse fechamento</option>
                            </select>
                        </div>
                        <p class="field-help card-form-help">Nos meses curtos, dias inexistentes usam o último dia do
                            mês. Configure conforme as regras do seu emissor.</p>
                        <button>Criar cartão</button>
                    </form>
                </details>
            @endif
        </header>

        <x-form-feedback />

        <div class="cards-grid">
            @foreach ($cards as $card)
                <article class="account-ledger card-panel">
                    <header class="account-heading card-heading">
                        <div>
                            <p class="eyebrow">Cartão</p>
                            <h2>{{ $card->name }}</h2>
                        </div>
                        <span class="badge">{{ $card->visibility === 'private' ? 'Privado' : 'Compartilhado' }} ·
                            BRL</span>
                    </header>
                    <div class="card-facts">
                        <div class="card-limit">
                            <span>Limite cadastrado</span>
                            <strong>R$ {{ \App\Services\Finance\Money::format($card->credit_limit) }}</strong>
                        </div>
                        <div>
                            <span>Fechamento</span>
                            <strong>Dia {{ $card->closing_day }}</strong>
                        </div>
                        <div>
                            <span>Vencimento</span>
                            <strong>Dia {{ $card->due_day }}
                                {{ $card->due_month_offset ? 'do mês seguinte' : 'do mesmo mês' }}</strong>
                        </div>
                    </div>
                    <div class="account-actions card-actions">
                        @if ($allowed['cards.purchase'] && in_array($card->id, $writableCardIds, true))
                            <details>
                                <summary><x-finance-icon name="plus" /> Registrar compra</summary>
                                <form class="card-form-grid" method="POST"
                                    action="{{ route('cards.purchase', $card) }}" data-card-purchase>@csrf
                                    <input type="hidden" name="idempotency_key"
                                        value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                    <div class="card-form-field">
                                        <label for="purchase-description-{{ $card->id }}">Descrição da compra</label>
                                        <input id="purchase-description-{{ $card->id }}" name="description"
                                            maxlength="150" required>
                                    </div>
                                    <div class="card-form-field">
                                        <label for="purchase-value-{{ $card->id }}">Valor informado (R$)</label>
                                        <input id="purchase-value-{{ $card->id }}" name="amount"
                                            inputmode="decimal" required>
                                    </div>
                                    <div class="card-form-field card-form-help">
                                        <input type="hidden" name="recurring" value="0">
                                        <label><input class="permission-checkbox" type="checkbox" name="recurring" value="1" data-recurring> Recorrente mensal</label>
                                    </div>
                                    <div class="card-form-field" data-installment-toggle>
                                        <input type="hidden" name="is_installment" value="0">
                                        <label><input class="permission-checkbox" type="checkbox" name="is_installment" value="1" data-installment> Parcelado</label>
                                    </div>
                                    <fieldset class="card-form-help" data-installment-fields>
                                        <legend>Parcelamento</legend>
                                        <label for="purchase-parts-{{ $card->id }}">Quantidade de parcelas a lançar</label>
                                        <input id="purchase-parts-{{ $card->id }}" name="installments" type="number" min="1" max="120" value="1" required>
                                        <label for="purchase-mode-{{ $card->id }}">Como usar o valor informado?</label>
                                        <select id="purchase-mode-{{ $card->id }}" name="amount_mode">
                                            <option value="total">Dividir valor entre as parcelas</option>
                                            <option value="per_installment">Manter valor em cada parcela</option>
                                        </select>
                                        <p class="field-help">Exemplo: manter R$ 500,00 em 2 parcelas registra R$ 1.000,00. Informe apenas as parcelas restantes; a data abaixo define a primeira fatura conforme o fechamento do cartão.</p>
                                    </fieldset>
                                    <fieldset class="card-form-help" data-recurrence-fields>
                                        <legend>Recorrência mensal</legend>
                                        <input type="hidden" name="has_duration" value="0">
                                        <label><input class="permission-checkbox" type="checkbox" name="has_duration" value="1" data-duration> Deseja informar por quanto tempo será a recorrência?</label>
                                        <div data-duration-fields>
                                            <label for="recurrence-months-{{ $card->id }}">Duração em meses (inclui o primeiro mês)</label>
                                            <input id="recurrence-months-{{ $card->id }}" name="months" type="number" min="1" max="120" value="1" required>
                                        </div>
                                        <p class="field-help">Sem prazo, continua até ser encerrada. Prepare um mês por vez e confira as cobranças ao fechar a fatura. O cadastro não confirma compras nem gera um lote de faturas futuras.</p>
                                    </fieldset>
                                    <div class="card-form-field">
                                        <label for="purchase-date-{{ $card->id }}">Data da compra ou primeira cobrança</label>
                                        <input id="purchase-date-{{ $card->id }}" name="date" type="date"
                                            value="{{ now($w->timezone)->toDateString() }}" required>
                                    </div>
                                    <button>Registrar compra</button>
                                </form>
                            </details>
                        @endif
                        @if($recurrences->get($card->id, collect())->isNotEmpty())
                            <details>
                                <summary><x-finance-icon name="clock" /> Recorrências mensais</summary>
                                <p class="field-help">Cobranças pendentes só entram nos valores da fatura após a conferência. Ajustes feitos na conferência valem apenas para aquele mês.</p>
                                <ul class="installment-list">
                                    @foreach($recurrences->get($card->id, collect()) as $rule)
                                        <li><span>{{ $rule->description }} <small>R$ {{ \App\Services\Finance\Money::format($rule->amount) }} por mês · {{ $rule->months ? $rule->months.' meses' : 'Sem prazo' }} · início {{ \Carbon\CarbonImmutable::parse($rule->starts_on)->format('d/m/Y') }}{{ $rule->ended_on ? ' · Encerrada' : '' }}</small></span>
                                        @if(!$rule->ended_on && $allowed['cards.purchase'] && in_array($card->id, $writableCardIds, true))
                                            <form method="POST" action="{{ route('cards.recurrences.end', $rule->id) }}">@csrf<button>Encerrar próximos meses</button></form>
                                        @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @if($allowed['cards.purchase'] && in_array($card->id, $writableCardIds, true))
                                <form class="card-form-grid" method="POST" action="{{ route('cards.recurrences.prepare', $card) }}">@csrf
                                    <div><label for="prepare-month-{{ $card->id }}">Mês das cobranças</label><input id="prepare-month-{{ $card->id }}" type="month" name="month" value="{{ now($w->timezone)->format('Y-m') }}" max="{{ now($w->timezone)->format('Y-m') }}" required></div>
                                    <button>Preparar mês para conferência</button>
                                </form>
                                @endif
                            </details>
                        @endif
                        @if ($card->created_by === auth()->id() && $card->visibility === 'private')
                            <details>
                                <summary>Autorizações</summary>
                                <form class="card-form-grid" method="POST"
                                    action="{{ route('cards.grant', $card) }}">@csrf
                                    <div class="card-form-field">
                                        <label for="card-member-{{ $card->id }}">Membro</label>
                                        <select id="card-member-{{ $card->id }}" name="user_id">
                                            @foreach ($members as $member)
                                                <option value="{{ $member->user_id }}">{{ $member->user->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="card-form-field">
                                        <label for="card-access-{{ $card->id }}">Acesso</label>
                                        <select id="card-access-{{ $card->id }}" name="can_manage">
                                            <option value="0">Leitura</option>
                                            <option value="1">Leitura e gestão, conforme permissões</option>
                                        </select>
                                    </div>
                                    <div class="card-form-field">
                                        <label for="card-password-{{ $card->id }}">Sua senha</label>
                                        <input id="card-password-{{ $card->id }}" name="current_password"
                                            type="password" autocomplete="current-password" required>
                                    </div>
                                    <button>Autorizar</button>
                                </form>
                                @foreach ($grants->get($card->id, collect()) as $grant)
                                    <form class="card-form-grid" method="POST"
                                        action="{{ route('cards.revoke', [$card, $grant->id]) }}">@csrf
                                        @method('DELETE')
                                        <p>{{ $grant->name }}</p>
                                        <div class="card-form-field">
                                            <label for="card-revoke-{{ $card->id }}-{{ $grant->id }}">Sua senha</label>
                                            <input id="card-revoke-{{ $card->id }}-{{ $grant->id }}"
                                                name="current_password" type="password"
                                                autocomplete="current-password" required>
                                        </div>
                                        <button>Revogar acesso</button>
                                    </form>
                                @endforeach
                            </details>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        {{ $cards->withQueryString()->links() }}

        <div class="statements-section">
            <header class="page-heading">
                <div>
                    <p class="eyebrow">{{ $w->name }} · Cartões</p>
                    <h2 class="form-title">Faturas</h2>
                </div>
            </header>
            <div class="statements-grid">
                @foreach ($statements as $statement)
                    <article class="account-ledger statement-panel">
                        <header class="account-heading statement-heading">
                            <div>
                                <p class="eyebrow">Fatura {{ $statement->id }}</p>
                                <h3>{{ $statement->card_name }}</h3>
                            </div>
                            <span class="transaction-status {{ match ($statement->status) {
                                'Paga' => 'status-posted',
                                'Vencida' => 'status-cancelled',
                                default => 'status-planned',
                            } }}">
                                {{ $statement->status }}
                            </span>
                        </header>
                        <div class="statement-content">
                            <p class="field-help">Fechamento:
                                {{ \Carbon\CarbonImmutable::parse($statement->closing_date)->format('d/m/Y') }};
                                vencimento:
                                {{ \Carbon\CarbonImmutable::parse($statement->due_date)->format('d/m/Y') }}</p>
                            <div class="statement-balances">
                                <div>
                                    <span>Total</span>
                                    <strong>R$ {{ \App\Services\Finance\Money::format($statement->total) }}</strong>
                                </div>
                                <div>
                                    <span>Pago</span>
                                    <strong>R$ {{ \App\Services\Finance\Money::format($statement->paid) }}</strong>
                                </div>
                                <div>
                                    <span>Restante</span>
                                    <strong>R$ {{ \App\Services\Finance\Money::format($statement->remaining) }}</strong>
                                </div>
                            </div>
                            <h4 class="installments-title">Compras e parcelas</h4>
                            <ul class="installment-list">
                                @foreach ($installments->get($statement->id, collect()) as $part)
                                    <li>
                                        <span>{{ $part->description }} <small>Parcela {{ $part->number }}/{{ $part->installments }}</small></span>
                                        <strong>R$ {{ \App\Services\Finance\Money::format($part->amount) }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                            @if($statement->closed_at)
                                <p class="notice">Fatura conferida e fechada. Novas compras não podem ser incluídas.</p>
                            @else
                                <div class="notice">{{ count($pending[$statement->id]) }} cobrança(s) recorrente(s) para conferir, ainda fora dos totais. A fatura exige fechamento manual{{ $statement->closing_date <= now($w->timezone)->toDateString() ? ' e já pode ser conferida.' : ' a partir da data de fechamento.' }}</div>
                                @if($allowed['cards.purchase'] && in_array($statement->card_id, $writableCardIds, true))
                                <details class="statement-review">
                                    <summary>Conferir recorrências e fechar fatura</summary>
                                    <form method="POST" action="{{ route('cards.close', $statement->id) }}">@csrf
                                        <p class="field-help">Confira todas as compras. Desmarque cobranças que não ocorreram ou ajuste o valor deste mês. Desmarcar preserva a recorrência para os próximos meses.</p>
                                        @foreach($pending[$statement->id] as $key => $charge)
                                            <fieldset><legend>{{ $charge['description'] }} · {{ \Carbon\CarbonImmutable::parse($charge['date'])->format('d/m/Y') }}</legend>
                                                <input type="hidden" name="reviews[{{ $key }}][include]" value="0">
                                                <label><input class="permission-checkbox" type="checkbox" name="reviews[{{ $key }}][include]" value="1" checked> Incluir cobrança nesta fatura</label>
                                                <label for="review-amount-{{ $statement->id }}-{{ $key }}">Valor da cobrança (R$)</label>
                                                <input id="review-amount-{{ $statement->id }}-{{ $key }}" name="reviews[{{ $key }}][amount]" value="{{ $charge['amount'] }}" inputmode="decimal" required>
                                            </fieldset>
                                        @endforeach
                                        <label><input class="permission-checkbox" name="confirm_review" type="checkbox" value="1" required> Conferi as compras e as recorrências desta fatura.</label>
                                        <button @disabled($statement->closing_date > now($w->timezone)->toDateString())>Conferir e fechar fatura</button>
                                    </form>
                                </details>
                                @endif
                            @endif
                            @if($reviews->get($statement->id, collect())->where('status', 'skipped')->isNotEmpty())
                                <p class="field-help">{{ $reviews->get($statement->id)->where('status', 'skipped')->count() }} cobrança(s) recorrente(s) desconsiderada(s) nesta conferência; histórico preservado.</p>
                            @endif
                            @if (bccomp($statement->remaining, '0', 2) > 0 &&
                                    $allowed['cards.pay'] &&
                                    in_array($statement->card_id, $writableCardIds, true) &&
                                    $allowed['transactions.create'] &&
                                    $accounts->isNotEmpty())
                                <details class="statement-payment">
                                    <summary>Registrar pagamento</summary>
                                    <form class="card-form-grid" method="POST"
                                        action="{{ route('cards.pay', $statement->id) }}">@csrf
                                        <input type="hidden" name="idempotency_key"
                                            value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                        <div class="card-form-field">
                                            <label for="payment-account-{{ $statement->id }}">Conta de pagamento</label>
                                            <select id="payment-account-{{ $statement->id }}" name="account_id">
                                                @foreach ($accounts as $a)
                                                    <option value="{{ $a->id }}">{{ $a->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="card-form-field">
                                            <label for="payment-amount-{{ $statement->id }}">Valor pago (R$)</label>
                                            <input id="payment-amount-{{ $statement->id }}" name="amount"
                                                value="{{ $statement->remaining }}" inputmode="decimal" required>
                                        </div>
                                        <div class="card-form-field">
                                            <label for="payment-date-{{ $statement->id }}">Data do pagamento</label>
                                            <input id="payment-date-{{ $statement->id }}" name="date" type="date"
                                                value="{{ now($w->timezone)->toDateString() }}" required>
                                        </div>
                                        <button>Confirmar pagamento</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $statements->withQueryString()->links() }}
        </div>

        <nav class="form-links"><a href="{{ route('dashboard') }}">Minha área</a></nav>
    </section>
</x-layout>
