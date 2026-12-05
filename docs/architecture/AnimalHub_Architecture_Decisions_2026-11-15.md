# AnimalHub Platform Portfolio — decyzje architektoniczne

**Stan na:** 2026-11-23 (aktualizacja dokumentu rozpoczętego 15.11.2026)  
**Status:** żywy dokument; rozdzielamy decyzje **POTWIERDZONE**, prace **ZAIMPLEMENTOWANE**, **PLAN** i kwestie **OTWARTE**.  
**Repozytorium:** `animalhub-platform-portfolio` (prywatny monorepo).  
**Docelowa ścieżka:** `docs/architecture/AnimalHub_Architecture_Decisions_2026-11-15.md`.

> **Zasada interpretacji:** informacje w sekcji „Stan implementacji” wynikają z ostatnich wyników i potwierdzeń użytkownika, nie z automatycznego przeglądu repozytorium. Zatwierdzony *stack docelowy* nie oznacza, że już działa lokalnie. Dokument konsoliduje decyzje z 15–23 listopada, zastępując starsze propozycje (m.in. MySQL/BIGINT i AWS w bieżącej roadmapie).

## 1. Wizja i zakres produktu — POTWIERDZONE

AnimalHub pomaga osobom prywatnym, hodowcom hobbystycznym oraz organizacjom prowadzić ewidencję zwierząt i opieki nad nimi. W przyszłości może obsługiwać schroniska, fundacje, adopcje i domy tymczasowe. Nie obejmuje przemysłowej hodowli zwierząt na mięso, mleko lub futra; taki produkt wymagałby osobnej strategii.

Trzy **doświadczenia produktu/UI**, **nie** odrębne BC z definicji:
- **Companion:** zwierzęta towarzyszące;
- **Exotic:** terrarystyka i zwierzęta egzotyczne;
- **Aquarium:** akwarystyka.

Przykładowe przypadki użycia:
1. **Pies:** indywidualna kartoteka, opieka, pochodzenie, w przyszłości zdrowie.
2. **Wąż:** indywidualna kartoteka, terrarium, historia karmienia i przenosin.
3. **Ptaszniki:** zbiorcza partia 500 młodych, podział partii i kontrola liczebności.
4. **Akwarium:** jeden zbiornik, wiele gatunków i partii, parametry środowiska.

Hipoteza przewagi produktu do sprawdzenia z użytkownikami: **łatwy import danych z istniejących systemów i CSV → zarządzanie kolekcją → publiczna strona hodowcy → oferty i rezerwacje**. Walidacja rynkowa nie blokuje prac nad pierwszym portfolio.

## 2. Priorytet portfolio i etapy — POTWIERDZONE

**Cel na teraz:** jak najszybciej stworzyć wiarygodne, działające portfolio **Senior PHP / Senior Backend**, z czytelnymi testami i dokumentacją. Nie dokładamy technologii wyłącznie dla listy na CV. Rekrutacje nie muszą czekać na ukończenie projektu.

### Milestone A — pierwsze portfolio gotowe do pokazania

1. Model `Population/Animal` z typowanymi identyfikatorami UUIDv7 i testami jednostkowymi.
2. Docelowe środowisko **PHP 8.5 + PostgreSQL 18** oraz krótki spike mapowania Doctrine XML z Value Objects.
3. Podstawowe reguły jakości (PHPUnit, PHPStan, PHP-CS-Fixer, Deptrac/CI w rozsądnym zakresie).
4. Minimalne `Workspace`/`Membership`, autoryzacja i PostgreSQL RLS, z testami izolacji tenantów.
5. `RegisterAnimal`, odczyt/listowanie, REST API i OpenAPI.
6. Minimalny Vue 3 + TypeScript (rejestracja i lista), dane demo, README, instrukcja uruchomienia i dowody jakości.

**Warunek ukończenia:** jedna funkcjonalność end-to-end działająca na rzeczywistej bazie, z przechodzącymi testami. RabbitMQ, Python/AI, Keycloak i AWS **nie blokują Milestone A**. Kolejność niektórych narzędzi jakości względem kodu może być iteracyjna.

### Milestone A+ — po pierwszym działającym demo

