# PRODUCT.md — SaldoUP

## 1. Visão
SaldoUP é um SaaS PWA de organização financeira pessoal e familiar, com foco em visibilidade de contas, prevenção de desequilíbrio financeiro, planejamento e gestão de dívidas. O produto oferece informação e simulações, não garantia de resultado ou aconselhamento financeiro profissional individualizado.

## 2. Público e proposta
Pessoas que querem controlar receitas, despesas, cartões e dívidas; famílias que compartilham parte do orçamento e mantêm gastos privados; pessoas com remuneração fracionada e descontos em folha.

## 3. Identidade visual
- Nome: SaldoUP.
- Paleta: grafite predominante, roxo como destaque, cores semânticas acessíveis para alertas e resultados.
- Interface mobile-first, acessível, responsiva, clara e sem linguagem culpabilizadora.

## 4. Modelo SaaS e isolamento
- Uma assinatura/licença está vinculada a um **workspace financeiro**.
- Cada workspace pode ter um ou mais usuários membros; um usuário pode participar de mais de um workspace, com contexto ativo explícito.
- Cada usuário possui autenticação individual; não compartilhar credenciais.
- O plano determina quantidade máxima de membros e funcionalidades; valores, limites e cobrança ainda serão definidos.
- A licença possui status e validade; vencimento deve seguir política explícita de aviso, tolerância e acesso de leitura, ainda a definir. Não apagar dados automaticamente ao vencer.
- O administrador da plataforma gerencia assinaturas, licenças e usuários sem acesso rotineiro a lançamentos financeiros. Acesso excepcional de suporte requer autorização, trilha de auditoria e controles apropriados.

### Papéis do workspace (proposta inicial)
| Papel | Capacidades |
|---|---|
| Proprietário | Gerenciar membros, visibilidade, configurações e assinatura |
| Administrador familiar | Gerenciar finanças compartilhadas e convites, conforme permissões concedidas |
| Membro | Gerenciar seus registros privados e registros compartilhados autorizados |
| Leitor | Visualizar apenas dados explicitamente compartilhados |

- Papéis da plataforma são separados dos papéis do workspace.
- Entidades financeiras têm `workspace_id`, `created_by` e política de visibilidade (`shared` ou `private`) quando aplicável.
- Recursos privados são acessíveis ao dono e somente a quem receber autorização explícita; o proprietário do workspace não obtém automaticamente acesso a registros privados.
- Transferir propriedade, remover membros e alterar visibilidade exigem fluxos seguros e auditoria.
- Decisão confirmada: excluir valores privados dos indicadores familiares compartilhados; autorização explícita continua obrigatória para acesso aos registros privados.

## 5. Funcionalidades por fase
### Fase 1 — MVP: base e controle
- Cadastro/login, recuperação de acesso, autenticação em dois fatores (método a confirmar), sessão segura.
- Administração da plataforma: ativação, licenças, papéis e bloqueios; sem leitura indiscriminada de dados financeiros.
- Workspace individual/familiar, convite e remoção de membros, permissões e visibilidade.
- Contas correntes, poupança, carteira em espécie e investimentos com saldo manual (sem atualização automática).
- Saldo inicial, lançamentos de receitas/despesas, categorias, recorrência e transferências internas.
- Cartões: múltiplos cartões, limites, fechamento/vencimento, compras parceladas, faturas e pagamentos.
- Dashboard: saldos, contas a pagar/receber, faturas e visão mensal explicável.
- PWA instalável, responsivo, assets estáticos offline e aviso de indisponibilidade para ações financeiras.

### Fase 2 — Planejamento e dívidas
- Cadastro de dívidas, inclusive quando valor original for desconhecido.
- Histórico de saldos informados e simulações de juros claramente rotuladas.
- Negociações, descontos, parcelas, calendário de obrigações e comparação de cenários.
- Previsão de caixa, comprometimento de renda e alertas por regras documentadas.
- Recebimentos fracionados, adiantamentos e décimo terceiro.

