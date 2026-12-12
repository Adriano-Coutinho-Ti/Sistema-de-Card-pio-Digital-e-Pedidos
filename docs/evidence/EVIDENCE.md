# EVIDENCE — Testes, Checkpoints e Gates

## 2026-12-12 — Página provisória "Em construção"

| Verificação | Resultado |
|---|---|
| Página servida localmente, visualização em celular (375x812) | OK |
| `docker build` | Não executado: Docker não está instalado nesta máquina |
| Implantação na VPS (build pelo Dockerfile) | OK — usuário confirmou que a página abriu |

## 2026-12-12 — T001 (fundação técnica)

| Verificação | Resultado |
|---|---|
| `php artisan test` (MySQL 8.4) | OK — 26 testes, 156 verificações |
| `php artisan migrate` | OK |
| `/loja-teste` em modo produção | 404 amigável |
| `/painel-dev` | 404; o model recusa o slug |
| Banco fora do ar | 500 genérico; erro completo no log diário |
| Falha simulada com senha e token | ausentes do log e da resposta (teste automatizado) |
| Instalação sem pacotes de desenvolvimento e com caches | OK, em cópia local |
| `composer audit` | nenhum alerta |
| `docker build` | **Não executado**: sem Docker nesta máquina |
| Publicação na VPS | Versão nova no ar (Apache), mas com erro 500 nas páginas |

### Gate da T001
Critérios do "Pronto quando" atendidos localmente. Falta: commit no repositório e publicação.

### Preparação automática do banco (MySQL local)
| Verificação | Resultado |
|---|---|
| Criar banco e usuário, duas vezes seguidas | OK |
| Migrations com o usuário criado | OK |
| Permissões do usuário | somente o banco dele |
| Senha de root errada / usuário `root` | recusados com mensagem sem senha |

### Teste do site publicado (2026-12-12)
| Endereço | Resultado |
|---|---|
| `/up` | 200 |
| `/`, `/loja-teste`, `/painel-dev`, `/loja-indisponivel` | **500** (esperado: 200, 404, 404, 200) |
| `/.env`, `/docs/MEMORY.md` | 404 (não expostos) |
| Acesso por `http://` | redireciona para `https://` |

T001 **não** aprovada na VPS até as páginas responderem.

Novo teste após reimplantar: mesmo resultado (500 nas páginas, `/up` 200).

### Resolução do erro 500 na VPS (2026-12-12)
Página temporária de diagnóstico: APP_KEY, criptografia, banco (4 migrations), sessões, cache, pastas e página inicial OK. Depois dessa implantação:

| Endereço | Resultado |
|---|---|
| `/` e `/loja-indisponivel` | 200 |
| `/loja-teste` e `/painel-dev` | 404 amigável |

**Causa não confirmada.** O erro sumiu com a nova implantação; a hipótese é que o contêiner anterior ainda usava configuração em cache, gerada antes do último ajuste das variáveis.

**Gate da T001: aprovado.** Página de diagnóstico removida em seguida.

Conferência final após nova implantação: `/diagnostico.php` 404; `/`, `/up` e `/loja-indisponivel` 200; `/loja-teste`, `/painel-dev`, `/.env` e `/docs/MEMORY.md` 404.

## 2026-12-12 — T002 (base visual)

| Verificação | Resultado |
|---|---|
| `php artisan test` | OK — 34 testes, 311 verificações |
| Menu hambúrguer em 375px | abre, prende o foco, fecha com Esc e devolve o foco; sem rolagem lateral |
| 768px: seleção, três pontos e acordeão por teclado | OK |
| Avisos | canto superior direito; vindos da sessão e do navegador |
| Contraste do texto renderizado | nenhum item abaixo de 4,5:1 (tema escuro: 34; claro: 32) |
| Revelar ao rolar | aparece ao rolar; sem JavaScript tudo visível |
| Movimento reduzido | coberto por regra CSS; **não simulado no navegador** |
| Efeitos de mouse (magnético, foco de luz) | **não verificados visualmente** |
| Compilação em cópia limpa (`npm ci` + build) | OK |
| `npm audit` | nenhum alerta |
| `docker build` | **Não executado**: sem Docker nesta máquina |

Defeito achado no teste e corrigido: o foco não entrava no menu de três pontos nem na lista de seleção.
