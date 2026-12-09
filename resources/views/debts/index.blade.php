<x-layout title="Dívidas">
    <section class="workspace-panel finance-page">
        <header class="page-heading">
            <div><p class="eyebrow">{{ $workspace->name }} · Planejamento</p><h1 class="form-title">Dívidas</h1><p class="field-help">Acompanhe seus saldos informados e preserve o histórico.</p></div>
            @if($allowed['debts.create'])<a class="button" href="#new-debt">+ Cadastrar dívida</a>@endif
        </header>
        <x-form-feedback />
        <p class="notice">Os registros são informados por você. Não alteram contas, faturas ou previsão de caixa e não substituem o demonstrativo do credor.</p>
        <div class="debt-table-scroll">
            <table class="debt-table">
                <caption class="sr-only">Dívidas pessoais próprias e familiares autorizadas</caption>
                <thead><tr><th scope="col">Dívida / credor</th><th scope="col">Natureza</th><th scope="col">Visibilidade</th><th scope="col">Último saldo informado</th><th scope="col">Situação informada</th><th scope="col">Histórico</th></tr></thead>
                <tbody>
                    @forelse($debts as $debt)
                        <tr>
                            <td><strong>{{ $debt->name }}</strong><small>{{ $debt->creditor }}</small></td>
                            <td>{{ $debt->kindLabel() }}</td>
                            <td><span class="badge">{{ $debt->visibility === 'shared' ? 'Familiar' : 'Pessoal' }}</span></td>
                            <td>@if($debt->latestBalance)R$ {{ \App\Services\Finance\Money::format($debt->latestBalance->amount) }}<small>Em {{ $debt->latestBalance->as_of->format('d/m/Y') }}</small>@else Sem saldo informado @endif</td>
                            <td>@if($debt->latestBalance){{ $debt->latestBalance->is_overdue ? 'Em atraso' : 'Sem atraso informado' }}@else Não informada @endif</td>
                            <td><a href="{{ route('debts.show', $debt) }}">Ver dívida <span class="sr-only">{{ $debt->name }}</span></a></td>
                        </tr>
                    @empty<tr><td colspan="6">Nenhuma dívida disponível nesta visão.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        {{ $debts->links() }}
        @if($allowed['debts.create'])
            <section class="metric-card debt-create" id="new-debt" aria-labelledby="new-debt-title">
                <h2 id="new-debt-title">Cadastrar dívida</h2>
                <form method="POST" action="{{ route('debts.store') }}" class="debt-form" data-debt-type>
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                    <div><label for="debt-name">Nome da dívida</label><input id="debt-name" name="name" maxlength="150" value="{{ old('name') }}" placeholder="Ex.: empréstimo para reforma" required></div>
                    <div><label for="debt-creditor">Credor (pessoa ou instituição)</label><input id="debt-creditor" name="creditor" placeholder="Nome da pessoa ou instituição" maxlength="150" value="{{ old('creditor') }}" required></div>
                    <div><label for="debt-kind">Natureza</label><select id="debt-kind" name="kind" data-debt-kind>@foreach(\App\Models\Debt::KINDS as $key => $label)<option value="{{ $key }}" @selected(old('kind', 'bank_loan') === $key)>{{ $label }}</option>@endforeach</select></div>
                    <div class="debt-full-width" data-custom-debt-kind>
                        <label for="debt-kind-detail">Tipo da dívida</label>
                        <input id="debt-kind-detail" name="kind_detail" maxlength="100" value="{{ old('kind_detail') }}" placeholder="Ex.: empréstimo de parente, amigo ou credor particular" aria-describedby="debt-kind-help" @required(old('kind') === 'other')>
                        <p class="field-help" id="debt-kind-help">Preencha ao selecionar Outros. Não é necessário ter conta ou cartão cadastrado.</p>
                    </div>
                    <div><label for="debt-origin">Data de origem (opcional)</label><input id="debt-origin" name="originated_on" type="date" value="{{ old('originated_on') }}" max="{{ $today }}"></div>
                    <div class="debt-full-width"><label for="debt-original">Valor original conhecido (R$, opcional)</label><input id="debt-original" name="original_amount" inputmode="decimal" value="{{ old('original_amount') }}" placeholder="Ex.: 1500,00"><p class="field-help">Deixe em branco se não souber. Informe o valor em reais. O valor não será estimado a partir do saldo atual.</p></div>
                    <div><label for="debt-account">Vincular conta (opcional)</label><select id="debt-account" name="account_id"><option value="">Sem vínculo com conta</option>@foreach($accounts as $account)<option value="{{ $account->id }}" @selected((string) old('account_id') === (string) $account->id)>{{ $account->name }}</option>@endforeach</select></div>
                    <div><label for="debt-card">Vincular cartão (opcional)</label><select id="debt-card" name="card_id"><option value="">Sem vínculo com cartão</option>@foreach($cards as $card)<option value="{{ $card->id }}" @selected((string) old('card_id') === (string) $card->id)>{{ $card->name }}</option>@endforeach</select></div>
                    <p class="field-help debt-full-width">Escolha no máximo um vínculo. A associação é apenas informativa e não inclui automaticamente a dívida nas faturas. Consignados não geram novo desconto em folha.</p>
                    <div class="debt-full-width"><input type="hidden" name="shared" value="0"><label class="debt-checkbox" for="debt-shared"><input id="debt-shared" type="checkbox" name="shared" value="1" @checked(old('shared'))> <span>Compartilhar com a família</span></label><p class="field-help">Desmarcado: pessoal, visível somente para você. Marcado: visível aos membros com permissão de consultar dívidas. O vínculo também precisa ser compartilhado.</p></div>
                    @include('debts._balance-fields', ['prefix' => 'initial'])
                    <button type="submit">Cadastrar dívida</button>
                </form>
            </section>
        @endif
    </section>
</x-layout>
