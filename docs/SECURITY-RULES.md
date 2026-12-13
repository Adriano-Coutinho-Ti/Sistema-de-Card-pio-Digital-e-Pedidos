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

## Acesso (T003)
| Regra | Como está implementada |
|---|---|
| Senha nunca em texto | Argon2id (19 MiB, 2 iterações), cast `hashed`; fora do log e da sessão |
| Senha forte | 8+ com maiúscula, minúscula e número; painel-dev 12+ |
| Força bruta | 5 falhas por minuto por e-mail e por IP; cadastro e recuperação com 6 envios por minuto por IP |
| Não revelar contas | mensagem única no login; mesma resposta na recuperação, com envio após a resposta |
| Papel conferido no servidor | `EnsureStoreRole` lê loja da sessão e vínculo ativo no banco a cada requisição; campos e parâmetros do navegador são ignorados |
| Equipe sem financeiro e configurações | rotas com `store.role:owner` |
| Painel da plataforma | `EnsurePanelDev`: só `is_platform_dev === true`, senão 403 |
| Loja suspensa ou cancelada | suspensa: só o dono entra; cancelada: ninguém |
| Acesso negado registrado | canal `security` (`storage/logs/security-*.log`, 90 dias), e-mail mascarado, sem senha |
| Sessão | ID novo ao entrar; destruída ao sair; troca de senha encerra as outras sessões |
| Link de recuperação | sempre de `APP_URL`, vale 60 minutos e um único uso |
| Sem conta padrão | o seeder não cria usuários; painel-dev só por variáveis do servidor (`painel-dev:criar`) |

### Limites conhecidos do acesso
- Sem confirmação de e-mail: alguém pode se cadastrar com o e-mail de outra pessoa (ela recupera a conta pela redefinição de senha, mas a loja criada continua ligada à conta).
- O cadastro informa quando o e-mail já existe.
- Quem souber o e-mail de alguém pode bloquear o login dele por 1 minuto de cada vez.
- Ainda não há segundo fator no painel-dev.
- `SESSION_SECURE_COOKIE` precisa estar `true` na VPS.

## LGPD (T004)
| Regra | Como está implementada |
|---|---|
| Sem cadastro sem aceite | validado no servidor; aceite e usuário gravados na mesma transação |
| Trilha de auditoria | `ConsentLog` recusa alterar e apagar |
| Versão do documento | `config/lgpd.php` (`policy_version`); mudar a versão reapresenta o banner |
| Coleta mínima | cliente: nome, e-mail, nascimento e senha; dados do responsável só para menores; nenhum documento é coletado |
| Nada pré-marcado | marketing e cookies opcionais |
| Rastreadores | declarados em `config/lgpd.php`, ficam em `<template>` inerte até o aceite da categoria |
| Descadastro | link assinado, um clique, também registra a revogação |
| Log de erros | nascimento e dados do responsável são removidos |
| Treino de IA | os dados não são usados |

### Limites conhecidos (LGPD)
- A autorização do responsável é **declarada pelo próprio menor**; não há verificação. Para crianças (menores de 12) a LGPD (art. 14) pede consentimento específico do responsável e esforço razoável de conferência.
- Menor de idade pode criar loja com autorização declarada; a validade do contrato precisa de revisão jurídica.
- Termos e Política ainda são rascunho.
- A imutabilidade é garantida pela aplicação, não pelo banco.
- Contas criadas antes da T004 não têm registro em `consent_logs`.
- Falta definir prazo de retenção dos registros e a tela para a pessoa consultar, exportar ou excluir os dados.

## Painel da plataforma (T005)
| Regra | Como está implementada |
|---|---|
| Só o painel-dev | todas as rotas `/painel-dev` com `auth` + `panel.dev`, conferido antes de buscar registros |
| Credenciais criptografadas | todo `platform_settings` usa a `APP_KEY` |
| Segredo nunca volta à página | só `••••••••` + 4 últimos caracteres; campo vazio mantém o valor |
| Segredo fora de sessão e log | `dontFlash` e filtro do log |
| Chave não vai para outro servidor | trocar o endereço da Evolution exige digitar a chave de novo |
| Teste de conexão sem vazamento | sem redirecionamento, com tempo limite; mensagens genéricas; 10 por minuto |
| Auditoria | taxa, status, planos e integrações (só os nomes das chaves) em `audit_logs` |

### Limites conhecidos (painel)
- Ainda sem segundo fator no painel-dev, que agora controla credenciais e taxas. É a próxima proteção recomendada.
- Perder ou trocar a `APP_KEY` obriga a cadastrar as credenciais de novo. Guardar uma cópia em local seguro.

## Painel da loja (T006)
| Regra | Como está implementada |
|---|---|
| Só o dono da própria loja | `store.role:owner`; em `/painel/{slug}` o vínculo é conferido com a loja do endereço |
| Sem reaproveitar contas | a equipe só é criada com e-mail novo |
| Sem tomar contas | o dono só redefine senha de conta criada pela própria loja e sem outro vínculo; depois que a pessoa usa o link por e-mail, nunca mais |
| Senha temporária | gerada pelo sistema, mostrada uma vez, troca obrigatória, sessões encerradas |
| LGPD da equipe | aceites e data de nascimento no primeiro acesso |
| Texto do lojista | `strip_tags` antes de gravar e escape na saída |
| Imagens | só JPG, PNG e WebP até 2 MB, nome aleatório; sem SVG |
| Auditoria | alterações de dados e da equipe em `audit_logs` |

### Limites conhecidos
- O CNPJ é conferido pelos dígitos, não na Receita Federal.
- "Loja Aberta Agora" permanece até o dono mudar.
- As imagens se perdem a cada implantação enquanto não houver volume em `storage/app/public`.