### Fase 3 — Automação e inteligência
- Importação de contracheque PDF com pré-visualização, confirmação e detecção de duplicidade.
- Descontos em folha, consignados e benefícios categorizados.
- Análises históricas, tendências, alertas avançados e cenários financeiros.
- Base de taxas externas versionada, com fonte, data e critérios de aplicação; somente após validação.

## 6. Fora do escopo inicial
Integração Open Finance, sincronização bancária automática, atualização automática de investimentos, OCR externo pago, IA como requisito obrigatório, pagamentos dentro da plataforma, operações offline com sincronização e aplicativo nativo.

## 7. Requisitos não funcionais
- PHP/Laravel e MySQL compatíveis com hospedagem compartilhada; sem processos residentes obrigatórios.
- Deploy de artefatos pré-compilados; HTTPS e `public/` como raiz web.
- Jobs agendados somente se houver cron; degradar graciosamente na ausência dele.
- Segurança multi-tenant, autorização por recurso, backups externos e logs mínimos.
- Performance: paginação, índices por `workspace_id`, evitar N+1 e limitar consultas de dashboard.
- Acessibilidade: navegação por teclado, contraste, labels e feedback de erros.

## 8. Modelo conceitual inicial (não é migration definitiva)
`users`, `workspaces`, `workspace_members`, `subscriptions`, `plans`, `accounts`, `categories`, `transactions`, `transfers`, `credit_cards`, `card_purchases`, `card_installments`, `card_statements`, `debts`, `debt_balances`, `debt_agreements`, `income_schedules`, `payslip_imports`, `audit_logs`.

A estrutura exata e os relacionamentos devem ser definidos por incrementos, com testes de autorização e regras financeiras.

## 9. Critérios de aceitação do MVP
- Dois usuários da mesma família conseguem entrar com logins individuais e acessar somente o que foi compartilhado.
- Usuário de outro workspace não consegue listar, consultar ou modificar registros alheios, mesmo manipulando IDs.
- Receitas, despesas, transferências e pagamentos de cartão não duplicam valores no saldo ou nos relatórios.
- Compras parceladas são distribuídas em faturas corretas segundo fechamento e vencimento configurados.
- Dashboard identifica origem dos valores e distingue previsto de efetivado.
- PWA pode ser instalado sob HTTPS e não armazena dados financeiros sensíveis em cache offline.
- Ambiente de produção funciona sem Node.js, Redis, Docker ou worker permanente.

## 10. Decisões pendentes de produto
1. Planos, preços, limite de membros e política de expiração/tolerância.
2. TOTP como 2FA padrão e política de exigência.
3. Visibilidade confirmada: valores privados ficam fora dos indicadores familiares compartilhados; implementar e testar autorização explícita por recurso.
4. Política de exclusão, exportação e retenção de dados conforme análise LGPD.
5. Provedor de hospedagem e disponibilidade real de PHP, cron, extensões, SSH e configuração do document root.

### Direção de implementação confirmada
- O painel inicia na visão pessoal, reunindo todos os recursos autorizados do
  usuário no workspace ativo. A visão compartilhada permanece separada e
  exclui recursos privados, inclusive quando autorizados ao usuário.
- Ao entrar, usuários com participação ativa em algum workspace acessam o
  painel sem a etapa de escolha/criação. Preservar o contexto válido da sessão;
  na ausência dele, selecionar o primeiro workspace ativo por ordem de criação
  (ID). Trocar ou criar outros espaços continua disponível em Espaços.
- Desenvolvimento e testes locais com Docker, PHP 8.4 e MySQL; validação da KingHost antes do deploy.
- Autenticação atual por e-mail e senha; login por código de e-mail em atualização futura. Segundo fator permanece a definir.
- Durante o desenvolvimento local, não haverá cobrança ou bloqueios de licença. Esta decisão não define um plano comercial; regras de licença precisam ser definidas e implementadas antes da publicação.

- Administração confirmada em dois âmbitos: plataforma (usuários, papéis e
  bloqueios, sem acesso financeiro automático) e família (permissões no
  workspace, respeitando recursos privados). Administrador local separado da
  conta pessoal; nenhuma senha padrão deve ser persistida no código.
