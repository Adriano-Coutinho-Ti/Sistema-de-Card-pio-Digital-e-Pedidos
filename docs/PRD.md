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

## Painel da plataforma (T005)
- Taxa de marketplace por loja: padrão 1,00%, de 0 a 50%.
- Loja suspensa sai do ar; reativada volta ao status anterior.
- Planos mostram valor, ciclo, teste, arrependimento de 7 dias e a taxa por pedido.
- Falta definir: cobrança das assinaturas (que marcará inadimplentes) e ligação da loja a um plano.

## Loja (T006)
- O lojista mantém identidade, dados legais, horários e equipe; os dados legais aparecem na vitrine.
- Funções: atendente, caixa, cozinha e entregador.
- Ainda não definido: diferença de permissões entre atendente, caixa e cozinha; convite para quem já tem conta.
