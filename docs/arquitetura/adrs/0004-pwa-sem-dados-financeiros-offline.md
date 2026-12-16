# 4. PWA sem armazenamento financeiro offline

Date: 2026-12-13

## Status

Accepted

## Context

O produto deve oferecer uma experiência PWA e preservar dados financeiros e
pessoais. Operações financeiras offline e sincronização não fazem parte do MVP.

Registro retrospectivo: a data acima é a data deste ADR; a data original da
decisão não está identificada nas fontes consultadas.

## Decisão

Restringir o cache do service worker a arquivos públicos e assets estáticos;
não armazenar páginas autenticadas ou respostas financeiras no Cache Storage.
Respostas sensíveis usam `Cache-Control: no-store`; sem conexão, apresentar
aviso de indisponibilidade em vez de aceitar lançamentos offline.

## Consequências

- O acesso a dados e operações financeiras requer conexão.
- Mudanças no service worker devem preservar a restrição de cache e ser testadas.
- Instalação e atualização em dispositivos reais, acessibilidade e limitações
  do iOS ainda precisam de homologação.
- A documentação consultada não detalha alternativas históricas consideradas.

## Fontes

- [Escopo e critérios de aceitação do produto](../../PRODUCT.md)
- [Implementação e validações pendentes](../../IMPLEMENTATION.md)
