# MEMORY — Memória da IA

## 2026-12-12

1. Criados os documentos do projeto em `docs/`, em branco (só o título).
2. Git iniciado, `README.md` criado e primeiro commit (`cb24aaa`) enviado para a branch `main` de https://github.com/Adriano-Coutinho-Ti/Sistema-de-Card-pio-Digital-e-Pedidos
3. Pasta `docs/` enviada ao GitHub, com autorização do usuário.
4. Usuário está conectando a VPS ao GitHub (branch `main`, caminho `/`, build por Dockerfile). Pendente: token do GitHub no painel (repositório privado) e um Dockerfile no projeto.
5. Repositório passou a ser público (conferido: acesso sem login responde 200), então o token do GitHub não é necessário.
6. Criada a página provisória "Em construção" (`site/index.html`), com `Dockerfile` (nginx, porta 80) e `.dockerignore`. Enviada para a `main`.
7. Usuário implantou na VPS e confirmou que a página abriu.
8. Próximo passo: receber o conteúdo da T001.
9. Recebida a T001 (fundação técnica). Laravel 13 instalado na raiz; página provisória passou para `resources/views/welcome.blade.php` e o Dockerfile de nginx foi trocado pelo do Laravel.
10. Implementado e testado: `stores`, slugs reservados, middleware por slug, isolamento por `tenant_id`, erros genéricos e log diário filtrado.
11. Decisões tomadas pela IA (o usuário pode mudar): loja `cancelled` dá 404; `trial` funciona e é o status padrão; `loja-indisponivel` e `up` somados aos slugs reservados; dados cadastrais opcionais.
12. Falhas achadas nos testes e corrigidas: valor vazava no log por causa de apóstrofo na mensagem do MySQL; testes podiam usar o banco do ambiente.
13. Banco na VPS: `codernex_sql-codernex:3306`. Criado `docker/prepare-database.php` para criar banco e usuário na implantação.
14. T001 enviada para a `main`. Pendente: usuário configurar variáveis, implantar e confirmar. Depois, receber a T002.
15. Após o envio, o banco `cardapio` não apareceu no phpMyAdmin da VPS. Aguardando o log da implantação. Alternativa: criar o banco por SQL no phpMyAdmin, sem informar a senha do root ao sistema (o servidor MySQL é compartilhado com outros sistemas).
16. Variáveis cadastradas. Site com erro 500 nas páginas (`/up` ok). Aguardando nova implantação e, se persistir, a linha de erro do log do container. URL: https://sistema-cardapio-sistema-pedidos.tolici.easypanel.host
17. Novo teste após nova implantação: páginas continuam com erro 500, `/up` ok. Falta a linha de erro do log do container.
18. Banco e tabelas confirmados no phpMyAdmin. Após publicar uma página temporária de diagnóstico (nova implantação), o site passou a funcionar; causa do 500 não confirmada. Página removida.
19. T001 concluída e no ar. Pendência fora da task: conferir o volume de logs na VPS. Próximo passo: receber a T002.
20. Conferido no servidor: diagnóstico removido e páginas respondendo como esperado. Aguardando a T002.
21. T002 recebida e implementada: tokens, layouts, componentes, efeitos e `/guia-visual` (local). Dockerfile ganhou etapa de build com Node.
22. Decisões da IA: botões em `#C2410C` e `#047857` por contraste; acordeão com `<details>` nativo; páginas de erro sem dependência do build; títulos das páginas públicas provisórias sem números.
23. T002 enviada para a `main`, com autorização do usuário. Pendente: confirmar o site na VPS. Depois, receber a T003.
24. T002 conferida no servidor. Aguardando a T003.
25. Usuário pediu: telas da loja e do painel seguindo taste-skill, web-design-guidelines, awesome-design-md e playwright-cli (já instaladas). Revisados os componentes e aplicados ajustes (sem commit).
26. T003 recebida e implementada no computador local: usuários, vínculos, middlewares, telas de acesso, painéis mínimos, log de segurança.
27. Decisões da IA: loja em uso guardada na sessão; loja suspensa só para o dono; 18+ no cadastro de loja; consentimento dos pais só reservado na tabela; seeder sem conta de exemplo; painel-dev criado por variáveis do servidor; `/termos` e `/privacidade` com texto provisório. Aguardando autorização para publicar.
28. T003 enviada para a `main` com autorização do usuário e conferida no servidor. Pendente: usuário fazer o primeiro cadastro na VPS. Depois, receber a T004.
29. Usuário confirmou a loja criada na VPS (tabelas da T003 ativas).
30. T004 recebida e implementada no computador local. Decisões: criado `/criar-conta` (a task pede cadastro de cliente, que não existia); cadastro de loja passa a aceitar menor com autorização; banner com "Aceitar todos" além dos três botões pedidos. Aguardando autorização para publicar.
31. T004 enviada para a `main` com autorização do usuário e conferida no servidor. Pendente: usuário escolher os cookies no site para confirmar a gravação. Depois, receber a T005.
32. Usuário confirmou a gravação dos cookies na VPS.
33. T005 recebida e implementada no computador local. Decisões: status `overdue` criado (sem cobrança, nada o marca ainda); auditoria em tabela, pois o log em arquivo se perde na implantação; indicadores de receita e volume zerados até existirem cobranças e pedidos; visitante em `/painel-dev` agora vai para o login. Aguardando autorização para publicar.
34. T005 enviada para a `main` com autorização do usuário e conferida no servidor. As 5 tasks iniciais foram entregues. Pendentes: acesso painel-dev na VPS, SMTP, textos legais, segundo fator no painel-dev.
35. T006 recebida e implementada no computador local. Decisões: conta existente não é reaproveitada; primeiro acesso obriga senha própria e aceites; `/painel/configuracoes` redireciona; loja ganha cor, horários e status manual. Aguardando autorização para publicar.
