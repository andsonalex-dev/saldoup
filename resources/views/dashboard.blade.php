<x-layout title="Visão geral">
    <section class="dashboard-panel" aria-labelledby="page-title">
        <div class="page-heading">
            <div><p class="eyebrow">Seu dinheiro, com clareza</p><h1 id="page-title" class="form-title">Olá, {{ auth()->user()->name }}.</h1><p class="field-help">Acompanhe a organização financeira do seu espaço.</p></div>
            @if($workspace && $allowed['transactions.create'])<a class="button" href="{{ route('finance.index') }}#new-transaction">+ Novo lançamento</a>@endif
        </div>
        <x-form-feedback />
        @if ($workspace)
            <div class="dashboard-layout">
                <div class="dashboard-content">
                    <div class="setup-card">
                        <div><span class="badge">{{ $workspace->name }}</span><h2>Suas finanças em um só lugar</h2><p>Organize suas contas, acompanhe os lançamentos e mantenha as permissões da família em dia.</p></div>
                        <nav class="setup-links" aria-label="Organizar espaço">
                            @if($allowed['accounts.view'])<a href="{{ route('finance.index') }}">Contas e lançamentos <span aria-hidden="true">→</span></a>@endif
                            @if($allowed['cards.view'])<a href="{{ route('cards.index') }}">Cartões e faturas <span aria-hidden="true">→</span></a>@endif
                            @if($allowed['members.manage'])<a href="{{ route('members.index', $workspace) }}">Membros e permissões <span aria-hidden="true">→</span></a>@endif
                            <a href="{{ route('workspaces.show', $workspace) }}">Configurações do espaço <span aria-hidden="true">→</span></a>
                        </nav>
                    </div>
                    <div class="period-heading"><h2>{{ $scope === 'shared' ? 'Visão mensal compartilhada' : 'Minha visão mensal' }}</h2><form class="month-filter dashboard-filters" method="GET" action="{{ route('dashboard') }}"><label for="dashboard-scope">Visão</label><select id="dashboard-scope" name="scope"><option value="personal" @selected($scope === 'personal')>Todos os recursos autorizados</option><option value="shared" @selected($scope === 'shared')>Somente compartilhados</option></select><label for="dashboard-month">Mês</label><input id="dashboard-month" type="month" name="month" value="{{ $summary['month'] }}" required><button>Ver mês</button></form></div>
                    <div class="monthly-overview">
                        @if($summary['balance'] !== null)
                            <article class="metric-card metric-featured"><h3>Saldo atual</h3><p class="metric-value"><span>R$</span> {{ \App\Services\Finance\Money::format($summary['balance']) }}</p><p class="field-help">Efetivado nas contas autorizadas</p></article>
                        @endif
                        @if($summary['income'] !== null)
                            <article class="metric-card monthly-totals">
                                @foreach(['income' => 'Receitas do mês', 'expense' => 'Despesas do mês'] as $key => $label)
                                    <div><h3>{{ $label }}</h3><p class="metric-value money-{{ $key }}"><span>R$</span> {{ \App\Services\Finance\Money::format($summary[$key]) }}</p><p class="field-help">Efetivadas, líquidas de estornos</p></div>
                                @endforeach
                            </article>
                        @endif
                    </div>
                    <div class="metrics-grid monthly-planned">
                        @foreach(['expected_income' => ['A receber', 'Receitas previstas no mês', 'down'], 'expected_expense' => ['A pagar', 'Despesas previstas no mês', 'up'], 'projected' => ['Saldo projetado', 'Saldo atual + previstos do mês', 'clock']] as $key => [$label, $help, $icon])
                            @if($summary[$key] !== null)<article class="metric-card"><x-finance-icon :name="$icon" /><h3>{{ $label }}</h3><p class="metric-value"><span>R$</span> {{ \App\Services\Finance\Money::format($summary[$key]) }}</p><p class="field-help">{{ $help }}</p></article>@endif
                        @endforeach
                    </div>
                    <div class="monthly-details">
                        @if($summary['balance'] !== null)
                            <article class="metric-card account-balances"><h3>Saldo das contas</h3>
                                @forelse($summary['accounts'] as $account)
                                    <div class="account-balance-row"><span>{{ $account['name'] }}</span><strong>R$ {{ \App\Services\Finance\Money::format($account['balance']) }}</strong></div>
                                @empty<p class="field-help">Nenhuma conta disponível nesta visão.</p>@endforelse
                            </article>
                        @endif
                        @if($summary['expense_categories'] !== null)
                            <article class="metric-card category-expenses"><h3>Despesas por categorias <small>no mês</small></h3>
                                @if(count($summary['expense_categories']))
                                    @php
                                        $colors = ['#009fe8', '#ed9000', '#00a65a', '#8e56cc', '#e74630', '#14858c', '#be4185'];
                                        $offset = '0';
                                    @endphp
                                    <div class="category-chart-layout">
                                        <ul class="category-legend">
                                            @foreach($summary['expense_categories'] as $category)
                                                <li style="--category-color: {{ $colors[$loop->index % count($colors)] }}"><span>{{ $category['name'] }}<small>{{ str_replace('.', ',', bcadd($category['percentage'], '0', 1)) }}% · R$ {{ \App\Services\Finance\Money::format($category['amount']) }}</small></span></li>
                                            @endforeach
                                        </ul>
                                        <svg class="expense-donut" viewBox="0 0 42 42" role="img" aria-label="Distribuição das despesas positivas por categoria; valores na legenda">
                                            <circle cx="21" cy="21" r="15.91549431" fill="none" stroke="#ececf0" stroke-width="4" />
                                            @foreach($summary['expense_categories'] as $category)
                                                <circle cx="21" cy="21" r="15.91549431" fill="none" stroke="{{ $colors[$loop->index % count($colors)] }}" stroke-width="4" stroke-dasharray="{{ $category['percentage'] }} {{ bcsub('100', $category['percentage'], 4) }}" stroke-dashoffset="{{ bcsub('25', $offset, 4) }}"><title>{{ $category['name'] }}: R$ {{ \App\Services\Finance\Money::format($category['amount']) }}</title></circle>
                                                @php $offset = bcadd($offset, $category['percentage'], 4); @endphp
                                            @endforeach
                                        </svg>
                                    </div>
                                @else<p class="category-empty">Nenhuma despesa efetivada neste mês.</p>@endif
                                <p class="field-help">Despesas das contas, líquidas de estornos. Compras no cartão são exibidas separadamente. Valores negativos aparecem na legenda; a rosca considera apenas valores positivos.</p>
                            </article>
                        @endif
                    </div>
                    <div class="card-overview">
                        @foreach(['card_outstanding'=>['Faturas a pagar','Saldo ainda não pago das faturas com vencimento no mês'], 'card_purchases'=>['Compras no cartão','Total das compras realizadas no mês, na data da compra'], 'cash_card_payments'=>['Pagamentos de faturas','Saídas de caixa efetivadas no mês']] as $key=>$metric)
                            @if($summary[$key] !== null)<article class="metric-card"><h3>{{ $metric[0] }}</h3><p class="metric-value"><span>R$</span> {{ \App\Services\Finance\Money::format($summary[$key]) }}</p><p class="field-help">{{ $metric[1] }}</p></article>@endif
                        @endforeach
                    </div>
                </div>
                <aside class="dashboard-guide" aria-labelledby="guide-title">
                    <p class="eyebrow">Guia do painel</p><h2 id="guide-title">Entenda seus números</h2>
                    <div class="guide-item"><h3>Privacidade preservada</h3><p>@if($scope === 'shared')Somente registros compartilhados autorizados. Contas e cartões privados ficam fora destes indicadores, mesmo que você tenha autorização para vê-los.@elseEsta visão reúne todos os recursos que você pode visualizar neste espaço: compartilhados, seus privados e privados com autorização explícita. Cada membro vê os indicadores conforme seu próprio acesso; estes totais não representam o orçamento compartilhado da família.@endif</p></div>
                    <div class="guide-item"><h3>Saldo efetivado</h3><p>Saldo inicial + entradas efetivadas − saídas efetivadas. Transferências internas não são receitas ou despesas.</p></div>
                    <div class="guide-item"><h3>Previsão do mês</h3><p>Saldo atual mais receitas previstas menos despesas previstas no mês. Faturas pendentes são exibidas separadamente e ainda não integram automaticamente a previsão de caixa.</p></div>
                    <div class="guide-item"><h3>Compras e pagamentos</h3><p>Pagamentos de cartão não entram novamente nas despesas de consumo.</p></div>
                    <a class="guide-link" href="{{ route('workspaces.index') }}">Trocar espaço financeiro →</a>
                </aside>
            </div>
        @else
            <div class="setup-card"><div><h2>Vamos organizar suas finanças?</h2><p>Crie ou escolha seu espaço financeiro para começar.</p><a class="button" href="{{ route('workspaces.index') }}">Escolher espaço financeiro</a></div></div>
        @endif
    </section>
</x-layout>
