# 3. Isolamento lógico por workspace e privacidade por recurso

Date: 2026-12-13

## Status

Accepted

## Context

Uma pessoa pode participar de vários espaços financeiros, e membros da mesma
família precisam compartilhar parte dos dados sem revelar registros privados.
A administração da plataforma não deve ter acesso financeiro indiscriminado.

Registro retrospectivo: a data acima é a data deste ADR; a data original da
decisão não está identificada nas fontes consultadas.

## Decisão

Isolar logicamente dados compartilhados por `workspace_id` e verificar no
servidor membership ativa, permissões e visibilidade. Recursos privados não
ficam automaticamente acessíveis ao proprietário do workspace ou ao
administrador da plataforma. Contas e cartões admitem acesso privado explícito;
neste incremento, dívidas privadas são restritas ao criador. Indicadores
familiares excluem recursos privados.

## Consequências

- Consultas e alterações precisam aplicar escopo e autorização por recurso;
  a interface não é uma fronteira de segurança.
- A separação lógica exige testes contínuos de isolamento e permissões.
- Papéis de plataforma e de workspace permanecem distintos.
- Licenças e sua política de bloqueio continuam pendentes; este ADR não as
  implementa nem concede novos acessos.
- A documentação consultada não detalha alternativas históricas consideradas.

## Fontes

- [Modelo SaaS e isolamento](../../PRODUCT.md)
- [Regras de privacidade financeira e dívidas](../../FINANCIAL_RULES.md)
