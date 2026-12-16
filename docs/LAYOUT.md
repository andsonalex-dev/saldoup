# Padrão visual do SaldoUP

Referências: imagens fornecidas em `docs/Contas Online/`. Elas orientam a
composição visual; não definem funcionalidades ou regras financeiras.

- Fundo cinza claro, superfícies brancas, cabeçalho grafite e texto cinza escuro.
- Roxo em navegação ativa, ações principais e destaque do saldo atual.
- Navegação superior com links conforme permissões do espaço ativo.
- Painel com atalhos, seleção mensal, indicadores e guia explicando os valores.
- Formulários e cartões existentes compartilham cores, bordas e espaçamento.
- Grade adaptável para telas menores, foco visível e link para pular a navegação.
- Sem personagens, marcas bancárias, números fictícios ou recursos simulados.

Arquivos principais: `resources/css/app.css`,
`resources/views/components/layout.blade.php` e
`resources/views/dashboard.blade.php`.

As telas de personalização e escolha de bancos são referências para evolução;
este ajuste não adiciona onboarding, preferências de módulos ou integração bancária.
Revisão visual em navegador, celular e instalação PWA permanece pendente.


## Contas e lançamentos

- Botão “Criar nova conta” no topo direito; ao criar, a conta passa a ser ativa.
- Seleção explícita da conta e do mês; listagem paginada em tabela com filtros
  de receitas, despesas e transferências e pesquisa por descrição.
- Ações com ícones e texto dentro da conta: lançamento, recorrência,
  transferência, categorias e configurações. Formulários recolhidos por padrão.
- Formulário de novo lançamento em duas colunas, adaptável a uma coluna em telas
  estreitas; tipo e situação são selecionados por grupos de radio buttons.
- Cartões e faturas usam painéis visuais, com criação, compra e pagamento
  recolhidos até a ação do usuário; formulários se adaptam a telas estreitas.
- Saldos efetivado e projetado são da conta inteira, independentes dos filtros;
  não representam saldo de fechamento do mês selecionado.
- Catálogo inicial de 79 categorias de `categorias.pdf`, com hierarquia expressa
  pelo caminho completo. Nomes repetidos de subcategorias permanecem distintos.
  A classificação não transforma transferência, ajuste ou pagamento de cartão
  em receita/despesa. Categorias personalizadas continuam disponíveis.
- Novos workspaces recebem o catálogo na criação. A migration
  `2026_10_20_000009` adiciona os padrões aos existentes sem duplicar nomes nem
  excluir categorias. Seu rollback preserva categorias e vínculos históricos.
- Erro SQL local `42S22`: migration `2026_10_14_000008` pendente; o campo
  `expected_date` é necessário ao registro de lançamentos. Aplicar migrations
  antes de usar a versão atual, preservando backup do banco.
- Validação automatizada cobre seleção de conta, filtros, categorias, lançamentos
  previstos e isolamento. Revisão visual em navegador e celular permanece pendente.


## Visões do painel

- A visão inicial “Minha visão mensal” reúne os recursos autorizados ao usuário
  no workspace ativo: compartilhados, privados próprios e privados com acesso
  explícito de leitura. Não constitui um indicador familiar compartilhado.
- O seletor de visão mantém a alternativa “Somente compartilhados”, que continua
  excluindo todos os recursos privados. O mês e a visão são enviados juntos.
- Contas, lançamentos e cartões continuam sujeitos às permissões no servidor.
  Fórmulas, tratamento de estornos e pagamentos de faturas permanecem iguais.
- Usuários com workspace ativo entram no painel diretamente; sem contexto válido,
  o primeiro workspace com membership ativa é selecionado por ID. Sem nenhum,
  permanece a orientação para criar um espaço. O menu Espaços continua disponível.


## Compras, assinaturas e revisão de faturas

- “Parcelado” revela quantidade e opções de dividir/manter o valor informado.
- “Recorrente mensal” oculta o parcelamento, oferecendo prazo opcional em meses.
- A seção de recorrências do cartão permite preparar um mês para conferência e
  encerrar próximos meses, sem apagar cobranças anteriores.
- A fatura mostra aviso de revisão, cobranças com checkbox e valor editável;
  ajustes valem só para aquele mês. “Conferir e fechar fatura” exige confirmação
  e só fica disponível a partir da data de fechamento. Conferência não é pagamento.
- Cobranças pendentes não integram os totais. Fechadas preservam seus lançamentos.
- Migration aditiva `2026_10_20_000010` cria regras/revisões, registra o modo do
  valor e o fechamento manual. Aplicar com backup antes de usar a tela atual.
- Validação visual em navegador/celular continua pendente.


## Composição mensal e categorias

- Saldo atual destacado, receitas/despesas lado a lado, previstos e saldo das contas.
- Rosca com legenda de despesas efetivadas no mês selecionado, nas contas
  autorizadas da visão atual. Sem dados fictícios nem novos ícones bancários.
- Categorias usam seus nomes completos, inclusive personalizadas; sem vínculo
  aparece como “Sem categoria”. Estornos usam a categoria do movimento original.
- Valores líquidos negativos ficam na legenda; percentuais e rosca representam
  a soma dos valores positivos. Previstos, transferências, ajustes e pagamentos
  de faturas não integram o gráfico. Consumo de cartão permanece separado.
- Sem novas dependências, migrations, cache financeiro ou mudança de fórmulas.

## Espaçamento e limites dos formulários

- Painel principal com padding responsivo; seções de formulário em cards mantêm
  padding próprio, inclusive no cadastro e histórico de dívidas.
- Campos e filhos das grades podem encolher até a largura disponível; textos
  longos quebram dentro do painel. Tabelas mantêm rolagem horizontal própria.
- Formulário suspenso de criação de cartão tem largura própria no desktop e
  acompanha o container no celular, sem herdar a largura do botão de abertura.


## Correção dos checkboxes de dívidas

- A regra geral de inputs de largura total também atingia checkboxes sem classe
  própria e espremia os rótulos, produzindo linhas com uma letra por vez.
- Checkboxes agora têm tamanho explícito de 1rem, padding zero e largura
  independente dos campos de texto. Labels de dívida usam texto em span flexível.
- Conferência em Chromium com Blade real e dados fictícios: 1920, 768 e 390px.
  O conflito anterior foi reproduzido com checkbox de 1252px; após a correção,
  ambos ficaram com 16px, sem sobreposição e contidos no formulário nas três
  larguras. Rótulos mediram 21px de altura, exceto o atraso no celular (42px).
- Tabela de dívidas mantém largura mínima e rolagem própria no celular para
  impedir cabeçalhos comprimidos em colunas de uma letra.
