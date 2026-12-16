# Pendências por fase — SaldoUP

Fonte funcional: `PRODUCT.md` e `FINANCIAL_RULES.md`. Este arquivo acompanha
o que falta implementar ou validar; não substitui as regras de domínio.
Itens ainda abertos não devem ser apresentados como concluídos.

Revisão em 24/10/2026: `[x]` indica implementação/documentação com evidência
local; não significa homologação de produção. A suíte PHP passou com 82 testes
(590 assertions), e os 6 testes automatizados do service worker passaram.
Detalhes e comandos em `IMPLEMENTATION.md`.

## Fase 1 — Base e controle

### Administração e acesso

- [x] Contexto histórico mínimo nos novos eventos de auditoria de workspace e
  plataforma; snapshots antigos ausentes permanecem nulos, sem reconstrução.
- [ ] No futuro módulo financeiro/de assinaturas, definir cadastro do titular,
  documentos necessários e referência/identificação mascarada na auditoria.
- [ ] Definir campo explícito pessoal/familiar antes de incluí-lo nos snapshots.

- [x] Painel da plataforma para usuários, ativação, papéis e bloqueios,
  separado dos papéis familiares e sem acesso financeiro rotineiro.
- [x] Comando seguro para criar administrador local, sem substituir a conta
  pessoal existente nem manter senha padrão no código.
- [x] Painel familiar para configurar permissões por membro no workspace.
- [x] Verificar permissões no servidor nos fluxos implementados, com testes
  de acesso, mutações e isolamento; repetir para novos incrementos.
- [x] Convites por e-mail com token protegido, expiração, uso único,
  validação do destinatário e proteção contra tentativas/reenvios.
- [x] Aceitação, cancelamento e tratamento de convites duplicados.
- [x] Remoção de membros com reautenticação e auditoria, sem apagar histórico.
- [x] Transferência segura de propriedade com auditoria.
- [x] Visibilidade privada/compartilhada e autorização explícita por recurso.
- [x] Confirmar em testes que o proprietário não acessa automaticamente
  registros privados de outros membros.
- [x] Testar localmente a lógica de convites e o envio de notificações
  com destinatário correto; entrega SMTP externa ainda a validar.
- [ ] Validar entrega real de convites e recuperação após configurar SMTP.
- [ ] Definir e implementar política de segundo fator; login futuro por
  código de e-mail não equivale sozinho a dois fatores.

### Contas e lançamentos

- [x] Contas correntes, poupança, espécie e investimentos com saldo manual.
- [x] Saldo inicial, moeda BRL e valores DECIMAL com aritmética decimal segura.
- [x] Documentar precisão, arredondamento e limites de entrada aprovados.
- [x] Categorias e lançamentos de receita/despesa previstos e efetivados.
- [x] Cancelamentos, ajustes, estornos e preservação da trilha de auditoria.
- [x] Documentar o tratamento vigente: movimentos com valor positivo, estorno
  vinculado ao original e rejeição de saldo inicial/manual negativo (seção 11).
- [x] Transferências atômicas com privacidade consistente nos dois lados,
  sem classificá-las como receita/despesa ou alterar patrimônio agregado.
- [x] Recorrência com ocorrências identificáveis e proteção contra duplicação.
- [x] Idempotência, constraints, foreign keys e índices por workspace.
- [x] Testes de centavos, duplicidades, autorização e isolamento por workspace.

### Cartões e dashboard

- [x] Múltiplos cartões com limites, fechamento e vencimento configurados.
- [x] Compras e parcelas cuja soma feche exatamente o valor total.
- [x] Documentar atribuição de parcelas às faturas, dia de fechamento e
  tratamento de meses curtos conforme regras aprovadas.
- [x] Faturas abertas, fechadas, parcialmente pagas, pagas e vencidas.
- [x] Pagamentos com saída de caixa e baixa do passivo, sem duplicar consumo.
- [x] Implementar pagamento parcial conforme seção 11. Estornos de cartão,
  juros, multas e rotativo permanecem desabilitados até definição própria.
- [x] Dashboard com saldos, contas a pagar/receber, faturas e visão mensal.
- [x] Origem explicável dos totais e distinção entre previsto e efetivado.
- [x] Agregados familiares excluem valores privados, conforme decisão confirmada.
- [x] Testes de fechamento, parcelas e pagamentos sem dupla contagem.

### PWA e encerramento do MVP

- [ ] Preparar aplicação e banco exclusivos de teste, isolados das bases de
  desenvolvimento e produção, antes de ampliar o `saldoup-qa` com testes de
  navegador que gravem dados. Usar dados fictícios e executar os fluxos de
  cadastro, login, contas, lançamentos, cartões e dívidas nesse ambiente.
