# LaraNotes

API-only Laravel 13 backend for a note-taking app with a built-in password manager.
Two modes, two MariaDB databases:

- **Public mode** — users log in with JWT and manage plain notes in `laranotes_public`.
- **Private mode** — the user sets a separate vault password (Argon2id hash) and unlocks it
  to get a short-lived vault JWT. Private notes and password-manager entries live in
  `laranotes_private`, encrypted at rest with AES-256-GCM (Laravel `APP_KEY`).

## Requirements

- PHP 8.3+ with `mbstring`, `curl`, `dom`, `xml`, `bcmath`, `pdo_mysql`
- Composer 2
- MariaDB / MySQL

## Setup

```bash
# 1. databases (run as a MariaDB admin)
mysql -u root -p <<'SQL'
CREATE DATABASE laranotes_public  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE laranotes_private CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE laranotes_public_test  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE laranotes_private_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'laranotes'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON laranotes_public.*  TO 'laranotes'@'localhost';
GRANT ALL PRIVILEGES ON laranotes_private.* TO 'laranotes'@'localhost';
GRANT ALL PRIVILEGES ON laranotes_public_test.*  TO 'laranotes'@'localhost';
GRANT ALL PRIVILEGES ON laranotes_private_test.* TO 'laranotes'@'localhost';
FLUSH PRIVILEGES;
SQL

# 2. app
composer install
cp .env.example .env
php artisan key:generate
# set DB_PASSWORD / PRIVATE_DB_PASSWORD / JWT_SECRET (openssl rand -base64 48)

# 3. schema — public first, then the private database
php artisan migrate --force
php artisan migrate --force --database=private --path=database/migrations/private

# 4. run
php artisan serve
```

## Modes

| Mode | Auth | Storage |
|------|------|---------|
| Public notes | `Authorization: Bearer <access token>` | `laranotes_public.notes` (plaintext) |
| Private notes / credentials | `Authorization: Bearer <vault token>` | `laranotes_private` (AES-256-GCM ciphertext) |

The vault token is separate from the login token so a stolen access token cannot read
private data, and the vault password is required again after its TTL (15 min default).

## Endpoints

| Method | Path | Auth | Body |
|--------|------|------|------|
| POST | `/api/auth/register` | — | `name`, `email`, `password`, `password_confirmation` |
| POST | `/api/auth/login` | — | `email`, `password` |
| GET | `/api/auth/me` | access | — |
| GET/POST | `/api/notes` | access | `title`, `body` |
| GET/PUT/PATCH/DELETE | `/api/notes/{id}` | access | `title`, `body` |
| POST | `/api/private/setup` | access | `password`, `password_confirmation` (first time only) |
| POST | `/api/private/unlock` | access | `password` → `vault_token` |
| GET/POST | `/api/private/notes` | vault | `title`, `body` |
| GET/PUT/PATCH/DELETE | `/api/private/notes/{id}` | vault | `title`, `body` |
| GET/POST | `/api/private/credentials` | vault | `name`, `username`, `password`, `url`, `notes` |
| GET/PUT/PATCH/DELETE | `/api/private/credentials/{id}` | vault | same as create |

`POST /api/auth/register` and `/api/auth/login` return
`{ user, token, token_type: "Bearer", expires_in }`.
`/api/private/setup` and `/api/private/unlock` return
`{ vault_token, token_type: "Bearer", expires_in }`.

## Security notes

- Login and vault passwords are hashed with **Argon2id** (`HASH_DRIVER=argon2id`).
- Private note bodies and credential passwords/notes are **encrypted** (not hashed) with
  Laravel's AES-256-GCM `encrypted` cast — hashing is one-way and would make a password
  manager useless. Rotating `APP_KEY` makes existing private data unreadable.
- JWTs are HS256-signed with a dedicated `JWT_SECRET`; access and vault tokens carry a
  `scope` claim and cannot be used interchangeably.
- Login/unlock are rate limited (10/min and 5/min per IP).
- Every query is scoped to the authenticated user; foreign ids return 404.

## Tests

```bash
php artisan test
```

Tests run against the `*_test` databases and cover hashing, encryption at rest, JWT scopes,
CRUD, and per-user isolation.

## Docker

```bash
cp .env.docker.example .env.docker
# fill APP_KEY (php artisan key:generate --show), JWT_SECRET (openssl rand -base64 48),
# DB_PASSWORD and MARIADB_ROOT_PASSWORD, then leave the file alone: the MariaDB
# volume is initialized with those passwords.

docker compose up -d --build
curl -H 'Accept: application/json' http://localhost:8080/up
```

- `web` — nginx on port 8080 (change the mapping in `compose.yaml`), gzip + static caching.
- `app` — php-fpm 8.4 with opcache (timestamps off), authoritative classmap, baked
  route/view/event caches; runs both migrations and `config:cache` on boot.
- `db` — MariaDB 11.8 with a tuned `my.cnf`; both databases and the app user are
  created by `docker/mariadb/init/01-private-db.sh` on first boot.

The image is immutable: rebuild after code changes. Logs go to stdout/stderr.
If `apk` downloads are slow during a build, `export ALPINE_MIRROR=<mirror>` first.

```bash
docker compose logs -f app web
docker compose exec app sh
docker compose down            # add -v to wipe the DB volume
```

If `.env.docker` is lost or overwritten, the app cannot log into the existing volume:
restore the values, or `docker compose down -v` to re-initialize from scratch.

## Postman

Import `postman/LaraNotes.postman_collection.json` (File → Import) and run the folders in
order 1 → 5. The collection variables `access_token`, `vault_token`, `note_id`,
`private_note_id` and `credential_id` are filled automatically by the test scripts.
