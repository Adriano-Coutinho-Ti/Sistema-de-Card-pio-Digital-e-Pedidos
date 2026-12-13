# ARCHITECTURE — Arquitetura e App Flow

## Rotas atuais
| Endereço | O que mostra |
|---|---|
| `/` | Página "Em construção" |
| `/{slug}` | Página da loja (provisória) |
| `/loja-indisponivel` | Aviso de loja suspensa |
| `/up` | Checagem de saúde do servidor |
| `/guia-visual` | Guia dos componentes (só ambiente local) |

## Acesso (T003)
| Rota | Quem acessa |
|---|---|
| `/entrar`, `/criar-loja`, `/recuperar-senha`, `/recuperar-senha/{token}` | visitante |
| `/sair` (POST) | logado |
| `/termos`, `/privacidade` | todos (texto provisório) |
| `/painel` | dono e equipe |
| `/painel/financeiro`, `assinatura`, `mercado-pago`, `configuracoes`, `dados-institucionais` | dono |
| `/entregador` | entregador |
| `/painel-dev` | painel-dev |

Entrada: valida → confere limite → autentica → nova sessão → guarda `store_id` → leva à área do perfil.
Cada página da loja: `auth` → `store.role` (loja da sessão + vínculo ativo) → define a loja atual → limpa ao final.

## Privacidade (T004)
| Rota | Função |
|---|---|
| `/criar-conta` | cadastro do cliente final |
| `/preferencias-cookies` | ver e salvar a escolha de cookies |
| `/descadastrar-marketing/{token}` | sair do marketing (link assinado) |

O banner e o rodapé estão nos layouts. A escolha fica no cookie `consentimento` (180 dias, criptografado) e em `consent_logs`.

## Painel da plataforma (T005)
| Rota | Função |
|---|---|
| `/painel-dev` | visão geral |
| `/painel-dev/lojas`, `/lojas/{id}`, `/taxa`, `/status` | gestão das lojas |
| `/painel-dev/planos` | planos do SaaS |
| `/painel-dev/integracoes`, `/testar` | credenciais globais |

A lista de lojas abre com esqueleto e busca a tabela no mesmo endereço.

## Painel da loja (T006)
| Rota | Função |
|---|---|
| `/painel/{slug}/configuracoes` (+ `identidade`, `legal`, `horarios`, `recebimento`) | dados da loja |
| `/painel/{slug}/equipe` | equipe e entregadores |
| `/primeiro-acesso` | troca da senha temporária |
| `/{slug}/privacidade` | dados legais da loja |

`/painel/configuracoes` e `/painel/dados-institucionais` redirecionam para a tela nova.

## Fluxo de `/{slug}`
1. Slug convertido para minúsculas; inválido ou reservado → 404.
2. Loja inexistente, excluída ou `cancelled` → 404.
3. Loja `suspended` → redireciona para `/loja-indisponivel`.
4. Loja `active` ou `trial` → vira a loja atual (`CurrentStore`) só durante a requisição.

## Onde fica cada coisa
| Parte | Arquivo |
|---|---|
| Resolução da loja | `app/Http/Middleware/ResolveStoreBySlug.php` |
| Isolamento | `app/Tenancy/CurrentStore.php`, `app/Models/Concerns/BelongsToStore.php`, `app/Models/Scopes/StoreScope.php` |
| Erros e logs | `bootstrap/app.php`, `app/Exceptions/ExceptionLogger.php`, `app/Support/LogSanitizer.php` |
| Layouts e componentes | `resources/views/layouts/`, `resources/views/components/ui/` |
| Comportamentos | `resources/js/app.js` |
| Páginas | `resources/views/` |
