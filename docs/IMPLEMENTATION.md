# Implementação por fases — SaldoUP

Este acompanhamento não substitui `PRODUCT.md` nem `FINANCIAL_RULES.md`.
Os itens são concluídos por incrementos, com migrations aditivas e testes
locais. Não publicar enquanto as pendências de produção estiverem abertas.
Lista detalhada de pendências: `PENDING_BY_PHASE.md`.

## Fase 1 — MVP: base e controle (núcleo local implementado; encerramento pendente)

- [x] Laravel, Blade, Livewire/Alpine, Vite, PHP 8.4 e MySQL no Docker.
- [x] Cadastro, login por e-mail/senha, recuperação e sessão segura.
- [x] Workspaces e seleção do contexto ativo; painel inicializa o primeiro
  workspace acessível quando não há contexto válido.
- [x] Membership ativa, permissões, convites, remoção de membros e transferência
  de propriedade, com reautenticação nas ações sensíveis e auditoria.
- [x] Privacidade por conta/cartão e autorização explícita de leitura/gestão;
  proprietário e administrador da plataforma não recebem acesso privado automático.
- [x] Administração de usuários, papéis e bloqueios; comando de administrador local.
- [x] Contas correntes, poupança, espécie e investimentos de saldo manual.
- [x] BRL/DECIMAL, categorias padrão/personalizadas e lançamentos previstos/efetivados.
- [x] Ajustes, cancelamentos, estornos, transferências atômicas e recorrências manuais,
  com histórico, idempotência e testes de isolamento.
- [x] Cartões, parcelamento total/por parcela, assinaturas mensais, revisão e
  fechamento manual de faturas e pagamentos parciais/totais sem duplicar consumo.
- [x] Dashboard pessoal/compartilhado, saldos, previstos e despesas por categoria.
- [x] Manifest, ícones, aviso offline, atualização controlada e service worker
  restrito a assets públicos; respostas sensíveis com `no-store`.
- [ ] Validar instalação PWA Android/desktop, limitações iOS e atualização em navegador real.
- [ ] Revisar responsividade e acessibilidade em navegador/celular.
- [ ] Validar entrega externa de convites e recuperação de senha com SMTP real.
- [ ] Definir e implementar segundo fator.
- [ ] Definir e implementar planos, licenças, limites e política de vencimento.
- [ ] Encerrar todos os critérios de aceitação do MVP e pendências de publicação.

Precisão, centavos, meses curtos, estornos e limites estão documentados nas
seções 11 e 12 de `FINANCIAL_RULES.md`. Juros, multas, rotativo e estornos de
cartão continuam desabilitados; saldos iniciais/manuais negativos não estão
habilitados. Essas limitações não devem ser tratadas como recursos entregues.

### Evidência da revisão local — 24/10/2026

- `docker compose exec -T app php artisan test`: 82 testes passaram, 590 assertions.
- `docker compose run --rm node node --test tests/Browser/service-worker.test.mjs`:
  6 testes passaram. São testes automatizados de comportamento do worker;
  não comprovam instalação em dispositivo nem inspeção real de Cache Storage.
- Nenhuma validação de KingHost, SMTP externo ou instalação HTTPS foi concluída
  por esses comandos. Auditoria de dependências permanece pendente para publicação.

## Fase 2 — Planejamento e dívidas (primeiro incremento local implementado)

Direção confirmada após revisão da Fase 1: avançar no desenvolvimento local
com cadastro de dívidas e histórico de saldos informados. O início da Fase 2
não encerra o MVP nem autoriza publicação. A base de lançamentos e permissões
passou pela suíte local acima; as pendências da Fase 1 continuam acompanhadas.

- [x] Primeiro incremento: dívidas com credor, natureza, datas, moeda, origem,
  saldo informado e valor original opcional, sem presumir principal desconhecido.
- [x] Histórico de snapshots com data e origem, preservando os saldos anteriores.
- [x] Permissões específicas e visibilidade das dívidas implementadas,
  preservando membership ativa, isolamento por workspace e privacidade por recurso.
- [x] Testar valor original ausente, precisão decimal, histórico, duplicidades,
  autorização e isolamento do novo domínio.
- [ ] Cenários de juros rotulados e compatíveis com hipóteses contratuais.
- [ ] Negociações e calendário sem duplicação de obrigações após confirmação.
- [ ] Previsão de caixa, comprometimento de renda e alertas explicáveis.
- [ ] Recebimentos fracionados, adiantamentos e décimo terceiro sem dupla contagem.

O primeiro incremento registra fatos informados; simulações e integração com
obrigações ficam para incrementos seguintes. Antes dos respectivos cálculos,
definir denominadores, parâmetros de alerta, convenções de juros, calendários
e integração com obrigações existentes. Não inventar regras financeiras.

## Fase 3 — Automação e inteligência (pendente)

- [ ] Importação privada de contracheque PDF com prévia, revisão e deduplicação.
- [ ] Descontos em folha, consignados e benefícios categorizados.
- [ ] Histórico, tendências, alertas avançados e cenários.
- [ ] Base versionada de taxas externas com fontes, datas e critérios validados.

Dependências: segurança de anexos, retenção definida e confirmação humana
antes da persistência de dados extraídos. Automação assíncrona só poderá
depender de cron se sua disponibilidade estiver validada; sem workers
permanentes obrigatórios.

## Produção

Validação da KingHost, login futuro por código de e-mail, segundo fator,
retenção/exportação/exclusão e demais pendências em `../TASKS.md`.
Durante o desenvolvimento local não há cobrança ou bloqueios de licença;
esta condição não autoriza publicação sem controles comerciais definidos.


