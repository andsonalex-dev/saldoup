# 2. Separar HTTP, casos de uso e persistência

Date: 2026-12-13

## Status

Accepted

## Context

O núcleo financeiro e de memberships exige autorização, transações e auditoria
consistentes. A separação de responsabilidades foi confirmada e registrada em
24/10/2026 na documentação de implementação.

Registro retrospectivo: a data acima identifica a criação deste ADR.

## Decisão

Controllers tratam validação HTTP, chamam services e retornam respostas.
Services executam casos de uso e autorização e coordenam regras, transações,
bloqueios e auditoria. Repositories concentram consultas e gravações,
preservando escopo e visibilidade; models mantêm relacionamentos e casts.
Validações e mecanismos nativos de autenticação, sessão e recuperação do
Laravel continuam usando recursos do framework.

## Consequências

- Os limites facilitam testes e a localização das regras e consultas.
- Os casos de uso devem manter explícitos usuário, workspace e autorização;
  repositories não recebem requisições HTTP nem dependem de services.
- Há mais classes e coordenação entre camadas.
- A documentação consultada não detalha alternativas históricas consideradas.

## Fontes

- [Separação de responsabilidades](../../IMPLEMENTATION.md)
- [Arquitetura atual](../documentacao/01-arquitetura.md)