`PopulationBatch` (partia jednego gatunku), tworzenie i podział z niezmiennikiem sumy liczebności, transakcja, optimistic locking, konflikt HTTP 409 i deterministyczny test dwóch transakcji/połączeń. Pełny ledger, łączenie partii i wydzielanie pojedynczych osobników mogą zostać rozszerzeniami. **A+ nie jest warunkiem pierwszego pokazu portfolio.**

### Milestone B — rozbudowa produktu i portfolio AI

1. Lokalny katalog gatunków oraz import próbki taksonomicznej.
2. Deterministyczny import CSV: mapowanie kolumn, preview, walidacja, błędy i zatwierdzenie przez użytkownika.
3. Asynchroniczny import większych plików: **RabbitMQ + Symfony Messenger**, retry, idempotencja, kontrola stanu zadań.
4. Python/FastAPI i asystent LLM do **proponowania** mapowania kolumn/gatunków, z oceną pewności i ręczną akceptacją.
5. Ewaluacja jakości AI, bezpieczeństwo danych i obserwowalność; następnie Housing, Husbandry, Media, PublicPresence i Commerce.

### AWS — całkowicie osobna ścieżka

**AWS / Terraform / ECS / ECR / IAM / VPC nie są elementami bieżącej roadmapy AnimalHub.** Nauka Cloud Architecture będzie osobnym projektem w innym terminie. Nie tworzymy teraz `animalhub-aws-lab`, infrastruktury AWS ani wymogu chmurowego wdrożenia. Potencjalny przyszły lab może wykorzystywać ten sam obraz aplikacji lub niezależną aplikację demonstracyjną, lecz nie jest zależnością AnimalHub. Bieżące demo ma działać lokalnie; późniejsze wdrożenie publiczne może użyć prostego serwera/VPS po zapewnieniu bezpieczeństwa.

## 3. Stack i sposób pracy — POTWIERDZONE / STAN DOCELOWY

| Obszar | Decyzja | Stan na 23.11 |
|---|---|---|
| Backend | Symfony 8, **PHP 8.5** | Symfony działa; ostatnio potwierdzony kontener **PHP 8.4.27**; upgrade planowany |
| Baza danych | **PostgreSQL 18**, natywny typ `uuid` | Zatwierdzona migracja z MySQL; ostatnio potwierdzona konfiguracja uruchomiona na MySQL 8.4 |
| Identyfikatory | **UUIDv7**, generowane w aplikacji | Value Objects działają, testy przechodzą; generator do implementacji |
| Persystencja | Doctrine ORM/DBAL, migracje; **XML poza Domain** | Doctrine obecne, mapowanie nowego modelu i PostgreSQL spike jeszcze do wykonania |
| API | REST `/api/v1/...`, DTO, walidacja, OpenAPI | Działa healthcheck; Animal API jeszcze nie powstało |
| Frontend | Vue 3 + TypeScript | Plan |
| Messaging | RabbitMQ + Symfony Messenger | Plan Milestone B, nie wymaga AMQP teraz |
| Python / AI | FastAPI i kontrolowane użycie LLM | Plan Milestone B |
| Automatyzacja | PHPUnit, PHPStan, PHP-CS-Fixer, Deptrac, GitHub Actions | PHPUnit działa; pozostałe sprawdzać i wdrażać sukcesywnie |
| Środowisko | WSL2 Ubuntu, Docker Desktop, Nginx, PHP-FPM, PhpStorm | Działa w dotychczasowej konfiguracji |

Architektura: **modularny monolit**, DDD, heksagonalna (Ports & Adapters), lekkie CQRS. Domain nie zależy od Symfony, Doctrine, HTTP ani warstwy Infrastructure. Application koordynuje przypadki użycia; adaptery techniczne znajdują się w Infrastructure/Presentation. Brak mikroserwisów i Event Sourcingu na start.

**Sposób pracy:** małe pionowe przekroje (vertical slices), kod, potem odpowiednie testy; **TDD nie jest obowiązkowe**. Nie tworzymy dziesięciu pustych modułów i nie sprawdzamy ręcznie `php -l` po każdej klasie. Testy i jakość przed zamknięciem danego kroku. Regularne małe commity/pushe.

