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

Site publicado: CSS e JavaScript carregam (200); `/`, `/up`, `/loja-indisponivel` 200; `/loja-teste`, `/painel-dev`, `/guia-visual` 404. **Gate da T002: aprovado**, com os itens não verificados acima.

## 2026-12-12 — Revisão de design dos componentes
| Verificação | Resultado |
|---|---|
| Telas abertas com `playwright-cli` (390px e 1280px) | OK |
| Efeito magnético e foco de luz | OK (verificados agora) |
| Movimento reduzido simulado | tudo visível |
| Diretrizes da Vercel: cor do navegador, toque, títulos, algarismos, "Carregando…", confirmação ao excluir | corrigidos |
| `design-taste-frontend` e `awesome-design-md` | a aplicar nas telas da loja e do painel, que ainda não existem |

## 2026-12-12 — T003 (acesso e perfis)
- Testes escritos antes do código: 20 novos falharam, depois passaram.
- `php artisan test`: 56 aprovados, 500 verificações. `pint`, `npm run build` e `composer audit` sem problemas.
- MySQL local: senhas dos 5 perfis gravadas como `$argon2id$v=19$m=19456,t=2,p=1$...`.
- Navegador (playwright-cli), 5 perfis: cada um caiu na sua área; equipe recebeu 403 nas 5 rotas de dono; usuário comum e dono receberam 403 em `/painel-dev`.
- Telas em 375, 390, 1024 e 1280 px sem rolagem lateral; login com erro mostra campo marcado e toast.
- Nenhuma rota com `admin`; senhas de teste não aparecem no log de segurança.
- Dados de teste removidos do banco local.
- Revisão com as Web Interface Guidelines (Vercel): corrigidos o foco no primeiro campo com erro e o topo fixo sobre o campo em foco; teste novo (57 no total).
- Não verificado: `docker build`, envio real de e-mail, VPS.

## 2026-12-12 — T003 publicada (commit 9aa3381)
- VPS: `/entrar`, `/criar-loja`, `/recuperar-senha`, `/termos`, `/privacidade`, `/` e `/up` 200; `/painel`, `/painel/financeiro` e `/entregador` sem login redirecionam para `/entrar`; `/painel-dev` 403; `/admin`, `/guia-visual` e `/.env` 404.
- Cookies de sessão com `secure` e `httponly`.
- Não verificado: migration nova no banco da VPS (só um cadastro real confirma), envio de e-mail, acesso painel-dev.

## 2026-12-12 — T004 (LGPD)
- Testes antes do código: 14 novos falharam, depois passaram. `php artisan test`: 71 aprovados.
- Navegador: antes do aceite, nenhuma chamada a rastreador (só as do antivírus Kaspersky do computador local); após "Aceitar selecionados" com analíticos, só o script analítico de teste carregou.
- Recusar depois de aceitar recarrega a página sem o script; o formulário não se perde ao aceitar.
- Menor sem responsável não envia; com responsável cadastra e grava `parental_authorization`.
- Link de descadastro em 375 px: confirma com aviso e registra a revogação.
- MySQL local: `consent_logs` com hash de IP, versão e hora. Dados de teste removidos.
- Não verificado: e-mail real (sem SMTP), VPS.

## 2026-12-12 — T004 publicada (commit db3dfcb)
- VPS: `/criar-conta`, `/criar-loja`, `/entrar`, `/preferencias-cookies`, `/termos`, `/privacidade`, `/` e `/up` 200; `/painel` redireciona; `/painel-dev` e descadastro sem assinatura 403; `/.env` 404.
- Banner e link no rodapé presentes; único script carregado é o do próprio sistema.
- Não verificado: gravação em `consent_logs` na VPS (não gravei dados de teste na trilha real) e envio de e-mail.

## 2026-12-12 — T005 (painel-dev)
- Testes antes do código: 15 falharam, depois passaram. `php artisan test`: 85 aprovados.
- Navegador: usuário comum 403; esqueleto visível; busca e filtro; taxa 1% → 2,5% com aviso; suspender e reativar; plano criado; chave salva ausente do HTML; teste contra endereço morto mostra aviso genérico.
- MySQL local: valores de `platform_settings` criptografados; `audit_logs` com as alterações.
- 375 px sem rolagem lateral nas quatro telas. Nenhuma rota com `admin`. Dados de teste removidos.
- Não verificado: Evolution API real, VPS.

## 2026-12-12 — T005 publicada (commit 727929b)
- VPS: páginas públicas 200; `/painel-dev` e subrotas sem login redirecionam para `/entrar`; `/admin` e `/.env` 404.
- Não verificado: migrations novas no banco da VPS (só o acesso painel-dev confirma) e Evolution API real.

## 2026-12-13 — T006 (painel da loja)
- Testes antes do código: 16 falharam, depois passaram. `php artisan test`: 101 aprovados.
- Navegador: CNPJ inválido mantém os dados e foca o campo; salvar mostra "Configurações da loja atualizadas com sucesso."; roxo recusado; horários e pausa salvos; atendente e entregador cadastrados; acesso desativado; senha temporária some ao recarregar.
- Atendente: primeiro acesso, depois 403 em configurações e equipe.
- Vitrine e página legal mostram os dados da loja. 375 px sem rolagem lateral. Dados de teste removidos.
- Não verificado: VPS, `docker build`, volume de imagens.