- Convites por e-mail, com entrega externa a validar após configuração SMTP.
  A lógica de aceitação e a captura local de e-mail podem ser testadas antes.
- Pagamentos parciais sem encargos automáticos e recorrências manuais de
  previstos aprovados; detalhes no item 11 de `FINANCIAL_RULES.md`.

- Cartões: modo de valor total ou valor por parcela, inclusive cadastro apenas
  das parcelas restantes; assinaturas mensais com prazo opcional e conferência
  manual de cobranças antes do fechamento explícito da fatura. Preparação de um
  mês por vez, sem automação dependente de cron; ver seção 12 de FINANCIAL_RULES.md.


### Situação após revisão local — 24/10/2026

O núcleo local da Fase 1 está implementado e passou pela suíte automatizada
(82 testes PHP, 590 assertions; 6 testes do service worker). Permanecem abertos
segundo fator, planos/licenças, homologação PWA/acessibilidade e validações
externas de SMTP/hospedagem, além dos requisitos transversais de publicação.
A Fase 1 não está formalmente encerrada nem homologada para produção.

Primeiro incremento da Fase 2 implementado localmente: cadastro de dívidas com
valor original opcional e histórico de saldos informados, preservando origem,
data e isolamento por workspace. Permissões e visibilidade estão descritas
na seção 13 de `FINANCIAL_RULES.md`. Simulações, negociações e integração com obrigações entram em
incrementos posteriores, sujeitos às definições de `FINANCIAL_RULES.md`.
O acompanhamento detalhado está em `IMPLEMENTATION.md` e `PENDING_BY_PHASE.md`.


### Contexto histórico de auditoria — 24/10/2026

Eventos novos guardam contexto mínimo com nome do autor, papel e status da
membership, nome/fuso do workspace e ID/nome do proprietário no momento da
gravação. O contexto reflete o estado após a operação, dentro da transação;
não é um diff de valores anteriores/novos nem prova do papel anterior à ação.
A auditoria da plataforma guarda nomes do autor e do usuário afetado e o papel
de plataforma do autor. IDs, ações, datas e campos alterados permanecem.

Registros antigos continuam sem snapshot; não preencher com dados atuais como
se fossem históricos. Nenhum novo acesso à auditoria é concedido por isso.
Classificação pessoal/familiar ainda exige campo explícito e definição própria;
não deduzir pela quantidade de membros. Proprietário do workspace não é
necessariamente o futuro titular de cobrança.

CPF e demais documentos ficam adiados para o futuro módulo financeiro/de
assinaturas. Nesse incremento futuro, definir cadastro do titular e referência
ou identificação mascarada apropriada na auditoria; esta decisão não autoriza
copiar documentos completos para logs. Não coletar documentos neste incremento.


### Dívidas pessoais e familiares — primeiro incremento da Fase 2

- Tela Dívidas com cadastro, listagem paginada e histórico de saldos informados.
- Checkbox “Compartilhar com a família” desmarcado por padrão. Dívidas pessoais
  ficam restritas ao criador nesta etapa; familiares exigem permissão de consulta.
- Credor por nome, natureza de cartão/empréstimo bancário/consignado/outro;
  associação opcional e informativa a uma conta ou cartão autorizado.
- Valor original e data de origem opcionais, sem principal presumido; saldo atual
  com data, origem textual e checkbox de atraso informado pelo usuário.
- Atualizações preservam histórico; não geram caixa, faturas ou desconto em folha.
- Simulações, negociações, anexos, autorização privada para terceiros e integração
  ao fluxo de caixa permanecem para próximos incrementos. CPF continua adiado.


### Tipos livres de dívida

A opção “Outros” exige um tipo descrito pelo usuário (até 100 caracteres),
como empréstimo de parente, amigo ou credor particular. Credor pode ser pessoa
ou instituição; conta/cartão continuam opcionais. O tipo aparece na listagem
e no detalhe, sem criar regras de juros, pagamentos ou compartilhamento.
Registros antigos de “Outros” sem descrição permanecem legíveis.