## 4. DDD: Domain, Subdomain, BC i warstwy — POTWIERDZONE

- **Domain (domena biznesowa):** całość problemu rozwiązywanego przez AnimalHub; **nie** katalog `Domain/`.
- **Subdomain (subdomena):** obszar problemu, np. ewidencja zwierząt (`Population`) lub zarządzanie przestrzenią użytkownika (`Workspace`).
- **Bounded Context (BC):** granica obowiązywania spójnego modelu domenowego i jego języka. W obecnym projekcie `Population` i `Workspace` traktujemy jako odpowiadające subdomenom BC; zgodność 1:1 jest **decyzją projektową**, nie zasadą DDD.
- **Domain Layer (`Domain/`):** implementacja reguł biznesowych danego BC: encje, Value Objects, agregaty, niezmienniki, ewentualnie porty domenowe.
- **Application:** przypadki użycia, komendy/zapytania, transakcje i koordynacja.
- **Infrastructure:** Doctrine, PostgreSQL, implementacje repozytoriów, generatory identyfikatorów, integracje.
- **Presentation:** kontrolery/API, request/response DTO i mapowanie błędów.

`AnimalManagement` i `Platform` to **grupy odpowiedzialności biznesowych**, nie automatycznie pojedyncze BC. `Shared` nie jest subdomeną ani BC; jego bardzo mały współdzielony fragment (`UuidV7Identifier`) stanowi wspólną mechanikę identyfikatorów. Unikamy zamieniania `Shared` w magazyn wszystkich modeli.

### Aktualna struktura istotna dla Milestone A

```text
apps/backend/
├── src/
│   ├── Shared/
│   │   └── Domain/Identifier/
│   │       └── UuidV7Identifier.php          # wspólna walidacja/porównywanie UUIDv7
│   ├── Platform/                              # grupa odpowiedzialności wspierających
│   │   └── Workspace/                         # subdomena + BC Workspace
│   │       └── Domain/ValueObject/
│   │           └── WorkspaceId.php
│   └── AnimalManagement/                      # główny obszar produktu
│       └── Population/                        # subdomena + pierwszy BC
│           └── Domain/
│               ├── Entity/
│               │   └── Animal.php             # encja domenowa
│               └── ValueObject/
│                   ├── AnimalId.php
│                   └── SpeciesId.php
└── tests/
    └── Unit/AnimalManagement/Population/Domain/
        ├── Entity/AnimalTest.php
        └── ValueObject/AnimalIdTest.php
```

**Konwencja:** lokalizacja `Animal.php` to `Domain/Entity/`, nie `Domain/Model/`; namespace musi odpowiadać katalogom zgodnie z PSR-4. Testy jednostkowe odzwierciedlają strukturę klasy w `src`.

Po rozpoczęciu Application i Infrastructure dodajemy je do `Population/` według rzeczywistego kodu, np. `RegisterAnimalCommand`, `RegisterAnimalHandler`, port `AnimalRepository`, adapter Doctrine, mapowanie XML i API. Nie zakładamy ich wcześniejszego istnienia.

## 5. Identyfikatory i model Animal — POTWIERDZONE / CZĘŚCIOWO WDROŻONE

