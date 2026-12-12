# PRD — Documento de Requisitos do Produto

## Produto
SaaS multi-loja de cardápio digital e delivery. Cada loja atende em `dominio.com/{slug}`.

## Problema
A definir com o cliente.

## Usuários
Citados até agora (pelas rotas reservadas na T001): cliente final, loja (painel, cozinha, balcão), entregador e administração do sistema. Os perfis e permissões ainda serão definidos.

## Recursos conhecidos
| Recurso | Situação |
|---|---|
| Endereço próprio por loja, com isolamento de dados | Base pronta (T001) |
| Páginas de erro e de loja indisponível | Pronto (T001) |
| Identidade visual e componentes de interface | Pronto (T002) |
| Cardápio, pedidos, delivery | Aguardando as próximas tasks |
| Pagamento pelo Mercado Pago, com taxa da plataforma (padrão 1%) | Campos criados; integração aguardando |
| WhatsApp pela Evolution API | Campos criados; integração aguardando |

## Acesso (T003)
- 5 perfis: painel-dev, dono da loja, equipe, entregador e cliente final.
- O lojista cria a própria loja em `/criar-loja` (18 anos ou mais), com período `trial`.
- Falta definir: como o dono convida equipe e entregadores, troca entre lojas de quem tem mais de uma, cadastro do cliente final, texto dos Termos e da Política.

## LGPD (T004)
- Cadastro de lojista e de cliente com aceite registrado; menores de 18 informam o responsável.
- Marketing sempre opcional, com saída em um clique pelo e-mail.
- Cookies opcionais só depois do aceite.
