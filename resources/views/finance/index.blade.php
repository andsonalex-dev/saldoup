<x-layout title="Contas e lançamentos">
    <section class="workspace-panel finance-page">
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ $workspace->name }} · Finanças</p>
                <h1 class="form-title">Contas e lançamentos</h1>
                <p class="field-help">Seu dinheiro, organizado por conta.</p>
            </div>
            @if ($allowed['accounts.create'])
                <details id="create-account" class="create-account" @if ($errors->any() && old('opening_balance') !== null) open @endif>
                    <summary class="button"><x-finance-icon name="plus" /> Criar nova conta</summary>
                    <form class="finance-form" method="POST" action="{{ route('finance.accounts.store') }}">@csrf<label
                            for="name">Nome</label><input id="name" name="name" maxlength="100"
                            required><label for="type">Tipo</label><select id="type" name="type">
                            <option value="checking">Conta corrente</option>
                            <option value="savings">Poupança</option>
                            <option value="cash">Espécie</option>
                            <option value="investment">Investimento — saldo manual</option>
                        </select><label for="visibility">Visibilidade</label><select id="visibility" name="visibility">
                            <option value="private">Privada</option>
                            <option value="shared">Compartilhada</option>
                        </select><label for="opening">Saldo inicial (R$)</label><input id="opening"
                            name="opening_balance" inputmode="decimal" value="0,00" required><button>Criar
                            conta</button></form>
                </details>
            @endif

        </header>
        <x-form-feedback />
        @if ($activeAccount)
            <div class="account-ledger">
                <header class="account-heading">
                    <form method="GET" action="{{ route('finance.index') }}" class="account-picker">
                        <x-finance-icon name="bank" />
                        <div><label for="active-account">Conta ativa</label><select id="active-account" name="account">
                                @if (!$accounts->contains('id', $activeAccount->id))
                                    <option value="{{ $activeAccount->id }}" selected>{{ $activeAccount->name }}
                                    </option>
                                @endif
                                @foreach ($accounts as $a)
                                    <option value="{{ $a->id }}" @selected($activeAccount->id === $a->id)>{{ $a->name }}
                                    </option>
                                @endforeach
                            </select></div>
                        <input type="hidden" name="month" value="{{ $month }}"><button
                            type="submit">Selecionar</button>
                    </form>
                    <form method="GET" action="{{ route('finance.index') }}" class="month-filter">
                        <input type="hidden" name="account" value="{{ $activeAccount->id }}">
                        <label for="ledger-month">Período</label><input id="ledger-month" name="month" type="month"
                            value="{{ $month }}" required><button>Consultar</button>
                    </form>
                    <span class="badge">{{ $activeAccount->visibility === 'private' ? 'Privada' : 'Compartilhada' }} ·
                        BRL</span>
                </header>
                <div class="account-actions">
                    @if ($allowed['transactions.create'] && in_array($activeAccount->id, $writableAccountIds, true))
                        <details>
                            <summary><x-finance-icon name="tag" /> Categorias</summary>
                            <p class="field-help">Categorias padrão do espaço e categorias personalizadas. A categoria
                                não altera o tipo do lançamento.</p>
                            <div class="category-list">
                                @foreach ($categories as $c)
                                    <span class="badge">{{ $c->name }}</span>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('finance.categories.store') }}">@csrf<label
                                    for="category-name">Nome da categoria</label><input id="category-name"
                                    name="name" maxlength="100" required><button>Criar categoria</button></form>
                        </details>
                        <details id="new-transaction" @if ($errors->any() && old('status') !== null) open @endif>
                            <summary><x-finance-icon name="plus" /> Novo lançamento</summary>
                            <form class="transaction-form" method="POST" action="{{ route('finance.transactions.store') }}">@csrf<input
                                    type="hidden" name="idempotency_key"
                                    value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}"><input
                                    type="hidden" name="account_id" value="{{ $activeAccount->id }}">
                                <p class="field-help transaction-account">Conta: {{ $activeAccount->name }}</p>
                                <div class="transaction-form-grid">
                                    <fieldset class="transaction-choice">
                                        <legend>Tipo</legend>
                                        <div class="transaction-choice-options">
                                            <label><input type="radio" name="type" value="income" @checked(old('type', 'income') === 'income') required> Receita</label>
                                            <label><input type="radio" name="type" value="expense" @checked(old('type', 'income') === 'expense')> Despesa</label>
                                        </div>
                                    </fieldset>
                                    <fieldset class="transaction-choice">
                                        <legend>Situação</legend>
                                        <div class="transaction-choice-options">
                                            <label><input type="radio" name="status" value="planned" @checked(old('status', 'planned') === 'planned') required> Previsto</label>
                                            <label><input type="radio" name="status" value="posted" @checked(old('status', 'planned') === 'posted')> Efetivado</label>
                                        </div>
                                    </fieldset>
                                    <div class="transaction-field">
                                        <label for="tx-category">Categoria</label>
                                        <select id="tx-category" name="category_id">
                                            <option value="">Sem categoria</option>
                                            @foreach ($categories as $c)
                                                <option value="{{ $c->id }}" @selected((string) old('category_id') === (string) $c->id)>
                                                    {{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="transaction-field">
                                        <label for="tx-description">Descrição</label>
                                        <input id="tx-description" name="description" value="{{ old('description') }}" maxlength="150" required>
                                    </div>
                                    <div class="transaction-field">
                                        <label for="tx-amount">Valor (R$)</label>
                                        <input id="tx-amount" name="amount" value="{{ old('amount') }}" inputmode="decimal" required>
                                    </div>
                                    <div class="transaction-field">
                                        <label for="tx-date">Data</label>
                                        <input id="tx-date" name="date" type="date"
                                            value="{{ old('date', now($workspace->timezone)->toDateString()) }}" required>
                                    </div>
                                    <button>Registrar lançamento</button>
                                </div>
                            </form>
                        </details>
                        <details>
                            <summary><x-finance-icon name="clock" /> Recorrências</summary>
                            <form method="POST" action="{{ route('finance.recurrences.store') }}">@csrf<input
                                    type="hidden" name="idempotency_key"
                                    value="{{ (string) \Illuminate\Support\Str::uuid() }}"><input type="hidden"
                                    name="account_id" value="{{ $activeAccount->id }}">
                                <p class="field-help">Conta: {{ $activeAccount->name }}</p><label
                                    for="recurrence-type">Tipo</label><select id="recurrence-type" name="type">
                                    <option value="expense">Despesa</option>
                                    <option value="income">Receita</option>
                                </select><label for="recurrence-description">Descrição</label><input
                                    id="recurrence-description" name="description" maxlength="150" required><label
                                    for="recurrence-amount">Valor por ocorrência (R$)</label><input
                                    id="recurrence-amount" name="amount" inputmode="decimal" required><label
                                    for="recurrence-date">Primeira data</label><input id="recurrence-date"
                                    name="date" type="date" required><label for="recurrence-until">Gerar
                                    até</label><input id="recurrence-until" name="until" type="date"
                                    required><label for="recurrence-frequency">Frequência</label><select
                                    id="recurrence-frequency" name="frequency">
                                    <option value="monthly">Mensal</option>
                                    <option value="weekly">Semanal</option>
                                </select>
                                <p class="field-help">Geração manual de até 120 previstos por lote. Nenhum será
                                    efetivado automaticamente.</p><button>Gerar previstos</button>
                            </form>
                        </details>
                        <details>
                            <summary><x-finance-icon name="transfer" /> Transferir entre contas</summary>
                            <form method="POST" action="{{ route('finance.transfers.store') }}">@csrf<input
                                    type="hidden" name="idempotency_key"
                                    value="{{ (string) \Illuminate\Support\Str::uuid() }}"><input type="hidden"
                                    name="from_account_id" value="{{ $activeAccount->id }}">
                                <p>Origem: {{ $activeAccount->name }}</p>
                                @foreach (['to_account_id' => 'Destino'] as $field => $label)
                                    <label for="{{ $field }}">{{ $label }}</label><select
                                        id="{{ $field }}" name="{{ $field }}">
                                        @foreach ($writableAccounts->where('id', '!=', $activeAccount->id) as $a)
<option value="{{ $a->id }}">{{ $a->name }}</option>
@endforeach
</select>
@endforeach
<label for="transfer-amount">
Valor (R$)</label><input id="transfer-amount" name="amount" inputmode="decimal" required><label for="transfer-date">Data</label><input id="transfer-date" name="date" type="date" value="{{ now($workspace->timezone)->toDateString() }}" required><button>Transferir</button></form></details>@endif

            <details class="account-settings"><summary><x-finance-icon name="settings" /> Configurações da conta</summary><div class="finance-settings">
                @php($account = $activeAccount)
                @if ($allowed['accounts.update'] && in_array($account->id, $writableAccountIds, true))
<form method="POST" action="{{ route('finance.accounts.update', $account) }}">@csrf @method('PATCH')<label for="account-name-{{ $account->id }}">Nome</label><input id="account-name-{{ $account->id }}" name="name" value="{{ $account->name }}" maxlength="100" required><button>Renomear conta</button></form>
@endif
@if ($allowed['accounts.adjust'] && in_array($account->id, $writableAccountIds, true))
<details><summary>Informar saldo atual (ajuste manual)</summary><form method="POST" action="{{ route('finance.accounts.adjust', $account) }}">@csrf<input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><label for="target-balance-{{ $account->id }}">Saldo atual informado (R$)</label><input id="target-balance-{{ $account->id }}" name="target_balance" inputmode="decimal" required><label for="balance-password-{{ $account->id }}">Sua senha para confirmar</label><input id="balance-password-{{ $account->id }}" name="current_password" type="password" autocomplete="current-password" required><p class="field-help">Registra a diferença como ajuste identificado. Receitas, despesas e saldo inicial anteriores serão preservados.</p><button>Registrar saldo informado</button></form></details>
@endif
@if ($account->created_by === auth()->id() && $account->visibility === 'private')
<details><summary>Autorizar acesso a esta conta privada</summary><form method="POST" action="{{ route('finance.accounts.grant', $account) }}">@csrf<label for="grant-user-{{ $account->id }}">Membro</label><select id="grant-user-{{ $account->id }}" name="user_id">
@foreach ($members as $member)
<option value="{{ $member->user_id }}">{{ $member->user->name }}</option>
@endforeach
</select>
<label for="grant-mode-{{ $account->id }}">Acesso autorizado</label><select id="grant-mode-{{ $account->id }}" name="can_manage"><option value="0">Somente leitura</option><option value="1">Leitura e gestão, conforme permissões do membro</option></select><label for="grant-password-{{ $account->id }}">Sua senha</label><input id="grant-password-{{ $account->id }}" name="current_password" type="password" autocomplete="current-password" required><button>Autorizar</button></form>
@foreach ($authorizations->get($account->id, collect()) as $grant)
<form method="POST" action="{{ route('finance.accounts.revoke', [$account, $grant->id]) }}">@csrf @method('DELETE')<p>{{ $grant->name }}</p><label for="revoke-password-{{ $account->id }}-{{ $grant->id }}">Sua senha para revogar</label><input id="revoke-password-{{ $account->id }}-{{ $grant->id }}" name="current_password" type="password" required autocomplete="current-password"><button>Revogar acesso</button></form>
@endforeach
</details>
@endif

            </div></details>
        </div>
        <nav class="ledger-tabs" aria-label="Filtrar lançamentos">
            @foreach (['all' => ['list', 'Todos'], 'income' => ['down', 'Receitas'], 'expense' => ['up', 'Despesas'], 'transfers' => ['transfer', 'Transferências']] as $key => [$icon, $label])
<a href="{{ route('finance.index', ['account' => $activeAccount->id, 'month' => $month, 'filter' => $key, 'search' => $search]) }}" @if ($filter === $key) aria-current="page" @endif><x-finance-icon :name="$icon" />{{ $label }}</a>
 @endforeach
                                            </nav>
                                            @if ($transactions)
                                            <form method="GET" action="{{ route('finance.index') }}"
                                            class="ledger-search">
                                            <input type="hidden" name="account"
                                            value="{{ $activeAccount->id }}"><input type="hidden"
                                            name="month" value="{{ $month }}"><input type="hidden"
                                            name="filter" value="{{ $filter }}">
                                            <label for="ledger-search">Pesquisar descrição</label><input
                                            id="ledger-search" name="search" value="{{ $search }}"
                                            maxlength="150"
                                            placeholder="Buscar nesta conta"><button>Pesquisar</button>
                                            </form>
                                            <div class="ledger-table-scroll"><table class="ledger-table">
                                            <caption>Lançamentos de {{ $activeAccount->name }} ·
                                            {{ $period->format('m/Y') }}</caption>
                                            <thead><tr><th scope="col">Tipo</th>
                                                <th scope="col">Data</th>
                                                <th scope="col">Descrição</th>
                                                <th scope="col">Valor</th>
                                                <th scope="col">Situação</th>
                                                <th scope="col">Ações</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @forelse($transactions as $tx)
                                            @php($incoming = in_array($tx->type, ['income', 'transfer_in', 'adjustment_in'], true))
                                            @php($typeLabel = ['income' => 'Receita', 'expense' => 'Despesa', 'transfer_in' => 'Transferência de entrada', 'transfer_out' => 'Transferência de saída', 'card_payment' => 'Pagamento de cartão (saída de caixa)', 'adjustment_in' => 'Ajuste de entrada', 'adjustment_out' => 'Ajuste de saída'][$tx->type])
                                            <tr>
                                            <td><span
                                            class="movement-type {{ $incoming ? 'money-in' : 'money-out' }}"><x-finance-icon
                                            :name="$incoming ? 'down' : 'up'"
                                            /><span>{{ $typeLabel }}</span></span></td>
                                            <td>{{ $tx->date->format('d/m/Y') }}</td>
                                            <td><strong>{{ $tx->description }}</strong>
                                            @if ($tx->reversal_of)
                                            <span class="badge">Estorno</span>
                                        @endif @if ($tx->expected_date)
                                        <small>Data prevista original:
                                        {{ $tx->expected_date->format('d/m/Y') }}</small>
                                @endif
                                </td>
                                <td
                                class="ledger-amount {{ $incoming ? 'money-in' : 'money-out' }}">{{ $incoming ? '+' : '−' }}
                                R$ {{ \App\Services\Finance\Money::format($tx->amount) }}</td>
                                <td><span
                                class="transaction-status status-{{ $tx->status }}">{{ ['planned' => 'Previsto', 'posted' => 'Efetivado', 'cancelled' => 'Cancelado'][$tx->status] }}</span></td>
                                <td>
                                @if (
                                    !$tx->transfer_id &&
                                        !$tx->reversal_of &&
                                        !$tx->statement_id &&
                                        in_array($tx->type, ['income', 'expense'], true) &&
                                        $allowed['transactions.reverse'] &&
                                        in_array($tx->account_id, $writableAccountIds, true) &&
                                        $tx->status !== 'cancelled')
                                <details><summary>Opções<span class="sr-only"> de
                                {{ $tx->description }}</span></summary><form method="POST"
                                action="{{ route('finance.transactions.status', $tx) }}">@csrf
                                @if ($tx->status === 'planned')
                                <label for="actual-date-{{ $tx->id }}">Data efetiva ao
                                efetivar</label><input id="actual-date-{{ $tx->id }}" name="date"
                                type="date" value="{{ now($workspace->timezone)->toDateString() }}"><button
                                name="action" value="post">Efetivar</button><button name="action"
                                value="cancel">Cancelar previsto</button>
                            @elseif($tx->status === 'posted')
                                <button name="action" value="reverse">Estornar</button>
                    @endif
                    </form></details>
                @else<span aria-label="Sem ações disponíveis">—</span>
        @endif
        </td>
        </tr>
    @empty<tr><td colspan="6" class="ledger-empty">Nenhum lançamento neste período para os filtros
        selecionados.</td></tr>
        @endforelse
        </tbody>
        </table></div>
        <div class="ledger-pagination">{{ $transactions->links() }}</div>
    @else<p class="ledger-empty">Seu perfil não possui permissão para visualizar lançamentos.</p>
        @endif
        <footer class="account-balances">
        <div><span>Saldo efetivado atual</span><strong>R$
        {{ \App\Services\Finance\Money::format($ledger->balance($activeAccount)) }}</strong></div>
        <div><span>Saldo projetado · todos os previstos</span><strong>R$
        {{ \App\Services\Finance\Money::format($ledger->balance($activeAccount, true)) }}</strong></div>
        <p class="field-help">Saldos da conta inteira, independentes do período e dos filtros. Previstos não
        alteram o saldo efetivado.</p>
        </footer>
        </div>
        {{ $accounts->appends(['month' => $month])->links() }}
    @else<div class="workspace-card ledger-empty"><x-finance-icon name="bank" /><h2>Sua
        organização começa com uma conta</h2><p>Crie uma conta bancária, poupança ou carteira para
        acompanhar suas entradas e saídas.</p></div>@endif
        <nav class="form-links"><a href="{{ route('dashboard') }}">Minha área</a><a
        href="{{ route('workspaces.index') }}">Trocar espaço</a></nav>
        </section>
        </x-layout>)
