# 1. Monólito Laravel com renderização no servidor

Date: 2026-12-13

## Status

Accepted

## Context

O SaldoUP deve funcionar em hospedagem compartilhada, sem depender de
processos residentes obrigatórios ou de Node.js em produção. A interface
precisa atender ao uso pessoal e familiar em dispositivos diversos.

Registro retrospectivo: a data acima é a data deste ADR; a data original da
decisão não está identificada nas fontes consultadas.

## Decisão

Usar um monólito Laravel com Blade e renderização prioritária no servidor,
Livewire para interatividade e Alpine.js para comportamentos pequenos. Vite
gera os assets antes da publicação; não há SPA nem API separada como requisito.

## Consequências

- Uma aplicação e seus artefatos podem ser publicados sem Node.js no servidor.
- Os domínios compartilham o ciclo de implantação do monólito.
- A compatibilidade efetiva da hospedagem, as extensões PHP e o document root
  seguro ainda precisam ser validados antes da publicação.
- A documentação consultada não registra uma comparação histórica detalhada
  entre alternativas; não se presume que outras opções tenham sido avaliadas.

## Fontes

- [Produto e requisitos não funcionais](../../PRODUCT.md)
- [Implementação e pendências](../../IMPLEMENTATION.md)
