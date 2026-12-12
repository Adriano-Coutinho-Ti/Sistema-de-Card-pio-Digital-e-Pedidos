# TASKS — Plano de Implementação

| Task | Conteúdo | Situação |
|---|---|---|
| T001 | Fundação: Laravel + MySQL, multi-loja, slugs reservados, erros e logs | Concluída e no ar |
| T002 | Base visual e componentes de interface | Concluída e no ar |
| T003 | Cadastro, login, 5 perfis e permissões no servidor | Enviada para a main; falta confirmar na VPS |
| T004 | Aguardando | — |
| T005 | Aguardando | — |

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
