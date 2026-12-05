# Lokalne demo AnimalHub

Z katalogu głównego uruchom backend i przygotuj konto.

```sh
docker compose up -d nginx
docker compose run --rm migrate
docker compose exec php php bin/console app:user:create demo@example.test
```

```sh
cd apps/frontend
cp .env.example .env.local
```

`VITE_SPECIES_ID` w `.env.local` ma już przykładową wartość UUIDv7 z testu
backendu. Zmień ją, jeśli demo ma używać innego identyfikatora gatunku. Dane
logowania podaj w formularzu. Po zalogowaniu wybierz workspace z listy albo
podaj nazwę i kliknij **Utwórz workspace**. Aplikacja wybierze nowy workspace
automatycznie, aby można było od razu dodać zwierzę.

```sh
npm ci
npm run dev
```

Otwórz adres Vite, domyślnie `http://127.0.0.1:5173`. Vite przekazuje `/api/`
do Nginx na porcie 8080, dzięki czemu przeglądarka używa jednego originu.
Po zmianie `.env.local` uruchom ponownie Vite. `npm run build` sprawdza typy
i buduje pliki statyczne.