## Separação de responsabilidades — 24/10/2026

Decisão de arquitetura confirmada pelo responsável:

- Controllers validam entrada HTTP, chamam services e retornam views/redirects;
  sessão e mensagens da interface continuam na camada HTTP.
- Services executam casos de uso, regras financeiras e autorização, coordenando
  transações, bloqueios e auditoria por meio de repositories. Recebem usuário,
  workspace e dados validados; `ActiveWorkspace` adapta o contexto da sessão.
- Repositories concentram consultas e gravações Eloquent/Query Builder. Métodos
  específicos preservam escopo de workspace, filtros de visibilidade e locks;
  não recebem `Request` nem dependem de services. Models mantêm relações/casts.
- Validações de entrada como `unique` e os mecanismos nativos de autenticação,
  sessão e recuperação do Laravel continuam usando os recursos do framework.

Refatoração aplicada a contas/lançamentos, cartões/recorrências, dashboard,
membros/convites, workspaces, administração e persistência de autenticação.
Sem migrations, novas dependências ou alteração de regras financeiras e de acesso.

Validação após a refatoração: `docker compose exec -T app php artisan test
--compact --stop-on-failure` passou com 85 testes e 705 assertions, incluindo
restrições arquiteturais e regressão de categorias por workspace. A validação
não altera as pendências externas de homologação e produção registradas acima.


## Contexto histórico da auditoria — 24/10/2026

- `AuditService` prepara snapshots por lista explícita de campos; `AuditRepository`
  consulta a identidade persistida e concentra gravações de workspace/plataforma.
- Escritores de contas, cartões, membros, convites, workspaces e administração
  usam o mesmo fluxo, mantendo transações e rollback com a operação auditada.
- Migration aditiva `2026_10_24_000011_add_audit_context` acrescenta JSON nullable
  às duas tabelas de auditoria; sem backfill dos eventos antigos. Aplicar após
  backup antes de usar a versão atual; rollback remove os novos snapshots.
- Snapshot registra o estado após a operação, inclusive transferência de
  propriedade. Alterações posteriores de nome/papel não reescrevem eventos.
- Não registra e-mail, senha, tokens, documentos ou valores/descrições financeiras
  no contexto. Nenhuma nova tela/permissão de consulta foi adicionada.
- CPF/titular de cobrança e tipo pessoal/familiar continuam pendentes conforme
  `PRODUCT.md`; não há novo cadastro nem regra de acesso neste incremento.

Validação deste incremento: `docker compose exec -T app php artisan test
--compact` passou com 90 testes e 736 assertions; Pint e `git diff --check`
concluídos. Os testes incluem preservação histórica, identidade persistida,
campos permitidos, transferência, auditoria de plataforma e contexto legado nulo.

Migration `2026_10_24_000011` aplicada ao banco local em 24/10/2026, após dump
privado em `/tmp/saldoup-before-audit-context-20261024.sql` no contêiner MySQL.
Esse backup local é temporário e não substitui os backups externos de produção.


## Dívidas e saldos informados — 24/10/2026

- Controller fino, Form Requests, `DebtService`, `DebtRepository`, models com
  casts/relacionamentos e migration aditiva `2026_10_24_000012`.
- Rotas autenticadas `/dividas`, detalhe e inclusão de snapshots, com `no-store`.
- Permissões `debts.view`, `debts.create`, `debts.update` disponíveis no painel
  familiar; sem concessão automática para membros existentes. Proprietário segue
  permissões do papel para compartilhados e próprios; nunca privados alheios.
- Sem alterações de metadados, visibilidade, exclusão ou concessões privadas
  neste incremento. Dados históricos são acrescentados, não reescritos.
- Regras e limites na seção 13 de `FINANCIAL_RULES.md`. Atraso é informado;
  vínculo não integra saldos de contas/cartões nem previsão de caixa.
- Aplicar migration com backup. Revisão visual em navegador/celular pendente.

Validação do primeiro incremento de dívidas: `docker compose exec -T app php
artisan test --compact` passou com 101 testes e 856 assertions (11 testes
específicos de dívidas). Pint, `git diff --check` e `docker compose run --rm node
npm run build` concluídos. Testes verificam principal desconhecido, precisão,
privacidade, vínculos, idempotência, histórico por referência e rollback auditado.

Migration `2026_10_24_000012` aplicada ao banco local em 24/10/2026 após dump
privado em `/tmp/saldoup-before-debts-20261024.sql` no contêiner MySQL. Backup
local temporário; não substitui a política externa de produção.


## Tipos livres de dívida — 24/10/2026

- Opção “Outros” com `kind_detail` obrigatório no novo cadastro, limitado a
  100 caracteres e exibido com escaping na listagem e detalhe.
- Campo condicional com JavaScript; sem JavaScript permanece disponível, e a
  validação no servidor exige o texto somente para “Outros”.
- Credores particulares não exigem conta/cartão. Mantidas permissões,
  idempotência e auditoria sem copiar o texto livre para o contexto dos logs.
- Migration aditiva `2026_10_24_000013_add_custom_debt_kind`, nullable para
  compatibilidade com registros antigos. Sem backfill ou mudança financeira.

Validação: `docker compose exec -T app php artisan test --compact` passou com
104 testes e 897 assertions. Pint, build Vite e `git diff --check` concluídos.
Migration `2026_10_24_000013` aplicada localmente após backup privado em
`/tmp/saldoup-before-custom-debt-kind-20261024.sql` no contêiner MySQL (backup
local temporário, sem substituir a política externa de produção).
