# TASKS — Plano de Implementação

| Task | Conteúdo | Situação |
|---|---|---|
| T001 | Fundação: Laravel + MySQL, multi-loja, slugs reservados, erros e logs | Concluída e no ar |
| T002 | Base visual e componentes de interface | Concluída e no ar |
| T003 | Cadastro, login, 5 perfis e permissões no servidor | Publicada; falta conferir o cadastro na VPS, e-mail e painel-dev |
| T004 | Controles de LGPD: consentimentos, menores, marketing e cookies | Publicada; falta conferir a gravação do consentimento na VPS |
| T006 | Configurações da loja, dados legais, horários e equipe | Enviada para a main; falta confirmar na VPS |
| T005 | Painel-dev: lojas, taxas, planos e integrações | Publicada; falta o acesso painel-dev na VPS |

## T001
- [x] Projeto Laravel e migrations base
- [x] Migration e model `Store`, com tokens criptografados
- [x] Slugs reservados e validação
- [x] Middleware de resolução da loja e isolamento por `tenant_id`
- [x] Mensagens genéricas, páginas de erro e log diário sem credenciais
- [x] Testes
- [x] Commit e envio ao GitHub
- [x] Implantação confirmada na VPS

## T002
- [x] Tokens de cor (tema claro e escuro)
- [x] Layouts e componentes
- [x] Efeitos (foco de luz, escala, magnético, revelar ao rolar, parallax)
- [x] Guia visual local e testes
- [x] Publicação na VPS

## T003
- [x] Campos novos em `users` e tabela `store_users`
- [x] Senhas em Argon2id
- [x] Middlewares `panel.dev` e `store.role`
- [x] Telas `/entrar`, `/criar-loja`, `/recuperar-senha` e nova senha
- [x] Limite de tentativas, log de segurança e testes
- [x] Conferência no navegador com os 5 perfis
- [x] Commit e envio ao GitHub
- [ ] Implantação confirmada na VPS
- [ ] Configurar envio de e-mail (SMTP) na VPS
- [ ] Criar o acesso painel-dev na VPS

## T004
- [x] Tabela `consent_logs` (só acrescenta)
- [x] Cadastro de cliente em `/criar-conta`
- [x] Menor de 18: dados e autorização do responsável
- [x] Marketing opcional e descadastro por link assinado
- [x] Banner de cookies com bloqueio prévio e link no rodapé
- [x] Testes e conferência no navegador
- [x] Commit, envio e implantação
- [ ] Texto definitivo dos Termos e da Política (revisão jurídica)

## T005
- [x] Visão geral com 4 indicadores
- [x] Lojas: busca, filtro, taxa, suspender e reativar, detalhes
- [x] Planos (criar, editar, excluir)
- [x] Integrações criptografadas e teste da Evolution API
- [x] Auditoria, testes e conferência no navegador
- [x] Commit, envio e implantação
- [ ] Criar o acesso painel-dev na VPS e cadastrar as credenciais reais

## T006
- [x] `store_hours`, novos campos da loja e da equipe
- [x] Validação de CNPJ (numérico e alfanumérico) e de cor
- [x] `/painel/{slug}/configuracoes` e `/equipe`, só para o dono
- [x] Primeiro acesso com senha temporária e aceites da LGPD
- [x] Dados legais na vitrine e em `/{slug}/privacidade`
- [x] Testes e conferência no navegador
- [ ] Commit, envio e implantação
- [ ] Volume em `/var/www/html/storage/app/public` na VPS
