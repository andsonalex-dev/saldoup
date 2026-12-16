# Pendências — SaldoUP

## 1. Validar a hospedagem KingHost antes do deploy

Status: adiada por decisão do responsável; desenvolvimento e testes locais.
PHP alvo: 8.4. Não publicar até concluir esta validação.

- [ ] Confirmar extensões PHP listadas no README e requisitos do lockfile.
- [ ] Confirmar versão MySQL, acesso ao banco e execução segura de migrations.
- [ ] Confirmar HTTPS, document root em `public/` e permissões de escrita.
- [ ] Verificar SSH/cron, limites do plano e processo de publicação de artefatos.
- [ ] Configurar backups externos e testar restauração antes da produção.

## 2. Evoluir autenticação e definir privacidade

Decisão confirmada: e-mail e senha neste incremento; código por e-mail em
uma atualização futura. Código por e-mail para login não equivale, sozinho,
a autenticação de dois fatores.

- [x] Validar localmente cadastro, login, logout e recuperação de senha
  (testes Feature com MySQL isolado).
- [ ] Implementar futuramente login por código de e-mail, com expiração,
  uso único, proteção contra tentativas/reenvios e entrega segura.
- [ ] Definir método e política de exigência do segundo fator e implementá-lo;
  TOTP permanece pendente de confirmação nos documentos de produto.
- [x] Confirmar a política de agregação familiar: excluir valores privados
  dos totais compartilhados e exigir autorização explícita para acesso.
- [ ] Definir exportação, exclusão e retenção de dados antes da produção.

Esta lista complementa `docs/PRODUCT.md` e `docs/FINANCIAL_RULES.md`.
Não define cálculos financeiros nem concede acesso entre membros.


## 3. Acompanhamento das fases

Revisão local de 24/10/2026: núcleo financeiro e de acesso da Fase 1 implementado;
82 testes PHP passaram (590 assertions), além de 6 testes do service worker.
O encerramento do MVP continua pendente. Checklists completos e validações
externas em `docs/PENDING_BY_PHASE.md`; evidências em `docs/IMPLEMENTATION.md`.
Primeiro incremento da Fase 2 implementado localmente: dívidas com principal
opcional, visibilidade pessoal/familiar e snapshots de saldo informado. O avanço local da Fase 2 não autoriza
publicação nem encerra as pendências da Fase 1.
