# AnimalHub

AnimalHub is a modular platform for companion animals,
exotic pets, and aquarium keeping.

## Architecture

- Symfony 8 modular monolith
- Domain-Driven Design
- Hexagonal Architecture
- Vue 3 + TypeScript
- Python AI service
- Docker Compose

## Status

Early development — environment and architecture setup.

## Local backend

Copy the root `.env.example` to `.env` and fill in the three database
passwords. For a fresh database volume, Compose uses those values to
initialize PostgreSQL. Reuse the existing passwords if the volume is
already initialized. Use URL-safe values, such as random hex, for passwords
embedded in database URLs.

In `apps/backend/.env.local`, add your own `APP_SECRET`. You can generate
a value with `openssl rand -hex 32`. The backend directory is mounted in
the PHP container, so Symfony reads that file there as well.

```sh
docker compose up -d --build nginx
docker compose exec php composer install
docker compose run --rm migrate
docker compose run --rm -e APP_ENV=test migrate
docker compose exec php php bin/phpunit
```

Compose reads the root `.env` and shell variables for interpolation.
It sets `DATABASE_URL` in the PHP container from `DB_APP_PASSWORD` and
`POSTGRES_DB`, or from `DB_APP_DATABASE_URL` if supplied. The migration
service uses the separate migrator credentials. For PHP run directly on the
host, set `DATABASE_URL` in `apps/backend/.env.local` using the host port
`5433`. In the container, the Compose environment takes precedence over
that file.

Symfony loads public defaults from `apps/backend/.env` and documents an explicit
development-only example for `APP_SECRET`. A process variable takes
precedence over the dotenv files. The test environment skips `.env.local`,
uses the public test secret by default, and adds `_test` to the database name
for the standard PHPUnit run.
