# AnimalHub Platform Portfolio — decyzje architektoniczne

**Stan na:** 2026-11-15  
**Status:** żywy dokument; odróżniamy decyzje zaakceptowane od hipotez do weryfikacji.  
**Przeznaczenie:** źródło ustaleń w repozytorium `animalhub-platform-portfolio`, najlepiej `docs/architecture/architecture-decisions.md`.

## 1. Wizja produktu — POTWIERDZONE

AnimalHub to platforma do hobbystycznej i profesjonalnej opieki nad zwierzętami oraz zarządzania hodowlami, od jednego zwierzęcia do dużej kolekcji. Docelowo może wspierać schroniska i fundacje (przyjęcia, opieka, adopcje, domy tymczasowe). Nie jest to system do przemysłowej produkcji zwierzęcej / hodowli bydła rzeźnego.

Główne ścieżki produktu: zwierzęta towarzyszące (*Companion*), egzotyka / terrarystyka (*Exotic*) oraz akwarystyka (*Aquarium*). To **widoki/obszary doświadczenia użytkownika, nie automatycznie trzy bounded contexts**. Podział tylko według gatunku jest niespójny, bo akwarium oznacza środowisko, a papuga, żółw i inne gatunki pasują do wielu kategorii.

Pierwsze cztery scenariusze reprezentatywne:
1. **Pies** — indywidualna kartoteka, gatunek, podstawowa historia, opieka, zdrowie w dalszym etapie, znani i nieznani rodzice, pochodzenie.
2. **Wąż** — indywidualna kartoteka, karmienia i pomiary, terrarium / pojemnik rack → regał → pomieszczenie, historia przenosin.
3. **Ptaszniki** — np. 500 młodych po kokonie jako partia, zmiany liczebności, podziały, wydzielanie pojedynczych osobników bez utraty pochodzenia.
4. **Ryby w akwarium** — akwarium jako HousingUnit, kilka jednorodnych gatunkowo partii (np. neony i kiryski), opcjonalne indywidualne kartoteki wartościowych ryb, wybrane parametry wody.

## 2. Główna architektura — POTWIERDZONE / KIERUNEK

- **Backend:** PHP 8.4, Symfony 8.1 (aktualny stan), Doctrine ORM/DBAL, Doctrine Migrations, MySQL 8.4.
- **Frontend:** Vue 3 + TypeScript (planowany), osobna aplikacja w monorepo.
- **AI:** osobny serwis Python/FastAPI w przyszłości, wyłącznie po zdefiniowaniu prawdziwego przypadku użycia i zabezpieczeń.
- **Architektura wdrożeniowa:** modularny monolit backendu, bez dzielenia od początku na mikroserwisy.
- **DDD:** model bogaty w zachowania i niezmienniki; język domenowy; agregaty wyznaczane granicami spójności, nie według tabel.
- **Architektura heksagonalna (Ports & Adapters):** domena bez zależności od Symfony, Doctrine i HTTP. Application koordynuje przypadki użycia; Infrastructure implementuje adaptery i porty. Umiejscowienie portów zależy od ich właściciela w modelu.
- **CQRS:** rozdział `Command`/`Query` i handlerów na poziomie Application tam, gdzie ma uzasadnienie; **bez osobnych baz odczytu/zapisu na starcie**.
- **Vertical slices:** funkcjonalności implementowane end-to-end (test domeny → use case → adapter Doctrine → API → test integracyjny → minimalny UI).
- **REST API:** `/api/v1/...`, walidacja na granicach, jawne DTO i błędy, OpenAPI.
- **Modyfikacje stanu:** transakcje i kontrola współbieżności tam, gdzie jest potrzebna; nie wolno zwiększać populacji wskutek podziału ani liczyć tych samych osobników dwa razy.
- **Historia zdarzeń liczebności:** dziennik zmian, bez pełnego Event Sourcingu w pierwszej wersji. Możliwy stan bieżący plus niezmienna / korygowalna zapisami historia operacji.
- **Asynchroniczność:** Symfony Messenger dla realnych potrzeb (powiadomienia, zadania); Outbox i idempotencja, gdy pojawi się komunikacja asynchroniczna. Kafka/mikroserwisy nie są wymagane na start.
- **Jakość:** PHPUnit, testy domenowe i integracyjne z MySQL, PHPStan, automatyczne formatowanie, GitHub Actions CI, `composer audit`, przegląd zależności, kontrola sekretów. Testy izolacji Workspace i uprawnień API.
- **Środowisko:** Windows 11 + WSL2 Ubuntu, Docker Desktop, PhpStorm. Docker Compose (PHP-FPM, Nginx, MySQL). `127.0.0.1:3307:3306` dla MySQL; frontend/backend nie powinny korzystać z połączenia MySQL bezpośrednio z przeglądarki.
- **Repozytorium:** prywatny monorepo `animalhub-platform-portfolio`, bez publicznej licencji; wersjonowane `composer.json` + `composer.lock`; `vendor` ignorowany; główny `/.env` (lokalne hasła Docker) ignorowany, `.env.example` do wersjonowania; `apps/backend/.env` (bez sekretów) może być wersjonowany. Unikamy prawdziwych sekretów w repo.

