# Esquema do Backend

## `stores`
| Campo | Tipo | Observação |
|---|---|---|
| `id`, `uuid` | bigint, uuid | únicos |
| `name` | string | obrigatório |
| `slug` | string(60) | único (inclui excluídas) |
| `legal_name`, `cnpj`, `address`, `privacy_email`, `abuse_email` | string | opcionais |
| `status` | enum | `trial` (padrão), `active`, `suspended`, `cancelled` |
| `marketplace_fee_percent` | decimal(5,2) | padrão 1.00 |
| `mp_access_token_encrypted`, `mp_refresh_token_encrypted` | text | criptografados |
| `mp_user_id`, `mp_token_expires_at` | string, timestamp | opcionais |
| `evolution_instance_name` | string | opcional |
| `evolution_status` | string | padrão `disconnected` |
| `settings_json` | json | opcional |
| `created_at`, `updated_at`, `deleted_at` | timestamp | exclusão lógica |

## Tabelas padrão do Laravel
`password_reset_tokens`, `sessions`, `cache`, `jobs` e afins.

## `users`
| Campo | Tipo | Observação |
|---|---|---|
| `id`, `name` | bigint, string | |
| `email` | string | único, gravado em minúsculas |
| `phone` | string(20) | só dígitos |
| `birth_date` | date | opcional na tabela; obrigatória e 18+ no cadastro de loja |
| `password` | string | hash Argon2id |
| `is_platform_dev` | boolean | padrão falso; só o comando do servidor marca |
| `marketing_opt_in`, `marketing_opt_in_at` | boolean, timestamp | aceite opcional e separado |
| `terms_accepted_at`, `privacy_accepted_at` | timestamp | |
| `parental_consent_name`, `parental_consent_document_hash`, `parental_consent_at` | | reservados, ainda sem uso |

## `store_users`
| Campo | Tipo | Observação |
|---|---|---|
| `store_id`, `user_id` | chaves estrangeiras | par único |
| `role` | enum | `owner`, `staff`, `courier` |
| `is_active` | boolean | padrão verdadeiro |

## Os 5 perfis
| Perfil | Como é identificado |
|---|---|
| Painel-dev | `users.is_platform_dev` |
| Dono | vínculo `owner` |
| Equipe | vínculo `staff` |
| Entregador | vínculo `courier` |
| Cliente final | usuário sem vínculo (o cadastro de cliente virá com o pedido) |

## Relacionamentos
Toda tabela futura de loja: `tenant_id` → `stores.id`, com índice e chave estrangeira.

## `consent_logs` (T004)
| Campo | Observação |
|---|---|
| `user_id` | opcional, sem chave estrangeira para a trilha não mudar se o usuário for excluído |
| `session_token` | identificador do visitante (aleatório ou hash da sessão) |
| `ip_hash` | SHA-256 com sal (HMAC); o IP não é gravado |
| `user_agent` | até 512 caracteres |
| `consent_type` | `terms_privacy`, `marketing_email`, `analytics_cookies`, `marketing_pixels`, `parental_authorization` |
| `granted`, `policy_version`, `created_at` | a escolha, a versão do documento e a hora |

Novos campos em `users`: `parental_consent_relationship` (`mae`, `pai`, `tutor`, `outro`) e `marketing_unsubscribe_token`.

## `saas_plans` (T005)
`name`, `description`, `price_monthly`, `billing_cycle_days` (30), `trial_days` (7), `max_products` (vazio = sem limite), `is_active`.

## `platform_settings` (T005)
`key` (única), `value_encrypted`, `is_secret`, `updated_by`. Chaves: `evolution_url`, `evolution_api_key`, `mp_public_key`, `mp_access_token`, `mp_client_id`, `mp_client_secret`, `n8n_webhook_url`.

## `audit_logs` (T005)
`user_id`, `action`, `store_id`, `details` (json), `ip`, `created_at`. Só acrescenta.

## `stores` (T005)
Novo status `overdue` (inadimplente) e campo `status_before_suspension`.

## T006
- `stores`: `slogan`, `logo_path`, `banner_path`, `primary_color`, `zip_code`, `street`, `street_number`, `address_complement`, `district`, `city`, `state`, `support_phone`, `manual_status` (`open`, `paused` ou vazio).
- `store_hours`: um registro por loja e dia (0 = domingo), com dois turnos. Usa `store_id` (como pedido na task) e é acessada por `$store->hours()`, fora do filtro automático de `tenant_id`.
- `store_users`: `position` (`attendant`, `cashier`, `kitchen`) e `created_account`.
- `users`: `must_change_password`.