- Jedyny wewnętrzny techniczny identyfikator encji to **UUIDv7**; odchodzimy od wcześniejszej decyzji `BIGINT AUTO_INCREMENT` i nie dodajemy automatycznie równoległego ID typu BIGINT.
- `AnimalId`, `WorkspaceId`, `SpeciesId` są **różnymi typami** z własną semantyką. Wszystkie dziedziczą wspólną klasę `Shared/Domain/Identifier/UuidV7Identifier`.
- Wspólna klasa wymusza format UUIDv7, normalizuje do małych liter, porównuje wartości **wraz z typem konkretnym**. Domain pozostaje niezależna od Symfony UID.
- `AnimalId` leży w `AnimalManagement/Population/Domain/ValueObject`; `WorkspaceId` w `Platform/Workspace/Domain/ValueObject`; **`SpeciesId` obecnie w `Population/Domain/ValueObject`**.
- Identyfikator będzie tworzony **przed** utworzeniem agregatu przez generator użyty w warstwie Application (port + adapter). `Animal::register(id, workspaceId, speciesId, name)` otrzymuje gotowe VO; ID nie jest `?int`, nie czeka na `AUTO_INCREMENT`.
- `Animal` to indywidualnie identyfikowany osobnik; ma niezmienne typowane `AnimalId`, `WorkspaceId`, `SpeciesId`, opcjonalne imię; podane imię jest przycinane, a pusty ciąg po `trim` odrzucany.
- Obce identyfikatory z plików/importowanych systemów będą przechowywane osobno jako `source + external_id`; nie zastępują wewnętrznego UUIDv7.
- Weryfikujemy spike Doctrine ORM: **mapowanie XML natywnego PostgreSQL `uuid` na typed VO, prywatny konstruktor/readonly i hydracja**. Gdy mapowanie bezpośrednie będzie zbyt kruche, rozważymy odrębny model persystencji i mapper; nie deklarujemy sukcesu przed testem integracyjnym.

**Ostatnio potwierdzone przez użytkownika:** testy `AnimalIdTest` oraz `AnimalTest` przechodzą po poprawieniu importów i namespace (`SpeciesId` był błędnie zadeklarowany w przestrzeni `SpeciesCatalog`). Nie twierdzimy jeszcze, że testy PostgreSQL/Doctrine działają.

## 6. Gatunek i przyszła taksonomia — DECYZJA NA MVP / PLAN

**Na Milestone A nie tworzymy osobnego BC `SpeciesCatalog`.** Minimalna informacja o gatunkach i `SpeciesId` należą obecnie do `Population`; `Animal` przechowuje referencję po ID. Ewentualna minimalna encja referencyjna `Species` w Population jest **planem**, nie potwierdzoną implementacją.

Przesłanka: każde `Animal` ma gatunek, natomiast sam fakt współużywania informacji o gatunku przez Housing/Husbandry/Reproduction nie uzasadnia osobnego BC. O osobnym module/BC zdecydują rzeczywiste wymagania niezależnej taksonomii (synonimy, hierarchia, wersjonowanie, importy, zarządzanie nazwami).

### Źródła danych na później

- **Catalogue of Life (COL), szczególnie Extended Release (XR):** preferowany kandydat na lokalny katalog referencyjny; umożliwia pobieranie danych i wybranych grup.
- **GBIF:** wsparcie dopasowania nazw i integracji importu; nie planujemy opierać nowego katalogu na nieaktualizowanym historycznym GBIF Backbone Taxonomy.
- Oficjalne strony: https://www.catalogueoflife.org/data/download, https://www.catalogueoflife.org/, https://www.gbif.org/.

**Nie pobieramy teraz milionów rekordów.** Na początek mały zestaw gatunków demonstracyjnych. W Milestone B osobny importer pobierze **wybrane grupy zwierząt** (ssaki, ptaki, gady, płazy, ryby, pajęczaki, owady, wybrane inne bezkręgowce) i będzie aktualizował lokalny katalog PostgreSQL poprzez walidację/staging.

Projektowane minimum: wewnętrzny stabilny `SpeciesId` (UUIDv7), nazwa naukowa, ranga, status nazwy i synonimy, referencje do źródeł zewnętrznych (`source`, `external_id`, `source_version`) i — jeśli potrzebne — relacja nadrzędności. **Nie utożsamiamy gatunku z rasą psa ani odmianą/morphem hodowlanym**: to przyszłe, odrębne pojęcia.

Import/aktualizacja katalogu musi obsługiwać limity rozmiaru, błędne rekordy, duplikaty, historię źródła, kontrolę zmian i bezpieczne rozpakowywanie. Dostęp do otwartych danych może być bezpłatny, lecz przed wykorzystaniem komercyjnym **sprawdzimy warunki licencyjne konkretnego wydania, atrybucję i prawa do danych pochodnych**. Nie zakładamy prawa do kopiowania zdjęć czy opisów z innych serwisów. Lokalny katalog ma uniezależniać codzienną pracę od dostępności zewnętrznego API.