## 3. Język i model pojęciowy — POTWIERDZONE / KIERUNEK

1. **Individual / Animal:** osobnik z indywidualną kartoteką i tożsamością. Opcjonalny identyfikator zewnętrzny (obrączka, chip, numer hodowlany).
2. **PopulationBatch (partia ewidencyjna):** zbiorcza ewidencja nierozróżnianych osobników, w modelu początkowym **jednego gatunku**; może istnieć wiele partii tego samego gatunku. Jedna partia nie jest tym samym co gatunek ani zbiornik.
3. **HousingUnit:** miejsce utrzymywania (akwarium, terrarium, klatka, pojemnik rack, wybieg). Jeden zbiornik może zawierać osobniki i partie wielu gatunków. Nie jest jednostką ewidencyjną populacji.
4. **Location / Facility / Room / Rack / Position:** struktura lokalizacji, niezależna od konkretnego HousingUnit; przestawienie terrarium może nie oznaczać przenosin zwierzęcia do innego terrarium.
5. **Placement:** przypisanie osobnika lub odpowiednio określonego stanu partii do miejsca, z historią. **Do doprecyzowania:** czy partia może być rozdzielona między kilka lokalizacji bez formalnego podziału, czy każda lokalizacja otrzymuje odrębną podpartię.
6. **Origin / Parentage:** trwała informacja o pochodzeniu, niezależna od miejsca, aktualnej grupy i właściciela; miot, zniesienie, kokon, hodowca zewnętrzny, rodzice (także niewprowadzeni do AnimalHub). Dane rodziców mogą być częściowe/nieznane; później możliwe połączenie wpisu zewnętrznego z osobnikiem w platformie.
7. **Litter / Clutch / EggSac:** konkretne procesy/rezultaty rozrodu, nie jeden uniwersalny proces dla wszystkich gatunków. `Cohort` jako osobna encja **nie jest zatwierdzona**; pochodzenie i bieżąca grupa są rozdzielone.
8. **PopulationEstimate:** liczebność dokładna, zakres (np. 400–500), przybliżona (około 450) lub nieznana; obowiązuje zasada niewytwarzania fałszywej dokładności. Kolonia mrówek może dodatkowo mieć liczby według kast (królowa, robotnice, żołnierze).
9. **PopulationMovement / ledger:** historia zdarzeń i przyczyn zmian liczebności (narodziny/pozyskanie, wydzielenie, podział, strata, sprzedaż, wykorzystanie jako karmówka, korekta), ze znacznikiem czasu, aktorem i ewentualnym dokumentem. Wymagana spójność i możliwość odtworzenia zmian.
10. **AnimalCollection:** dowolna grupa logiczna osobników/partii, potencjalnie różnych gatunków i lokalizacji — **nie w MVP**, tylko jeśli potwierdzimy konkretny przypadek użycia. Nie mieszać z HousingUnit.
11. **Purpose / role:** zwierzę hodowlane/domowe/na sprzedaż/karmówka może pełnić kilka ról jednocześnie. **Nie zdecydowano** o jednym enumie; wymaga analizy procesów.
12. **FeedManagement:** ważny przyszły obszar karmówki i kosztów karmienia; żywe hodowane karaczany/świerszcze mogą być partiami populacji, kupione mrożone myszy — pozycjami zapasów. Powiązania z konsumpcją karmówki i zdarzeniami karmienia.
13. **Environment / Equipment:** pomiary typu pH/GH/KH/zasolenie/azotany dla środowisk wodnych, ale urządzenia i monitoring dotyczą też terrariów, inkubatorów, wolier (ogrzewanie, termostaty, oświetlenie, alarmy). Nie dodajemy wszystkich pól bezpośrednio do Animal.

