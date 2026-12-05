# Lokalne demo AnimalHub

Z katalogu głównego uruchom backend i przygotuj konto.

```sh
docker compose up -d nginx
docker compose run --rm migrate
docker compose exec php php bin/console app:user:create demo@example.test
```

Użyj workspace’u, w którym konto ma rolę OWNER lub EDITOR. Jeśli go nie masz,
utwórz go przez API. W kliencie HTTP z obsługą ciasteczek użyj adresu
`http://127.0.0.1:8080`.

1. Pobierz token przez `GET /api/v1/csrf/login`. Wyślij go jako `X-CSRF-Token`
   do `POST /api/v1/login` z JSON-em zawierającym `email` i `password`.
2. W tej samej sesji pobierz token przez `GET /api/v1/csrf/write`. Wyślij go
   jako `X-CSRF-Token` do `POST /api/v1/workspaces` z JSON-em
   `{"name":"Demo AnimalHub","type":"personal"}`. Workspace pojawi się na liście po zalogowaniu.

```sh
cd apps/frontend
cp .env.example .env.local
```

`VITE_SPECIES_ID` w `.env.local` ma już przykładową wartość UUIDv7 z testu
backendu. Zmień ją, jeśli demo ma używać innego identyfikatora gatunku. Dane
logowania podaj w formularzu, a workspace wybierz z listy dostępnej po zalogowaniu.

```sh
npm ci
npm run dev
```

Otwórz adres Vite, domyślnie `http://127.0.0.1:5173`. Vite przekazuje `/api/`
do Nginx na porcie 8080, dzięki czemu przeglądarka używa jednego originu.
Po zmianie `.env.local` uruchom ponownie Vite. `npm run build` sprawdza typy
i buduje pliki statyczne.
