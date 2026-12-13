# TRD — Documento de Requisitos Técnicos

| Item | Escolha |
|---|---|
| Linguagem | PHP 8.4 (mínimo 8.3) |
| Framework | Laravel 13 |
| Banco | MySQL 8.4 |
| Front-end | Blade, Tailwind 4, Alpine.js 3 (com plugin focus), Vite 8 |
| Testes | PHPUnit 12; estilo com Laravel Pint |
| Hospedagem | VPS Hostinger, build pelo `Dockerfile` (Apache, porta 80) |
| Idioma e fuso | `pt_BR`, `America/Sao_Paulo` |

## Ambiente local (WampServer)
PHP em `C:\wamp64\bin\php\php8.4.15` (o padrão do PATH é 8.0 e não roda o projeto). MySQL na porta 3307; bancos `cardapio_dev` e `cardapio_test`.

```
composer install
copy .env.example .env      # preencher banco
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan test
```

## Banco na VPS
Servidor `codernex_sql-codernex:3306`. Ao iniciar, `docker/prepare-database.php` cria o banco e o usuário, se `DB_ROOT_PASSWORD` estiver definida.

## Variáveis no servidor
| Variável | Valor |
|---|---|
| `APP_KEY` | gerada com `php artisan key:generate --show`; guardar cópia segura (sem ela os tokens salvos se perdem) |
| `APP_URL` | endereço com `https://` |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` (padrão da imagem) |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | do MySQL da VPS |
| `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE` | `true` |
| `RUN_MIGRATIONS` | `true` para criar as tabelas ao iniciar |
| `DB_ROOT_PASSWORD` | só na primeira implantação: cria o banco e o usuário; apagar depois |
| `TRUSTED_PROXIES` | rede do proxy, se diferente das redes privadas |

Criar **volume persistente** em `/var/www/html/storage/logs`; sem ele os logs somem a cada implantação.

**Depois de mudar qualquer variável no painel, implante novamente:** a configuração é guardada em cache quando o contêiner inicia.

## Acesso (T003)
- Hash: Argon2id (`config/hashing.php`); o PHP da VPS precisa ter suporte (a imagem `php:8.4-apache` tem).
- E-mail: com `MAIL_MAILER=log` nenhum e-mail é enviado. Configurar `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`.
- `APP_URL` precisa ser o endereço público (usado no link de recuperação).
- `SESSION_SECURE_COOKIE=true` em produção.
- Painel-dev: definir `PANEL_DEV_EMAIL` e `PANEL_DEV_PASSWORD`, implantar, e apagar as duas variáveis depois.

## LGPD (T004)
- `LGPD_IP_SALT` (opcional): sal do hash de IP; sem ele usa a `APP_KEY`.
- Novo rastreador: acrescentar em `config/lgpd.php` > `scripts`, nunca direto no layout.
- Novo e-mail: estender `emails.layouts.base` e passar `unsubscribeUrl`.

## Arquivos enviados (T006)
- Logos e banners ficam em `storage/app/public` e são servidos por `public/storage` (`storage:link` na inicialização).
- **Na VPS, montar um volume em `/var/www/html/storage/app/public`.**