## 4. Potencjalne moduły i granice — HIPOTEZY, NIE ZATWIERDZONE BOUNDED CONTEXTS

**Główna domena:** `AnimalManagement`, początkowo rozpatrywana jako **jeden bounded context**, z wewnętrznymi odpowiedzialnościami `Population`, `Housing`, `Husbandry`, `Origin/Reproduction`, `Health`, `Environment`. Nie tworzymy katalogów dla wszystkich na zapas.

**Platforma:** `Workspace/Organization` (prywatna przestrzeń, hodowla, organizacja; izolacja danych i członkostwo), `IdentityAccess` (konta i uprawnienia).

**Możliwe przyszłe konteksty:** `ShelterOperations` (przyjęcia, kwarantanna, dom tymczasowy, adopcje, przekazania), `FeedManagement` i `Inventory`, `Finance`/koszty, `DocumentManagement`. Ich granice ustalimy według rzeczywistych procesów i niezmienników, nie tylko nazw folderów.

## 5. Cztery scenariusze portfolio — PLAN

| Scenariusz | Minimalny rezultat | Ważna cecha architektury |
|---|---|---|
| Pies | indywidualna kartoteka, pochodzenie i podstawowe zdarzenia | tożsamość i model domenowy |
| Wąż | osobnik, pojemnik/rack/pokój, historia przypisań, karmienie | Housing, historia, walidacja |
| Ptasznik | partia 500, podział, wydzielenie osobników, ledger liczebności | transakcje, agregaty, testy niezmienników |
| Akwarium | HousingUnit, 2 gatunki/partie, opcjonalna ryba indywidualna, pomiary wody | współdzielone środowisko i różne modele ewidencji |

**Strategia:** najpierw backendowy fundament + jedna kompletna funkcjonalność, po niej niewielki frontend Vue. Dalej rozwój frontend/backend w kolejnych vertical slices. **Nie** budujemy całego API przed pierwszym ekranem, ani nie zaczynamy od w pełni dopracowanego UI.

## 6. Kolejność wdrożenia — PLAN ROBOCZY

0. **Dokończenie dokumentacji i jakości fundamentu:** ADR-y, diagram kontekstów, PHPStan, standard formatowania, GitHub Actions, testy, sprawdzenie konfiguracji bezpieczeństwa i `.env`.
1. **Population / Individual:** domena, walidacja, port repozytorium, Doctrine, migracja, `CreateIndividual` i `GetIndividual`, API, testy jednostkowe/integracyjne.
2. **Minimalny Vue UI:** utworzenie i podgląd osobnika, obsługa błędów API; jeden vertical slice działa od końca do końca.
3. **PopulationBatch:** partia, dokładna liczebność, historia zmian, podział, wydzielenie osobników, transakcje i testy niezmienników; rozszerzenie liczebności przybliżonych po opracowaniu reguł.
4. **Housing:** lokalizacje, pojemniki, przypisania, historia przenosin.
5. **Husbandry i Environment:** karmienie, pomiary, odczyty wody dla akwarium.
6. **Workspace / minimalne IdentityAccess:** wprowadzić izolację danych najpóźniej przed użyciem przez wielu użytkowników; uprawnienia i testy BOLA nie mogą być odkładane do końca.
7. **Rozwój:** rozród/pochodzenie w różnych procesach, zdrowie, FeedManagement, schroniska, monitoring, AI (jeśli mamy uzasadniony przypadek).

**Uwaga:** kolejność jest robocza. Jeśli pierwsze endpointy mają być wieloużytkownikowe, minimalny Workspace i autoryzację wprowadzamy wcześniej, zanim pojawią się produkcyjne dane.

