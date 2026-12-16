workspace "SaldoUP" "Arquitetura implementada e ambiente de desenvolvimento local." {
    model {
        pessoa = person "Pessoa usuária" "Organiza finanças pessoais ou familiares em workspaces autorizados."
        admin = person "Administrador da plataforma" "Administra usuários e papéis de plataforma, sem acesso financeiro automático."

        saldoup = softwareSystem "SaldoUP" "Monólito de gestão financeira pessoal e familiar." {
            !docs documentacao
            !adrs adrs

            web = container "Aplicação web" "Interface, casos de uso e regras financeiras; renderização no servidor." "PHP 8.4, Laravel, Blade, Livewire, Alpine.js, Vite" {
                http = component "Interface HTTP" "Rotas, middleware, controllers, validação, views e sessão." "Laravel / Blade"
                auth = component "Autenticação e administração" "Cadastro, acesso, recuperação e administração de usuários." "Services"
                membros = component "Workspaces e membros" "Contexto ativo, memberships, convites, permissões e propriedade." "Services"
                financas = component "Contas e lançamentos" "Contas, categorias, movimentos, transferências e recorrências manuais." "Services"
                cartoes = component "Cartões e faturas" "Compras, parcelas, recorrências, fechamento e pagamentos." "Services"
                dividas = component "Dívidas" "Cadastro informativo e histórico de saldos informados." "DebtService"
                painel = component "Dashboard" "Indicadores pessoais ou compartilhados autorizados." "DashboardSummary"
                auditoria = component "Auditoria" "Registra eventos e contexto mínimo sem valores financeiros." "AuditService"
                repos = component "Persistência" "Consultas e gravações com escopo de workspace, visibilidade e bloqueios." "Repositories / Eloquent / Query Builder"
            }
            banco = container "Banco de dados" "Dados da aplicação, memberships, finanças e auditoria." "MySQL 8.4" {
                tags "Database"
            }
            arquivos = container "Armazenamento local" "Sessões, cache e arquivos de aplicação conforme configuração local." "Sistema de arquivos" {
                tags "Database"
            }
        }

        email = softwareSystem "Serviço SMTP" "Entrega de convites e recuperação de acesso; Mailpit captura mensagens no desenvolvimento." {
            smtp = container "SMTP local" "Captura mensagens sem entrega externa." "Mailpit"
        }

        pessoa -> saldoup "Usa pelo navegador"
        admin -> saldoup "Administra usuários pelo navegador"
        pessoa -> web "Acessa e gerencia recursos autorizados" "HTTP local / HTTPS em produção"
        admin -> web "Administra usuários" "HTTP local / HTTPS em produção"
        web -> banco "Lê e grava dados" "PDO / MySQL"
        web -> arquivos "Usa sessões, cache e arquivos locais"
        web -> smtp "Envia convites e recuperação" "SMTP"

        pessoa -> http "Interage com as páginas"
        admin -> http "Acessa a administração"
        http -> auth "Encaminha operações de acesso e administração"
        http -> membros "Encaminha operações de workspace"
        http -> financas "Encaminha operações financeiras"
        http -> cartoes "Encaminha operações de cartão"
        http -> dividas "Encaminha operações de dívida"
        http -> painel "Solicita indicadores"
        http -> arquivos "Mantém a sessão"
        auth -> repos "Consulta e persiste dados"
        membros -> repos "Consulta e persiste dados"
        financas -> repos "Consulta e persiste dados"
        cartoes -> repos "Consulta e persiste dados"
        dividas -> repos "Consulta e persiste dados"
        painel -> repos "Consulta dados autorizados"
        membros -> auditoria "Audita alterações"
        financas -> auditoria "Audita alterações"
        cartoes -> auditoria "Audita alterações"
        dividas -> auditoria "Audita alterações"
        auth -> auditoria "Audita alterações administrativas"
        auditoria -> repos "Persiste eventos"
        repos -> banco "Consulta e grava" "Eloquent / SQL"
        auth -> smtp "Envia recuperação de acesso" "SMTP"
        membros -> smtp "Envia convites" "SMTP"

        deploymentEnvironment "Desenvolvimento local" {
            deploymentNode "Host de desenvolvimento" "Docker Compose; portas publicadas apenas no loopback." "Docker" {
                deploymentNode "Container app" "Servidor embutido PHP; código e arquivos montados do host." "PHP 8.4" {
                    containerInstance web
                    containerInstance arquivos
                }
                deploymentNode "Container mysql" "Dados persistidos em volume nomeado." "MySQL 8.4" {
                    containerInstance banco
                }
                deploymentNode "Container mailpit" "SMTP interno e interface local na porta 8025." "Mailpit" {
                    containerInstance smtp
                }
            }
        }
    }

    views {
        systemContext saldoup "contexto" {
            include *
            autoLayout lr
        }
        container saldoup "containers" {
            include * smtp
            autoLayout lr
        }
        component web "componentes" {
            include * smtp
            autoLayout lr
        }
        deployment * "Desenvolvimento local" "desenvolvimento-local" {
            include *
            autoLayout lr
        }
        styles {
            element "Person" {
                background "#5b3d91"
                color "#ffffff"
                shape person
            }
            element "Software System" {
                background "#47336e"
                color "#ffffff"
            }
            element "Container" {
                background "#64508d"
                color "#ffffff"
            }
            element "Component" {
                background "#e5ddf0"
                color "#252035"
            }
            element "Database" {
                shape cylinder
            }
        }
    }
}
