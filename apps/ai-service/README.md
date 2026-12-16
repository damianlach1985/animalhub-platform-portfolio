# AnimalHub AI service

Z katalogu `apps/ai-service` utwórz środowisko i uruchom usługę.

```sh
python3 -m venv .venv
source .venv/bin/activate
python -m pip install -r requirements.txt
python -m uvicorn main:app --reload
```

`POST /api/v1/animals/parse` przyjmuje JSON z polem `text` i używa
lokalnego parsera. Działa bez klucza API.

Aby włączyć `POST /api/v1/animals/preview`, ustaw `OPENAI_API_KEY` oraz
`OPENAI_MODEL` w środowisku procesu **przed** uruchomieniem Uvicorn.
Ustaw model dostępny w Twoim projekcie OpenAI, który obsługuje Responses API
i Structured Outputs. Klucz trzymaj poza repozytorium. Oba endpointy zwracają
`name`, `species_query` i `weight_grams`.

Testy działają lokalnie z atrapą transportu HTTP.

```sh
python -m pip install -r requirements-dev.txt
python -m pytest
```

`python evaluate_weight.py` porównuje parser lokalny z tym samym ekstraktorem
OpenAI, którego używa podgląd. Uruchomienie skryptu z prawdziwym kluczem
wykonuje płatne wywołania dla siedmiu przykładów.

## Podgląd z Symfony w Docker Compose

W głównym katalogu repozytorium, obok `compose.yaml`, utwórz
`.env.ai.local` z dwiema zmiennymi:

```dotenv
OPENAI_API_KEY=TU_WSTAW_SWÓJ_KLUCZ
OPENAI_MODEL=TU_WSTAW_IDENTYFIKATOR_MODELU
```

Zastąp przykłady własnym kluczem i identyfikatorem modelu dostępnego
w Twoim projekcie OpenAI, który obsługuje Responses API i Structured Outputs.
Git ignoruje ten plik, a kontekst budowania obrazu obejmuje tylko
`apps/ai-service`. Plik jest opcjonalny. Bez niego Compose działa, lokalny
`/parse` jest dostępny, a testy z atrapą API nie wymagają klucza.

Z głównego katalogu uruchom poniższe polecenia. Po zmianie `.env.ai.local`
ponownie wykonaj polecenie `up` z opcją `--force-recreate` dla `ai-service`.

```sh
docker compose --profile ai up -d --build nginx ai-service
docker compose exec php composer install
docker compose run --rm migrate
```

PHP używa domyślnie `http://ai-service:8000` przez sieć Compose.
Usługa AI nie publikuje portu na hoście. `ANIMAL_PREVIEW_BASE_URL` z głównego
`.env` pozwala wskazać inny wewnętrzny adres. Publiczne API Symfony udostępnia
`POST /api/v1/workspaces/{workspaceId}/animals/preview` pod tym samym originem
co pozostałe endpointy. Wymaga sesji, tokenu zapisu w `X-CSRF-Token` oraz roli
OWNER lub EDITOR. JSON ma pole `text`, a odpowiedź zawiera `name`, `species_query` i `weight_grams`. Brakujące pola
mają wartość `null`.

Limity mają domyślnie wspólne okno 60 s i wynoszą 5 prób na użytkownika oraz
20 na workspace. Można je zmienić w `apps/backend/.env.local` zmiennymi
`ANIMAL_PREVIEW_USER_LIMIT`, `ANIMAL_PREVIEW_WORKSPACE_LIMIT` i
`ANIMAL_PREVIEW_WINDOW_SECONDS`. Próba przyjęta przez Symfony zużywa limit
także wtedy, gdy FastAPI zwróci błąd lub przekroczy limit czasu.