**Decyzja do ponownej oceny w Milestone B:** czy synchronizacja COL i operacje taksonomiczne zasługują na własny moduł/BC `SpeciesCatalog`, czy pozostają częścią Population. Możliwy refactoring granic będzie osobnym zadaniem, nie tylko zmianą namespace.

## 7. Multi-tenancy, tożsamość i bezpieczeństwo — POTWIERDZONE / DO IMPLEMENTACJI

- `Workspace` ma typ `PERSONAL` lub `ORGANIZATION`. Użytkownik może należeć do wielu Workspace, relacja `Membership` zawiera role `OWNER`, `EDITOR`, `VIEWER`; zachowujemy regułę istnienia co najmniej jednego OWNER.
- `WorkspaceId` oznacza **przestrzeń zarządzania**, niekoniecznie prawnego właściciela zwierzęcia ani miejsce jego przebywania. Każdy `Animal` i `PopulationBatch` należą do jednego aktualnego Workspace.
- Shared database, tenant discriminator `workspace_id`. Backend ustala Workspace z uwierzytelnionej tożsamości i uprawnionego Membership; sam parametr od klienta nie daje dostępu.
- **PostgreSQL Row-Level Security (RLS)** od pierwszej tabeli tenantowej, wraz z tenant-scoped repository queries. Rola aplikacji nie jest superuserem, właścicielem tabel ani `BYPASSRLS`.
- Aktywny Workspace dla zapytań SQL ustawiamy **w obrębie transakcji** (także odczytów), np. `SET LOCAL`/`set_config(..., true)` za portem `TransactionManager`. Brak kontekstu ma **fail closed** (`NULLIF(current_setting('app.workspace_id', true),'')::uuid`). Polityki obejmują `USING` i `WITH CHECK`.
- Testujemy izolację A/B przy odczycie/zapisie, brak kontekstu, pracę workera oraz cross-tenant referencje. Same FK mogą obchodzić RLS podczas sprawdzania integralności; przy istotnych relacjach rozważamy odpowiednie kompozytowe `(workspace_id, id)` FK lub jawne niezmienniki/ograniczenia i testy.
- Docelowo provider OIDC, możliwy **Keycloak** i SSO dla kilku produktów. **Nie blokuje pierwszego lokalnego demo**; tymczasowe uwierzytelnianie nie jest przeznaczone do publicznej produkcji. Zewnętrzną tożsamość kojarzymy poprzez `issuer + subject`, nie sam email; wewnętrzny User zachowuje własne ID.
- Uprawnienia API nie wynikają automatycznie z roli PostgreSQL/RLS; potrzebne są reguły dostępu do operacji. API zasobu obcego może zwrócić 404 dla nieujawniania istnienia; nie stosujemy 404 bezrefleksyjnie do każdego błędu autoryzacji.

### Bieżący stan izolacji tenantów w API

- Symfony Security uwierzytelnia lokalne konto przez sesję. Sesja identyfikuje użytkownika, a każdy POST i GET zwierzęcia pobiera bieżącą rolę z `memberships` dla pary `(workspace_id, user_id)`. Zmiana roli lub usunięcie członkostwa działa od następnego żądania z tym samym ciasteczkiem.
- Rejestracja wymaga roli OWNER albo EDITOR oraz sesyjnego tokenu CSRF w nagłówku `X-CSRF-Token`. Logowanie ma osobny token CSRF. Odczyt jest dostępny dla OWNER, EDITOR i VIEWER, a zapytanie do `animals` zawiera oba identyfikatory, `workspace_id` i `id`.
- API zwraca `401` bez uwierzytelnienia, `404` dla niedostępnego workspace’u lub zwierzęcia i `403` dla VIEWER przy rejestracji oraz dla uprawnionego użytkownika próbującego zapisu bez ważnego tokenu CSRF.
- Messenger zapisuje nowy workspace i członkostwo OWNER w jednej transakcji. Migracja `Version20261204173025` tworzy `users` i `memberships` z kluczami obcymi oraz kluczem głównym `(workspace_id, user_id)`. Istniejące workspace’y zachowują dotychczasowe dane, a dostęp przez API wymaga jawnego członkostwa.
- Obecna granica izolacji jest egzekwowana w aplikacji. Sprawdzenie członkostwa i następująca po nim operacja na zwierzęciu są osobnymi krokami. Osobny etap obejmuje polityki PostgreSQL RLS i ustawianie kontekstu workspace’u w transakcji, ochronę ścieżek poza HTTP oraz zarządzanie członkostwem i dostępem do starszych workspace’ów.

