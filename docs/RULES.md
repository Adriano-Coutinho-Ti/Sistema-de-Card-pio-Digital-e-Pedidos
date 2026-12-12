# RULES — Livro de Regras

## Rotas e endereços
- Nunca usar o termo `admin` em rota, prefixo ou nome de arquivo de rota.
- Slug: minúsculas e hífens, 3 a 60 caracteres, `^[a-z0-9]+(?:-[a-z0-9]+)*$`, fora de `config/reserved_slugs.php`.
- Rota nova na raiz do domínio: declarar antes de `{slug}` em `routes/web.php` **e** incluir em `config/reserved_slugs.php`.

## Multi-loja
- Toda tabela com dados de loja tem `tenant_id` e o model usa o trait `BelongsToStore`.
- Rota de loja usa o middleware `store`. A loja vem da URL, nunca de um campo enviado pelo navegador.
- `DB::table()` e SQL direto **não** passam pelo filtro automático: evitar em dados de loja.
- Jobs e comandos definem a loja em `CurrentStore` antes de consultar.
- Quando houver login: conferir se o usuário pertence à loja da URL (a URL só escolhe a loja, não autoriza).

## Segurança
- Credenciais e tokens sempre com cast `encrypted`; nunca em texto puro nem em log.
- `status`, taxa e tokens nunca entram por atribuição em massa.
- Em produção o debug fica desligado.
- Segredos ficam nas variáveis do servidor, nunca no repositório.

## Textos e processo
- Textos para o usuário em português, sem detalhe técnico.
- Testes antes de entregar; documentos de `docs/` atualizados a cada task.
