# Lokalne demo AnimalHub

Z katalogu głównego uruchom backend i przygotuj konto.

```sh
docker compose up -d nginx
docker compose run --rm migrate
docker compose exec php php bin/console app:user:create demo@example.test
```

Zaloguj się, wybierz lub utwórz workspace, a następnie dodaj zwierzę. Gatunek możesz wybrać
z katalogu lub pozostawić nieustalony.

```sh
cd apps/frontend
npm ci
npm run dev
```

Otwórz adres Vite, domyślnie `http://127.0.0.1:5173`. Vite przekazuje `/api/`
do Nginx na porcie 8080, dzięki czemu przeglądarka używa jednego originu.
`npm run build` sprawdza typy i buduje pliki statyczne.
