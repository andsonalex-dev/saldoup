<x-layout title="Histórico da dívida">
    <section class="workspace-panel finance-page">
        <header class="page-heading"><div><p class="eyebrow">{{ $workspace->name }} · {{ $debt->visibility === 'shared' ? 'Dívida familiar' : 'Dívida pessoal' }}</p><h1 class="form-title">{{ $debt->name }}</h1><p class="field-help">{{ $debt->creditor }} · {{ $debt->kindLabel() }}</p></div><a class="button secondary" href="{{ route('debts.index') }}">Voltar às dívidas</a></header>
        <x-form-feedback />
        <article class="metric-card">
            <h2>Dados informados</h2>
            <dl class="debt-facts">
                <div><dt>Valor original</dt><dd>{{ $debt->original_amount === null ? 'Não informado' : 'R$ '.\App\Services\Finance\Money::format($debt->original_amount) }}</dd></div>
                <div><dt>Data de origem</dt><dd>{{ $debt->originated_on?->format('d/m/Y') ?? 'Não informada' }}</dd></div>
                <div><dt>Vínculo</dt><dd>{{ $linkedName ?? (($debt->account_id || $debt->card_id) ? 'Recurso vinculado sem acesso de consulta' : 'Sem vínculo cadastrado') }}</dd></div>
            </dl>
            <p class="field-help">Vínculo informativo. Saldos, parcelas, pagamentos e juros de contas/cartões não são alterados por este cadastro.</p>
        </article>
        <h2 class="debt-section-title">Histórico de saldos informados</h2>
        <p class="field-help">Ordenado pela data de referência, da mais recente à mais antiga. Em datas iguais, o último registro aparece primeiro. A situação de atraso é a informada naquela data.</p>
        <div class="debt-table-scroll"><table class="debt-table"><caption class="sr-only">Saldos históricos de {{ $debt->name }}</caption><thead><tr><th scope="col">Referência</th><th scope="col">Saldo informado</th><th scope="col">Situação informada</th><th scope="col">Origem</th><th scope="col">Registrado em</th></tr></thead><tbody>
            @foreach($balances as $balance)<tr><td>{{ $balance->as_of->format('d/m/Y') }}</td><td>R$ {{ \App\Services\Finance\Money::format($balance->amount) }}</td><td>{{ $balance->is_overdue ? 'Em atraso' : 'Sem atraso informado' }}</td><td>{{ $balance->source }}</td><td>{{ $balance->created_at->timezone($workspace->timezone)->format('d/m/Y H:i') }}</td></tr>@endforeach
        </tbody></table></div>
        {{ $balances->links() }}
        @if($allowed['debts.update'])
            <section class="metric-card debt-create" aria-labelledby="new-balance-title"><h2 id="new-balance-title">Registrar novo saldo informado</h2><p class="field-help">Cada atualização cria um registro, preservando os anteriores. Saldo zero não registra pagamento nem baixa automática.</p>
                <form method="POST" action="{{ route('debts.balances.store', $debt) }}" class="debt-form">@csrf<input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                    @include('debts._balance-fields', ['prefix' => 'update'])
                    <button type="submit">Registrar saldo informado</button>
                </form>
            </section>
        @endif
    </section>
</x-layout>
