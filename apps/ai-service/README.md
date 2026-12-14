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
`name` i `weight_grams`.

Testy działają lokalnie z atrapą transportu HTTP.

```sh
python -m pip install -r requirements-dev.txt
python -m pytest
```

`python evaluate_weight.py` porównuje parser lokalny z tym samym ekstraktorem
OpenAI, którego używa podgląd. Uruchomienie skryptu z prawdziwym kluczem
wykonuje płatne wywołania dla czterech przykładów.