- [x] Manifest, ícones e mecanismo de atualização controlada.
- [ ] Homologar instalação e atualização sob HTTPS em navegador real.
- [x] Service worker com cache somente de assets estáticos e shell público.
- [x] Aviso offline sem lançamentos financeiros offline ou sincronização.
- [x] Testes automatizados de restrição de cache e fallback público offline;
  respostas sensíveis com `no-store`.
- [ ] Inspecionar Cache Storage em navegador real após navegação autenticada,
  logout e atualização, confirmando ausência de dados financeiros e tokens.
- [ ] Validar instalação Android/desktop e documentar limitações do iOS.
- [ ] Revisar responsividade, teclado, contraste, labels e feedback de erros.
- [ ] Definir planos, preços, limites de membros e política de licença vencida.
- [ ] Implementar licenças, avisos, tolerância/leitura e bloqueios segundo
  decisões de produto; não apagar dados automaticamente por vencimento.
- [ ] Verificar todos os critérios de aceitação do MVP no `PRODUCT.md`.

Durante o desenvolvimento local, cobrança e bloqueios de licença estão
adiados por autorização do responsável. O núcleo financeiro e de acesso está
implementado e testado localmente; a Fase 1 ainda não está formalmente concluída.

## Fase 2 — Planejamento e dívidas

Primeiro incremento local implementado: cadastro de dívidas e snapshots de
saldos informados, com valor original opcional. O avanço local não encerra
a Fase 1 nem autoriza publicação.

- [x] Permissões e visibilidade do domínio de dívidas (seção 13 das regras).
- [x] Testar cadastro sem principal conhecido, precisão, histórico, duplicidades,
  membership, privacidade e isolamento por workspace no primeiro incremento.
- [x] Cadastro de dívidas com credor, natureza, datas, moeda, origem e
  saldo informado; valor original opcional, sem principal presumido.
- [x] Histórico de snapshots com data e origem do saldo informado.
- [ ] Validar telas de dívidas em navegador/celular.
- [ ] Fluxo de autorização privada para terceiros, se necessário.
- [ ] Simulações claramente rotuladas, com hipóteses compatíveis com contrato.
- [ ] Convenções de taxas efetivas/nominais e conversões aprovadas e testadas.
- [ ] Não apresentar estimativa como saldo oficial do credor.
- [ ] Negociações com propostas, entradas, parcelas, vencimentos e status.
- [ ] Confirmação substitui a programação original sem duplicar obrigações.
- [ ] Comparação de desembolso total, fluxo e capacidade de pagamento;
  valor presente somente com taxa de desconto fundamentada.
- [ ] Previsão de caixa com horizonte e separação de previsto/efetivado.
- [ ] Comprometimento de renda com numerador e denominador documentados.
- [ ] Definir parâmetros de alertas e explicar fatores sem linguagem culpabilizadora.
- [ ] Recebimentos fracionados, adiantamentos e décimo terceiro sem dupla contagem.
- [ ] Calendário configurável para dias úteis e feriados aplicáveis.
- [ ] Testes de negociações, juros, calendários, privacidade e duplicidades.

## Fase 3 — Automação e inteligência

- [ ] Upload privado de contracheque PDF com limites, MIME e verificação de conteúdo.
- [ ] Extração, prévia, revisão humana e confirmação antes da persistência.
- [ ] Detecção de importações duplicadas e descarte seguro de arquivos.
- [ ] Proventos, descontos, consignados e benefícios categorizados.
- [ ] Não duplicar saída bancária de consignado já descontado em folha.
- [ ] Análises históricas, tendências, alertas avançados e cenários explicáveis.
- [ ] Taxas externas versionadas com fonte, data e critérios validados.
- [ ] Processamento em lotes, idempotência, retries e fallback apropriado;
  dependência de cron apenas quando disponível, sem worker permanente obrigatório.
- [ ] Testes de extração, confirmação, duplicidade, acesso a anexos e cenários.

## Antes da publicação — transversal

- [ ] Validar KingHost: PHP 8.4, extensões, MySQL, limites, SSH/cron e execução de comandos.
- [ ] Garantir HTTPS e document root exclusivo em `public/`.
- [ ] Configurar SMTP real, remetente autorizado e testar entrega.
- [ ] Publicar artefatos compilados sem `.env`, testes, `.git` ou `node_modules`.
- [ ] Proteger segredos, `APP_KEY`, cookies e sessão; desabilitar debug.
- [ ] Configurar backups criptografados externos e testar restauração.
- [ ] Definir retenção, exportação, exclusão, avisos e bases legais com apoio jurídico.
- [ ] Definir controle de acesso excepcional de suporte com autorização e auditoria.
- [ ] Auditar dependências PHP/JS e executar testes críticos antes da publicação.
- [ ] Configurar logs mínimos e monitoramento de erros, espaço, backups e certificado.
- [ ] Preparar janela/backup para migrations; nunca `migrate:fresh` em produção.

Validação local e validação no provedor devem ser registradas separadamente.
