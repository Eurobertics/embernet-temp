# embernet-auth — CLAUDE.md

## Projektrolle

**embernet-auth** ist der zentrale Authentifizierungs- und Autorisierungs-Service für EmberNet. Er verwaltet Benutzer, stellt JWT-Tokens aus und validiert diese für andere Services.

## Tech Stack

- **PHP 8.4** / **Symfony 8.0**
- **Doctrine ORM** / **MariaDB** — Benutzerdatenbank
- **lexik/jwt-authentication-bundle** — JWT-Ausstellung und -Validierung (`token_ttl: 3600`)
- **dama/doctrine-test-bundle** — Transaktions-Rollback in Integrationstests
- **PHPUnit 13** für Tests

## Verzeichnisstruktur

```
src/
├── Command/
│   ├── UserCreateCommand.php       # embernet:users:create
│   ├── UserListCommand.php         # embernet:users:list
│   ├── UserActivateCommand.php     # embernet:users:activate
│   ├── UserDeactivateCommand.php   # embernet:users:deactivate
│   ├── UserDeleteCommand.php       # embernet:users:delete
│   └── UserCleanupCommand.php      # embernet:users:cleanup (löscht inaktive User)
├── Controller/
│   ├── LoginController.php         # POST /api/v1/login
│   ├── LogoutController.php        # POST /api/v1/logout
│   ├── ValidateController.php      # POST /api/v1/validate
│   └── RefreshController.php       # POST /api/v1/refresh
├── Entity/
│   ├── User.php                    # UserInterface + PasswordAuthenticatedUserInterface
│   ├── RefreshToken.php            # SHA256-gehashter Token, isValid(), ManyToOne User
│   └── RevokedToken.php            # SHA256-gehashter Access Token, expiresAt aus JWT exp
├── Enum/
│   └── UserRole.php                # backed enum: User = 'ROLE_USER', Admin = 'ROLE_ADMIN'
├── Exception/
│   ├── AuthenticationException.php
│   └── PersistenceException.php
├── Repository/
│   ├── UserRepository.php          # save, findByUsername, findByEmail
│   ├── RefreshTokenRepository.php  # save, remove, findByTokenHash, deleteExpiredOrRevoked
│   └── RevokedTokenRepository.php  # save, remove, findByTokenHash, deleteExpired
├── Security/
│   ├── TokenAuthenticator.php      # Bearer EMBERNET_API_TOKEN auf allen /api/v1/ Routen
│   └── ApiAuthenticationEntryPoint.php
└── Service/
    └── AuthService.php             # authenticate, validateToken, createTokensForUser, getJwtExpiresAt

config/
├── packages/
│   ├── doctrine.yaml
│   ├── lexik_jwt_authentication.yaml
│   ├── security.yaml               # TokenAuthenticator, ROLE_API auf ^/api
│   └── ...
├── routes.yaml
└── services.yaml                   # TokenAuthenticator mit EMBERNET_API_TOKEN

migrations/
└── Version20260418191926.php       # Tabellen: users, refresh_tokens, revoked_tokens

tests/
├── Integration/
│   ├── Controller/
│   │   ├── LoginControllerTest.php     # 7 Tests
│   │   ├── LogoutControllerTest.php    # 6 Tests
│   │   ├── RefreshControllerTest.php   # 5 Tests
│   │   └── ValidateControllerTest.php  # 5 Tests
│   └── Repository/
│       └── UserRepositoryTest.php      # 4 Tests
└── Unit/
    ├── Entity/
    │   ├── UserTest.php
    │   └── RefreshTokenTest.php
    └── Service/
        └── AuthServiceTest.php         # 10 Tests

docker/
├── nginx.conf
├── default.conf        # Nginx Vhost (root: /app/public, PHP-FPM: 127.0.0.1:9000)
├── php-fpm.conf
├── php.ini
├── supervisord.conf    # Supervisor: nginx + php-fpm
├── entrypoint.sh       # Prod-Entrypoint: migrations + cache warmup
└── mariadb-test.sql    # Init-Script: erstellt embernet_auth_test DB
```