### PostgreSQL: role, migracje i testy — DECYZJA

- **`animalhub_migrator`:** właściciel schematu i tabel; migracje jako osobny krótko żyjący proces.
- **`animalhub_app`:** najmniejsze uprawnienia do operacji aplikacyjnych, bez własności tabel i bypass RLS.
- Docker Compose ma mieć wspólną definicję budowania obrazu PHP (`x-php`/kotwica YAML) dla `php` i usługi `migrate` pod profilem `tools`; nie trzymamy hasła migratora w stałym procesie PHP.
- `php` używa aplikacyjnego `DATABASE_URL`; `migrate` nadpisuje `DATABASE_URL` na migratora. Nie potrzebujemy dwóch połączeń Doctrine w codziennej aplikacji.
- Baza `animalhub_test`, suffix Doctrine w `APP_ENV=test`, ale **konfigurację trzeba zweryfikować** przed użyciem. Testy danych wykonujemy rolą aplikacyjną; migracje testowe rolą migratora.
- Używamy healthcheck PostgreSQL i `depends_on: service_healthy`. W PostgreSQL 18 wolumen montujemy do `/var/lib/postgresql`, nie historycznego `/var/lib/postgresql/data`.
- Skrypty `docker-entrypoint-initdb.d` uruchamiają się tylko na **pustym** wolumenie; nie używamy rutynowo `docker compose down -v`. Dla współbieżności potrzebne są dwie niezależne sesje/transakcje; rollback testów przez DAMA nie zastępuje testu konfliktu.

**Stan lokalny:** powyższa konfiguracja jest uzgodnionym celem, ale nie potwierdzono jeszcze jej zastosowania i testu połączenia z PostgreSQL. Nie przedstawiamy RLS jako już zaimplementowanego.

## 8. Kolejne pojęcia i potencjalne obszary — KIERUNEK / OTWARTE

- **`PopulationBatch`:** zbiorcza partia nierozróżnianych osobników jednego gatunku. Nie jest to gatunek, kolonia społeczna ani HousingUnit. W A+ obsługujemy dokładną liczebność i podział bez tworzenia dodatkowych osobników; kontrola transakcji i optimistic locking. Pełny dziennik (`PopulationMovement`) i wydzielanie osobników później.
- **`Colony`:** planowany osobny model kolonii mrówek/pszczół; struktura kast, liczb przybliżonych i etapów rozwoju. Nie utożsamiamy z partią.
- **`HousingUnit` i lokalizacje:** terrarium/akwarium/klatka oraz hierarchia Facility/Room/Rack/Position; `Placement` to relacja z historią.
- **`Origin`/`Parentage` oraz `Reproduction`:** rodzice mogą być nieznani lub zewnętrzni; miot, zniesienie, kokon to różne procesy. `Lineage`, `Genetics` i `Reproduction` wymagają odrębnej analizy granic.
- **`Husbandry` / `Environment`:** karmienia, wylinki, pomiary osobników i siedliska; nie trzymamy wszystkich pól w `Animal`.
- **`PublicPresence/PublicSite`:** docelowa publiczna strona Workspace z bezpiecznymi szablonami i jawnie opublikowanymi, ograniczonymi danymi. `Commerce/Listings` odpowiada za oferty, nie za kartotekę Animal; rezerwacja i sprzedaż to osobne procesy.
- **`Inventory`, `FeedManagement`, `Finance`, `ShelterOperations`, `Notifications`, `TaskPlanning`, `Media`:** kandydaci do modułów/BC zależnie od realnych przypadków użycia. Nie tworzymy ich katalogów teraz.
- **`Companion`, `Exotic`, `Aquarium`:** ścieżki UI; nie przenosimy pojedynczego modelu `Animal` do trzech osobnych kontekstów tylko ze względu na gatunek.

