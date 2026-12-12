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
`users`, `password_reset_tokens`, `sessions`, `cache`, `jobs` e afins. `users` ainda não está ligada a lojas; isso será definido junto com o login.

## Relacionamentos
Toda tabela futura de loja: `tenant_id` → `stores.id`, com índice e chave estrangeira.
