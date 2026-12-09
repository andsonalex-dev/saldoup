<div>
    <label for="{{ $prefix }}-amount">Saldo devedor informado (R$)</label>
    <input id="{{ $prefix }}-amount" name="amount" inputmode="decimal" value="{{ old('amount', '0,00') }}" required>
</div>
<div>
    <label for="{{ $prefix }}-as-of">Data de referência do saldo</label>
    <input id="{{ $prefix }}-as-of" name="as_of" type="date" value="{{ old('as_of', $today) }}" max="{{ $today }}" required>
</div>
<div class="debt-full-width">
    <label for="{{ $prefix }}-source">Origem da informação</label>
    <input id="{{ $prefix }}-source" name="source" maxlength="150" value="{{ old('source') }}" placeholder="Ex.: aplicativo do credor ou informação do atendimento" required>
    <p class="field-help">Descreva a origem sem incluir CPF, senha ou outros dados de acesso.</p>
</div>
<div class="debt-full-width">
    <input type="hidden" name="is_overdue" value="0">
    <label class="debt-checkbox" for="{{ $prefix }}-overdue"><input id="{{ $prefix }}-overdue" type="checkbox" name="is_overdue" value="1" @checked(old('is_overdue'))> <span>Esta dívida está em atraso na data informada</span></label>
    <p class="field-help">Situação informada por você. Não calculamos vencimentos, juros ou multas neste cadastro.</p>
</div>
