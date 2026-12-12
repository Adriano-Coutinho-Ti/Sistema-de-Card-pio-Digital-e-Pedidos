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

- Nova área da loja sempre com `auth` + `store.role:...`; financeiro e configurações só `owner`.
- Caminho fixo novo entra antes de `/{slug}` e em `config/reserved_slugs.php`.

- Script de terceiros só por `config/lgpd.php` (nunca direto na tela); e-mail sempre no layout base, com descadastro.
- Mudou o texto dos Termos ou da Política: mudar `policy_version`.

## Textos e processo
- Textos para o usuário em português, sem detalhe técnico.
- Testes antes de entregar; documentos de `docs/` atualizados a cada task.

## Interface
- Proibido: gradiente roxo (ou violeta/índigo), emoji ou brilho neon em títulos, grade de 3 cartões lado a lado.
- Alternar estruturas entre seções: destaque assimétrico, lista horizontal, bento de 2 ou 4 blocos.
- Títulos demonstrativos com ganho mensurável e prazo; nunca texto genérico. Em tela pública, não publicar número que o cliente não tenha confirmado.
- Tudo funciona por teclado, com foco visível; imagem sempre com `alt`; contraste mínimo 4,5:1.
- Conteúdo nunca depende de efeito: sem JavaScript ou com movimento reduzido, tudo fica visível.
- Usar os componentes de `components/ui` antes de criar outro.
- Páginas de erro continuam independentes do build (`resources/views/layout.blade.php`).

## Ferramentas de design (toda tela nova)
| Ferramenta | Para quê |
|---|---|
| `design-taste-frontend` (taste-skill) | direção visual antes de desenhar |
| `awesome-design-md` | referência de tipografia, cor, espaçamento, componentes e layout |
| `web-design-guidelines` | revisão da tela pronta |
| `playwright-cli` | abrir no navegador, em celular e computador, e conferir |

As regras de identidade da T002 valem acima das referências dessas ferramentas.