## 9. Import CSV, komunikaty i AI — PLAN MILESTONE B

1. Najpierw mały deterministyczny import CSV z podglądem, walidacją, mapowaniem i raportem błędów. Katalog gatunków wspomaga dopasowanie, ale nie musi obejmować wszystkich taksonów świata.
2. Dla dużych plików: RabbitMQ + Messenger, przetwarzanie porcjami w oddzielnych transakcjach, kontrola powtórzeń, bezpieczne retry, statusy zadań, obsługa częściowych sukcesów i anulowania.
3. Idempotencja **przetworzenia konkretnego wiersza/porcji** jest odrębna od biznesowego wykrywania duplikatów zwierząt pomiędzy plikami. `EntityManager` czyścimy między porcjami, gdy używamy Doctrine ORM.
4. Worker pobiera kontekst Workspace z wiarygodnego rekordu zadania, **weryfikuje właściwe uprawnienia i stan importu** i ustawia kontekst RLS w każdej transakcji porcji. Nie ufa dowolnemu `workspace_id` z zawartości pliku.
5. Python/AI otrzymuje tylko ograniczone/sanitizowane próbki danych, proponuje mapowania i synonimy, zwraca ustrukturyzowany wynik z poziomem pewności. **Nie zapisuje bezpośrednio w bazie**; użytkownik zatwierdza decyzję. Ewaluacja poprawności, przypadków odmowy, prompt-injection, opóźnienia i kosztów; żadnych płatnych API bez świadomej decyzji.
6. Symfony Workflow nie jest wymagane w domenie. Jeżeli proces importu będzie potrzebował formalnej maszyny stanów, rozważymy jawne enumy i reguły przejść albo adapter w Application/Infrastructure.

## 10. Narzędzia, repozytorium i wdrażanie — POTWIERDZONE / PLAN

- Prywatny monorepo GitHub, kod w `apps/backend`, przyszły frontend w osobnym katalogu monorepo.
- WSL2: repozytorium w `~/projects/animalhub-platform-portfolio` w linuksowym systemie plików, nie pod `/mnt/c`.
- Docker dev: Nginx + PHP-FPM, bind mount kodu, docelowo użytkownik kontenera zgodny z `APP_UID`/`APP_GID` z `.env`, Composer cache w wolumenie. Dostęp HTTP lokalny przez `127.0.0.1:8080` docelowo.
- Docelowy `Dockerfile.php`: `php:8.5-fpm-trixie`, `pdo_pgsql`, `intl`, `pcntl`, `zip`; brak `pdo_mysql` po przejściu na PostgreSQL; `amqp` dopiero wraz z RabbitMQ.
- Repozytorium nie przechowuje haseł: główny `.env` Compose ignorowany, `.env.example` z nazwami pól; `apps/backend/.env` wyłącznie bez prawdziwych sekretów; `vendor`, cache, `node_modules` i pliki lokalne w `.gitignore`/`.dockerignore`.
- Testy: unit bez bazy; integration/functional z prawdziwym PostgreSQL i rolą aplikacyjną; obowiązkowe testy RLS i później współbieżności. PHPStan, PHP-CS-Fixer, Deptrac, GitHub Actions stopniowo. Rector/mutation testing odłożone.
- Przed ewentualnym publicznym wdrożeniem: prawdziwe uwierzytelnianie, kopie zapasowe z testem odtwarzania, monitoring/logi, bezpieczne przetwarzanie mediów i importów, polityka prywatności/retencji i odpowiednie uprawnienia. Nie uruchamiamy produkcji na tymczasowym mechanizmie logowania.

## 11. Stan implementacji potwierdzony na 2026-11-23

### Działa / użytkownik potwierdził

