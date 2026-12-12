# Security Rules — Regras de Segurança

## Em uso (T001)
| Regra | Como está implementada |
|---|---|
| Isolamento entre lojas, falhando fechado | `BelongsToStore` + `StoreScope`; sem loja, nada é lido nem gravado; `tenant_id` não muda |
| Dado de outra loja responde 404 | filtro aplicado antes da busca dos models da rota |
| Slugs reservados | `config/reserved_slugs.php`, conferido no model e no middleware |
| Tokens criptografados | cast `encrypted` (AES-256-CBC com `APP_KEY`), ocultos em JSON |
| Campos críticos protegidos | `status`, taxa e tokens fora do `$fillable` |
| Sem detalhe interno ao usuário | páginas 403/404/419/429/500/503 em português |
| Debug desligado em produção | `config/app.php` ignora `APP_DEBUG=true` |
| Log sem segredos | `LogSanitizer` filtra chaves sensíveis, tokens e valores de SQL; pilha sem argumentos; formato JSON, uma entrada por linha |
| IP real atrás do proxy | `TRUSTED_PROXIES` restrito a redes privadas |
| Publicação limpa | `.dockerignore` deixa fora `.env`, `docs/`, testes; só `public/` é servida |
| CSRF e XSS | proteção padrão do Laravel; saída sempre com `{{ }}` |
| Versão do servidor oculta | `ServerTokens Prod`, `expose_php=Off` |
| Sem segredos no repositório (público) | `.env` no `.gitignore` |
| Sistema não usa o root do banco | usuário próprio com acesso só ao banco dele; a senha do root é removida do processo antes de iniciar o servidor web (apagar do painel após o primeiro uso) |

## Limites conhecidos
- O filtro por loja não alcança `DB::table()` nem SQL direto.
- O log ainda guarda nome, e-mail, telefone e endereço enviados em formulários que falharem. Restringir o acesso ao servidor; reavaliar quando houver dados de clientes (LGPD).
- O filtro de log se baseia em nomes de campos e padrões conhecidos; campo sensível com nome incomum precisa ser acrescentado.

## A fazer, conforme as funções chegarem
| Área | Necessidade |
|---|---|
| Login | limite de tentativas, senhas fortes, segundo fator na administração, usuário conferido contra a loja da URL |
| Navegador | HTTPS obrigatório, HSTS, CSP, `X-Frame-Options`, `X-Content-Type-Options`, cookie `secure` |
| Abuso | limite de requisições por IP e por loja; cache com a loja na chave |
| Mercado Pago | validar `x-signature` e `x-request-id` do webhook (SDK oficial), conferir o pagamento na API, não processar duas vezes, OAuth com `state` |
| Evolution API | versão atualizada (2.3.3 corrigiu leitura de arquivos sem login), chave global só no servidor, token por instância, painel não exposto, webhook autenticado, texto recebido tratado como não confiável |
| Uploads | validar tipo e tamanho, nome gerado, nunca executar |
| Banco e VPS | reduzir os privilégios do usuário MySQL após estabilizar, MySQL sem porta pública, firewall, SSH por chave, backups testados, atualizações |
| Dependências | `composer audit` a cada entrega |
| LGPD | política de privacidade, mínimo de dados, prazo de retenção, plano de incidente (comunicação à ANPD em 3 dias úteis; prazo em dobro para pequeno porte, a confirmar no texto oficial) |

## Pesquisa (2026-12-12)
- [OWASP Multi-Tenant Security](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html)
- [OWASP Laravel](https://cheatsheetseries.owasp.org/cheatsheets/Laravel_Cheat_Sheet.html)
- [OWASP Logging](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)
- [Mercado Pago — Webhooks](https://www.mercadopago.com.br/developers/pt/docs/your-integrations/notifications/webhooks) (não detalha o cálculo da assinatura)
- [Evolution API — versões](https://github.com/EvolutionAPI/evolution-api/releases) (visto só pelo resumo da busca)
- LGPD: apenas fontes secundárias pela busca; confirmar na Resolução CD/ANPD nº 15/2024

## Interface (T002)
| Regra | Como está implementada |
|---|---|
| Texto de sessão e dados não viram código | `Js::from` nos componentes, `x-text` e `{{ }}` |
| Guia visual fora de produção | a rota responde 404 fora do ambiente local |
| Sem scripts ou fontes de terceiros | tudo compilado e servido pelo próprio sistema |

Pendência para a CSP: o Alpine padrão exige `unsafe-eval`; ao ativar a política, avaliar o pacote `@alpinejs/csp`.