## 7. Dodatkowe praktyki techniczne — PRIORYTETY

**Wysoki priorytet:** testy automatyczne (domena/integracja/API), PHPStan, CI w GitHub Actions, kontrola zależności (`composer audit`), OpenAPI, walidacja input DTO, dokumentacja ADR i testy reguł liczebności, kontrola uprawnień per Workspace.

**Średni priorytet:** architektoniczne testy zależności (np. Deptrac), Messenger przy realnym procesie asynchronicznym, outbox i idempotencja przy niezawodnych zdarzeniach integracyjnych, logi strukturalne, OpenTelemetry traces i metrics, wdrożenie chmurowe z Infrastructure as Code (Terraform/OpenTofu), GitHub Actions deploy.

**Później / tylko dla konkretnego uzasadnienia:** Kubernetes/GitOps, rozdział CQRS na osobne modele magazynowania, Kafka, pełny Event Sourcing, wieloserwisowa architektura, złożony komponent AI. Te elementy nie są celem samym w sobie.

## 8. Otwarte decyzje architektoniczne

- Czy `PopulationBatch` jest niezależna od lokalizacji, czy stan w każdym HousingUnit musi mieć osobną partię/podpartię?
- Jak wykrywać i obsługiwać utratę identyfikowalności po wymieszaniu pochodzących z różnych źródeł osobników?
- Jak przechowywać zakres i przybliżenie liczebności przy zużyciu, stratach i sprzedaży?
- Jak zdefiniować granice transakcji przy wydzielaniu osobników z partii?
- Czy `AnimalCollection` ma odrębny konkretny przypadek użycia?
- Jakie operacje wymagają pełnych danych rodziców, a kiedy wystarczą niezweryfikowane dane zewnętrzne?
- Kiedy `Origin/Reproduction`, `Housing` lub `Environment` rzeczywiście wymagają własnego bounded context, zamiast pozostać modułami `AnimalManagement`?
- Jak wyceniać hodowaną karmówkę i rozliczać koszty karmienia (w późniejszym etapie)?
- Dokładna strategia uwierzytelniania / uprawnień / multi-tenancy w MVP.

## 9. Stan repozytorium i lokalnego środowiska (ostatnio potwierdzony)

- Prywatny monorepo GitHub `damianlach1985/animalhub-platform-portfolio`; katalog lokalny `~/projects/animalhub-platform-portfolio` w WSL.
- `apps/backend`: Symfony 8.1.11 / PHP 8.4, endpoint `GET /api/v1/health` odpowiada HTTP 200, PHPUnit 1 test / 5 asercji potwierdzony wcześniej.
- Doctrine ORM/Migrations zainstalowane; `doctrine:migrations:status` widział bazę `animalhub`. `doctrine:migrations:sync-metadata-storage` stworzył tabelę `doctrine_migration_versions` (potwierdzone przez użytkownika).
- MySQL 8.4 podłączony do PhpStorm `127.0.0.1:3307` i test połączenia zakończył się sukcesem.
- Docker Compose PHP + Nginx + MySQL, port Nginx 8080; lokalne sekrety Compose w ignorowanym `/.env`, `compose.yaml` wersjonowany.
- Widoczna struktura Symfony: `src/Controller/HealthController.php`, `src/Kernel.php`, puste katalogi `Entity` / `Repository` z `.gitignore`. Nie zakładamy, że inne planowane moduły już istnieją.

## 10. Zasady prowadzenia projektu

- Pracujemy małymi, weryfikowanymi krokami; przed kolejnym krokiem sprawdzamy wynik.
- Każdą komendę wyjaśniamy (argumenty, dlaczego wykonujemy, oczekiwany rezultat).
- Nie tworzymy 10 pustych modułów i katalogów „na zapas”.
- Nie wybieramy technologii tylko dla atrakcyjnej listy na CV; ważniejsza jest jakość realizacji i uzasadnienie ADR.
- Utrzymujemy rozdział: **POTWIERDZONE**, **HIPOTEZA**, **PLAN**, **OTWARTE**.
- Preferujemy prywatność danych użytkowników, minimalne uprawnienia, bezpieczeństwo sekretów i odpowiedzialne zastosowanie AI.
