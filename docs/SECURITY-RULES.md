# Security Rules — Regras de Segurança

## Regras em uso

| Regra | Como está implementada |
|---|---|
| A imagem publicada leva somente os arquivos do site; `docs/` não vai para o servidor web | `.dockerignore` libera apenas `site/`; o `Dockerfile` copia apenas `site/` |
| Nenhuma senha, token ou chave no repositório (ele é público) | Segredos ficam nas configurações do painel da VPS |

A pesquisa de cibersegurança completa será feita quando as funções do sistema estiverem definidas.