## API Endpunkte

Alle Routen erfordern `Authorization: Bearer <EMBERNET_API_TOKEN>`.

| Methode | Pfad | Body | Beschreibung |
|---|---|---|---|
| POST | `/api/v1/login` | `username`, `password` | JWT + Refresh Token ausstellen |
| POST | `/api/v1/logout` | `access_token`, `refresh_token` | Beide Tokens revozieren |
| POST | `/api/v1/validate` | `access_token` | JWT validieren (Signatur + Ablauf + Revokation) |
| POST | `/api/v1/refresh` | `refresh_token` | Token-Rotation: neuen JWT + Refresh Token, alten revozieren |

## Token-Strategie

- **JWT** (Access Token): RS256, TTL 3600s, via `lexik/jwt-authentication-bundle`
- **Refresh Token**: 30 Tage, SHA256-gehasht in DB, Rotation bei jedem `/refresh` (alter Token sofort revoziert)
- **Revozierte Access Tokens**: SHA256-Hash in `revoked_tokens` Tabelle, `expiresAt` aus JWT `exp` Claim
- **Logout**: Refresh Token `revokedAt` gesetzt, Access Token in `revoked_tokens` eingetragen

## Coding Conventions

- PHP 8.4 Features bevorzugen (enums, readonly, match)
- Dependency Injection via Konstruktor
- Namespace: `EmberNet\Auth` (PSR-4 → `./src`)
- Namespace Tests: `EmberNet\Auth\Tests` (PSR-4 → `./tests`)
- PHPUnit 13: `createStub()` für reine Rückgabewerte, `createMock()` + `expects()` nur wenn Call-Verifizierung nötig

## Common Commands

PHP läuft nicht auf dem Host — alle Befehle via `docker exec`:

```bash
# Cache leeren
docker exec embernet-auth php bin/console cache:clear

# Migrations ausführen
docker exec embernet-auth php bin/console doctrine:migrations:migrate

# Migration nach Entity-Änderung generieren
docker exec embernet-auth php bin/console doctrine:migrations:diff

# Tests ausführen
docker exec embernet-auth vendor/bin/phpunit

# JWT-Schlüsselpaar generieren (einmalig)
docker exec embernet-auth php bin/console lexik:jwt:generate-keypair

# User anlegen
docker exec embernet-auth php bin/console embernet:users:create <username> <email> <password>

# User auflisten
docker exec embernet-auth php bin/console embernet:users:list
```

## Stack starten (Dev)

```bash
# Via dev.sh (empfohlen — lädt .env.dev aus Projekt-Stamm automatisch)
./bin/dev.sh

# Manuell
docker compose --env-file ../../../.env.dev -f docker-compose.dev.yaml up -d
```

## Umgebungsvariablen

| Variable | Beschreibung |
|---|---|
| `DATABASE_URL` | MariaDB DSN (`mysql://embernet:embernet@mariadb-auth:3306/embernet_auth`) |
| `JWT_SECRET_KEY` | Pfad zum privaten JWT-Schlüssel |
| `JWT_PUBLIC_KEY` | Pfad zum öffentlichen JWT-Schlüssel |
| `JWT_PASSPHRASE` | Passphrase für den JWT-Schlüssel |
| `EMBERNET_API_TOKEN` | Bearer Token für Service-zu-Service Authentifizierung |
| `APP_ENV` | `dev` / `test` / `prod` |
| `APP_SECRET` | Symfony Secret |

## Datenbanken

| Datenbank | Zweck |
|---|---|
| `embernet_auth` | Hauptdatenbank (Dev + Prod) |
| `embernet_auth_test` | Testdatenbank (wird via `docker/mariadb-test.sql` automatisch angelegt) |
