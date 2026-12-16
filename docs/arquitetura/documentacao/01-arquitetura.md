# Arquitetura do SaldoUP

## Escopo e fontes

Este documento e os diagramas C4 descrevem o estado implementado no repositório
até o incremento de dívidas e tipos livres. Não representam homologação para
produção. As fontes funcionais são [PRODUCT.md](../../PRODUCT.md) e
[FINANCIAL_RULES.md](../../FINANCIAL_RULES.md); o andamento e as pendências
estão em [IMPLEMENTATION.md](../../IMPLEMENTATION.md) e
[PENDING_BY_PHASE.md](../../PENDING_BY_PHASE.md). Em caso de divergência, as
regras de produto e financeiras prevalecem e devem ser reconciliadas com o código.

## Contexto e contêineres

O SaldoUP é um monólito Laravel para finanças pessoais e familiares. Pessoas
autenticadas operam em um workspace; a administração da plataforma é separada
das permissões financeiras. O navegador acessa a aplicação web, que usa MySQL,
armazenamento local e SMTP. Em desenvolvimento, o Mailpit captura os e-mails;
a entrega externa depende de um provedor real e de validação.

A interface usa Blade e renderização no servidor, com Livewire/Alpine e assets
gerados pelo Vite. O PWA fornece instalação e aviso offline: não há lançamentos
offline nem sincronização. O service worker limita o cache a arquivos públicos
e assets; respostas sensíveis usam `Cache-Control: no-store`.

## Componentes e responsabilidades

- Rotas, middleware, Form Requests, controllers e views recebem, validam e
  respondem às requisições. A sessão mantém o workspace ativo.
- Services executam casos de uso, verificam autorização e coordenam regras,
  transações e auditoria. As áreas existentes incluem autenticação e
  administração, memberships, finanças, cartões, dívidas e dashboard.
- Repositories concentram consultas e gravações Eloquent/Query Builder,
  incluindo escopo de workspace, visibilidade e bloqueios. Models representam
  persistência, relacionamentos e casts.
- Auditoria registra ator, ação, momento, campos alterados e contexto mínimo;
  não copia valores ou descrições financeiras, segredos ou documentos completos.
- Autenticação e convites usam os mecanismos do Laravel e enviam mensagens SMTP.

Os blocos C4 representam responsabilidades agrupadas, não serviços implantados
separadamente. Existem dependências internas entre services de um mesmo caso
de uso; o diagrama não pretende enumerar cada chamada ou classe.

## Dados, isolamento e regras

Workspaces, memberships, contas, categorias, lançamentos, transferências,
cartões, compras, parcelas, faturas, dívidas, saldos informados e auditoria
são persistidos em MySQL. Restrições, chaves estrangeiras, índices e
idempotência apoiam a integridade; operações compostas usam transações.

O servidor verifica membership ativa, permissões e visibilidade dos recursos.
Contas e cartões privados exigem titularidade ou autorização explícita; o
proprietário do workspace e o administrador da plataforma não recebem acesso
privado automático. Dívidas privadas são restritas ao criador neste incremento.
Indicadores familiares excluem recursos privados.

Dinheiro é persistido em `DECIMAL(15,2)` e manipulado com aritmética decimal,
sem float. Previsto não altera saldo efetivado; transferências não são
receita/despesa; pagamento de fatura não duplica consumo. O histórico de
dívidas registra saldos informados sem presumir valor original nem gerar
movimentos de caixa. Detalhes e exceções estão em FINANCIAL_RULES.md.

## Implantação e operação

O diagrama de implantação descreve **somente desenvolvimento local**:
Compose inicia PHP, MySQL, Mailpit e Structurizr; o MySQL usa volume persistente,
enquanto o código e os arquivos locais da aplicação são montados do host. As
portas publicadas ficam no loopback. Node é uma ferramenta de build opcional,
executada pelo perfil `tools`, não um serviço de produção.

O Structurizr Local é uma ferramenta de documentação separada da aplicação:
não depende de banco nem integra dados financeiros. Não possui autenticação;
fica restrito ao host e não deve ser publicado ou enviado à hospedagem. O DSL
é a fonte versionada dos diagramas, com layouts automáticos. Atualize o modelo
e este documento junto com mudanças arquiteturais, conferindo-os com o código
e as fontes funcionais.

Em produção, o alvo é hospedagem compartilhada com HTTPS, raiz web em `public/`,
artefatos pré-compilados, sessões/cache em arquivo e fila síncrona. Docker,
Node e workers permanentes não são requisitos. A compatibilidade real do
provedor, backups e restauração, SMTP e disponibilidade de cron ainda exigem
validação antes da publicação.

## Limites e decisões pendentes

Segundo fator, planos/licenças, login por código de e-mail e homologação de
PWA/acessibilidade não estão concluídos. Simulações de juros, negociações,
previsão completa de caixa, folha e importação de PDF pertencem a incrementos
futuros. Não há integração bancária automática nem pagamentos na plataforma.
Não interpretar elementos planejados como implementados nem introduzir
cálculos financeiros sem as decisões documentadas.