- Symfony 8.x w istniejącym kontenerze PHP; ostatni podany wynik PHPUnit: **PHP 8.4.27, PHPUnit 13.4.7**.
- `GET /api/v1/health` oraz wcześniejszy test healthcheck.
- `Shared/Domain/Identifier/UuidV7Identifier.php`.
- `Platform/Workspace/Domain/ValueObject/WorkspaceId.php`.
- `AnimalManagement/Population/Domain/ValueObject/{AnimalId,SpeciesId}.php`.
- `AnimalManagement/Population/Domain/Entity/Animal.php` z ID przekazanym w `register()`.
- `tests/Unit/AnimalManagement/Population/Domain/Entity/AnimalTest.php` oraz `ValueObject/AnimalIdTest.php`; po korekcie namespace użytkownik potwierdził zielony wynik testów.
- Repo na gałęzi `main`; przed bieżącym commitem raportowano **1 lokalny commit przed `origin/main`** oraz niezacommitowane nowe pliki domenowe i niniejszy dokument.

### Jeszcze niepotwierdzone jako działające

- PHP 8.5, PostgreSQL 18, nowe role, `animalhub_test`, RLS, TransactionManager.
- Mapowanie Doctrine XML nowej encji, migracje tabel Animal, integracyjne testy zapisu/odczytu.
- `RegisterAnimalCommand`/`RegisterAnimalHandler`/repozytorium, REST API Animal, Vue UI.
- Katalog `Species`, COL/GBIF importer, RabbitMQ, Python/AI, Keycloak.

**Najbliższy krok programistyczny:** `RegisterAnimal` (Application) wraz z portem repozytorium i generowania ID, następnie środowisko PostgreSQL + spike Doctrine, autoryzacja Workspace/RLS oraz API. Nie utożsamiamy utworzenia interfejsu repozytorium z działającym zapisem do bazy.

## 12. Otwarte decyzje i moment ich ponownej oceny

- Konkretne mapowanie readonly/VO w Doctrine ORM, XML i DBAL; decyzja o modelu persystencji po spike'u.
- Szczegóły tymczasowego uwierzytelniania w demo (sesje vs tokeny), późniejsze OIDC/Keycloak, mechanizm wyboru aktywnego Workspace i uprawnienia.
- Model `Species` przy pierwszej migracji, strategia minimalnych seedów gatunków oraz przyszła granica `SpeciesCatalog`.
- Dokładne niezmienniki liczebności/pochodzenia `PopulationBatch`, podział w kilku lokalizacjach, wariant ledger, szacunkowa liczebność.
- Własność i przekazywanie kartotek między Workspace; lokalizacje; granice późniejszych modułów.
- Docelowa metoda wdrożenia publicznego AnimalHub (po ukończeniu i zabezpieczeniu MVP); **AWS nie jest bieżącym zadaniem**.

## 13. Historia istotnych decyzji

| Data | Decyzja / zmiana |
|---|---|
| 2026-11-15–18 | Modularny monolit Symfony, `Population` jako pierwszy BC, `Animal` zamiast `Individual`, Code First i portfolio budowane pionowymi przekrojami |
| 2026-11-18 | Workspace `PERSONAL`/`ORGANIZATION`, członkostwo, przyszłe PublicPresence/Commerce, granice BC rozstrzygane przypadkami użycia |
| 2026-11-19–23 | Zmiana docelowego DB **MySQL → PostgreSQL**, kluczy **BIGINT → UUIDv7** i PHP **8.4 → 8.5**; implementacja typowanych VO oraz encji `Animal` |
| 2026-11-23 | AWS przeniesiony do oddzielnej, odłożonej ścieżki edukacyjnej; Milestone **A → A+ → B**; `PopulationBatch` nie blokuje A |
| 2026-11-23 | `SpeciesId` i minimalny Species pozostają w `Population`; osobny `SpeciesCatalog` dopiero przy uzasadnionym importerze taksonomicznym (COL XR/GBIF) |
| 2026-11-23 | PostgreSQL: osobna rola aplikacyjna i migracyjna, osobna usługa Compose `migrate`, przyszły RLS/TransactionManager; nie twierdzimy, że środowisko już zostało uruchomione |

---

**Zasada końcowa:** projektujemy tylko te granice i abstrakcje, które pomagają dostarczać spójne funkcjonalności, zapobiegać utracie danych i pokazywać jakość inżynierską. W razie sprzeczności historycznych ustaleń decyduje najnowsza jawnie zatwierdzona decyzja, a nie starszy szkic.
