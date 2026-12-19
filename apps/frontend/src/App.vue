<script setup lang="ts">
import { ref, watch } from 'vue'
import {
  animalDetailsPath, ApiError, createWorkspace, listAnimals, listSpecies, listWorkspaces, login, previewAnimal,
  readAnimal, registerAnimal, type AnimalDetails, type AnimalPreview, type Species, type Workspace,
} from './api'

const speciesId = ref('')
const species = ref<Species[]>([])
const speciesLoading = ref(false)
const speciesError = ref(false)

async function loadSpecies() {
  speciesLoading.value = true
  speciesError.value = false
  try {
    species.value = await listSpecies()
    if (!species.value.some(item => item.id === speciesId.value)) speciesId.value = ''
  } catch {
    speciesError.value = true
  } finally {
    speciesLoading.value = false
  }
}

const workspaces = ref<Workspace[] | null>(null)
const selectedWorkspaceId = ref('')

const email = ref('')
const password = ref('')
const name = ref('')
const workspaceName = ref('')
const signedIn = ref(false)
const busy = ref(false)
const error = ref('')
const details = ref<AnimalDetails>()
const location = ref('')
const savedWithoutLocation = ref(false)

const animals = ref<AnimalDetails[]>([])
const animalPage = ref(1)
const nextAnimalPage = ref<number | null>(null)
const animalsLoading = ref(false)
const animalsError = ref('')
let animalListRequest: AbortController | undefined

watch([selectedWorkspaceId, signedIn], ([workspaceId, authenticated]) => {
  animalListRequest?.abort()
  animals.value = []
  animalPage.value = 1
  nextAnimalPage.value = null
  animalsLoading.value = false
  animalsError.value = ''
  if (workspaceId && authenticated) void loadAnimals(workspaceId)
}, { flush: 'sync' })

async function loadAnimals(workspaceId: string, page = 1) {
  animalListRequest?.abort()
  const controller = new AbortController()
  animalListRequest = controller
  animalsLoading.value = true
  animalsError.value = ''
  try {
    const result = await listAnimals(workspaceId, page, controller.signal)
    if (controller.signal.aborted) return
    animals.value = result.items
    nextAnimalPage.value = result.nextPage
    animalPage.value = page
  } catch (failure) {
    if (controller.signal.aborted) return
    if (failure instanceof ApiError && failure.status === 401) {
      signedIn.value = false
      error.value = 'Sesja wygasła. Zaloguj się ponownie.'
    } else {
      animalsError.value = 'Nie udało się pobrać zwierząt.'
    }
  } finally {
    if (animalListRequest === controller && !controller.signal.aborted) {
      animalListRequest = undefined
      animalsLoading.value = false
    }
  }
}

async function openAnimal(animalId: string) {
  if (busy.value || !selectedWorkspaceId.value) return
  location.value = animalDetailsPath(selectedWorkspaceId.value, animalId)
  await retryDetails()
}

async function submitLogin() {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    await login(email.value, password.value)
    signedIn.value = true
    await Promise.all([loadWorkspaces(), loadSpecies()])
    if (signedIn.value && location.value) await loadDetails()
  } catch (failure) {
    error.value = failure instanceof ApiError && failure.status === 401
      ? 'Logowanie nie powiodło się. Sprawdź adres e-mail i hasło.'
      : 'Nie udało się zalogować. Spróbuj ponownie.'
  } finally {
    busy.value = false
    password.value = ''
  }
}

async function loadWorkspaces(failureMessage = 'Nie udało się pobrać workspace’ów.') {
  workspaces.value = null
  try {
    const list = await listWorkspaces()
    workspaces.value = list
    if (!list.some(workspace => workspace.id === selectedWorkspaceId.value)) {
      selectedWorkspaceId.value = ''
    }
  } catch (failure) {
    if (failure instanceof ApiError && failure.status === 401) {
      signedIn.value = false
      error.value = 'Sesja wygasła. Zaloguj się ponownie.'
    } else {
      error.value = failureMessage
    }
  }
}

async function retryWorkspaces() {
  busy.value = true
  error.value = ''
  await loadWorkspaces()
  busy.value = false
}

async function submitWorkspace() {
  const workspace = workspaceName.value.trim()
  if (!workspace || busy.value) return
  busy.value = true
  error.value = ''
  try {
    const created = await createWorkspace(workspace)
    workspaceName.value = ''
    selectedWorkspaceId.value = created.id
    await loadWorkspaces('Workspace utworzono, ale nie udało się odświeżyć listy.')
  } catch (failure) {
    if (failure instanceof ApiError && failure.status === 401) {
      signedIn.value = false
      error.value = 'Sesja wygasła. Zaloguj się ponownie, aby utworzyć workspace.'
    } else if (failure instanceof ApiError && failure.status < 500) {
      error.value = 'API odrzuciło utworzenie workspace’u. Sprawdź nazwę i spróbuj ponownie.'
    } else {
      error.value = 'Nie udało się potwierdzić utworzenia workspace’u.'
    }
  } finally {
    busy.value = false
  }
}

const description = ref('')
const preview = ref<AnimalPreview>()
const previewError = ref('')
const previewLoading = ref(false)
let previewRequest: AbortController | undefined

watch([description, selectedWorkspaceId, signedIn], () => {
  previewRequest?.abort()
  preview.value = undefined
  previewError.value = ''
}, { flush: 'sync' })

async function analyzeDescription() {
  const workspaceId = selectedWorkspaceId.value
  const text = description.value.trim()
  if (!workspaceId || !text || previewLoading.value || busy.value) return

  const controller = new AbortController()
  previewRequest = controller
  previewLoading.value = true
  preview.value = undefined
  previewError.value = ''

  try {
    const result = await previewAnimal(workspaceId, text, controller.signal)
    if (controller.signal.aborted) return
    preview.value = result
    if (result.name !== null && name.value.trim() === '') {
      name.value = result.name
    }
  } catch (failure) {
    if (controller.signal.aborted) return
    previewError.value = failure instanceof ApiError && failure.status === 429
      ? 'Limit analiz został osiągnięty. Spróbuj później lub uzupełnij formularz ręcznie.'
      : 'Nie udało się przeanalizować opisu. Możesz uzupełnić formularz ręcznie.'
  } finally {
    previewRequest = undefined
    previewLoading.value = false
  }
}

async function submitAnimal() {
  const workspaceId = selectedWorkspaceId.value
  if (!workspaceId || busy.value) return
  busy.value = true
  error.value = ''
  try {
    const response = await registerAnimal(workspaceId, speciesId.value || null, name.value.trim() || null)
    void loadAnimals(workspaceId)
    location.value = response.headers.get('Location') ?? ''
    if (!location.value) {
      savedWithoutLocation.value = true
      error.value = 'Zwierzę zapisano, ale odpowiedź nie zawiera adresu szczegółów.'
      return
    }
    await loadDetails()
  } catch (failure) {
    if (failure instanceof ApiError && failure.status === 401) {
      signedIn.value = false
      error.value = 'Sesja wygasła. Zaloguj się ponownie, aby zapisać zwierzę.'
    } else if (failure instanceof ApiError && failure.status === 422) {
      error.value = 'Ten gatunek nie jest dostępny. Wybierz inny z listy.'
      await loadSpecies()
    } else if (failure instanceof ApiError && [403, 404].includes(failure.status)) {
      error.value = 'Zapis odrzucony. Sprawdź dostęp do wybranego workspace’u.'
    } else {
      error.value = 'Nie udało się potwierdzić zapisu zwierzęcia.'
    }
  } finally {
    busy.value = false
  }
}

async function loadDetails() {
  try {
    details.value = await readAnimal(location.value)
    error.value = ''
  } catch (failure) {
    if (failure instanceof ApiError && failure.status === 401) {
      signedIn.value = false
      error.value = 'Sesja wygasła. Zaloguj się ponownie, aby zobaczyć szczegóły.'
    } else {
      error.value = 'Nie udało się pobrać szczegółów zwierzęcia.'
    }
  }
}

async function retryDetails() {
  busy.value = true
  await loadDetails()
  busy.value = false
}

function addAnother() {
  details.value = undefined
  location.value = ''
  savedWithoutLocation.value = false
  name.value = ''
  description.value = ''
  error.value = workspaces.value === null ? 'Nie udało się pobrać workspace’ów.' : ''
}
</script>

<template>
  <main>
    <header class="brand">AnimalHub</header>
    <section class="panel" :aria-busy="busy">
      <template v-if="!signedIn">
        <h1>Zaloguj się</h1>
        <form @submit.prevent="submitLogin">
          <label>Adres e-mail
            <input v-model="email" type="email" autocomplete="username" required>
          </label>
          <label>Hasło
            <input v-model="password" type="password" autocomplete="current-password" required>
          </label>
          <button :disabled="busy">{{ busy ? 'Logowanie…' : 'Zaloguj się' }}</button>
        </form>
      </template>
      <template v-else-if="details">
        <h1>Szczegóły zwierzęcia</h1>
        <dl>
          <div><dt>Nazwa</dt><dd>{{ details.name ?? 'Bez nazwy' }}</dd></div>
          <div><dt>Gatunek</dt><dd>{{ details.speciesId === null
            ? 'Gatunek nieustalony'
            : (species.find(item => item.id === details?.speciesId)?.polishName ?? details.speciesId) }}</dd></div>
          <div><dt>Status</dt><dd><span class="status">{{ details.status }}</span></dd></div>
          <div><dt>Identyfikator</dt><dd class="identifier">{{ details.id }}</dd></div>
        </dl>
        <button type="button" @click="addAnother">Wróć do listy</button>
      </template>
      <template v-else-if="location || savedWithoutLocation">
        <h1>Szczegóły zwierzęcia</h1>
        <button type="button" class="back" :disabled="busy" @click="addAnother">Wróć do listy</button>
        <button v-if="location" type="button" :disabled="busy" @click="retryDetails">
          {{ busy ? 'Pobieranie…' : 'Pobierz szczegóły ponownie' }}
        </button>
      </template>
      <template v-else>
        <h1>Workspace’y</h1>
        <form class="workspace-form" @submit.prevent="submitWorkspace">
          <label>Nazwa workspace’u
            <input v-model="workspaceName" :disabled="busy" required>
          </label>
          <button :disabled="busy || !workspaceName.trim()">Utwórz workspace</button>
        </form>
        <h2>Dodaj zwierzę</h2>
        <p v-if="workspaces === null && busy" role="status">Pobieranie workspace’ów…</p>
        <button v-else-if="workspaces === null" type="button" @click="retryWorkspaces">
          Pobierz workspace’y ponownie
        </button>
        <p v-else-if="workspaces.length === 0" role="status">Nie masz jeszcze dostępu do żadnego workspace’u.</p>
        <template v-else>
          <div class="field">
            <label for="workspace">Workspace</label>
            <select id="workspace" v-model="selectedWorkspaceId" :disabled="busy" required>
              <option value="" disabled>Wybierz workspace</option>
              <option v-for="workspace in workspaces" :key="workspace.id" :value="workspace.id">
                {{ workspace.name }} ({{ workspace.role }})
              </option>
            </select>
          </div>
          <template v-if="selectedWorkspaceId">
            <section class="description-preview" aria-labelledby="description-preview">
              <h2 id="description-preview">Podgląd z opisu</h2>
              <label for="animal-description">Opis zwierzęcia (opcjonalnie)</label>
              <textarea id="animal-description" v-model="description" rows="3" maxlength="2000"></textarea>
              <button type="button" :disabled="busy || previewLoading || !description.trim()" @click="analyzeDescription">
                {{ previewLoading ? 'Analizowanie…' : 'Przeanalizuj opis' }}
              </button>
              <p v-if="previewError" class="error" role="alert">{{ previewError }}</p>
              <template v-else-if="preview">
                <p>Imię: {{ preview.name ?? 'Nie podano' }}</p>
                <button v-if="preview.name !== null && preview.name.trim() !== name.trim()" type="button" :disabled="busy" @click="name = preview.name">
                  Użyj imienia
                </button>
                <p>Masa: {{ preview.weight_grams === null ? 'Nie podano' : `${preview.weight_grams} g` }}</p>
              </template>
            </section>
            <form @submit.prevent="submitAnimal">
              <p v-if="preview?.species_query">Sugerowany gatunek: {{ preview.species_query }}. Wybierz gatunek z listy.</p>
              <p v-if="speciesLoading" role="status">Pobieranie gatunków…</p>
              <template v-else-if="speciesError">
                <p role="alert">Nie udało się pobrać gatunków.</p>
                <button type="button" @click="loadSpecies">Pobierz gatunki ponownie</button>
              </template>
              <p v-else-if="species.length === 0" role="status">Brak gatunków dostępnych do wyboru.</p>
              <div v-else class="field">
                <label for="species">Gatunek (opcjonalnie)</label>
                <select id="species" v-model="speciesId" :disabled="busy">
                  <option value="">Gatunek nieustalony</option>
                  <option v-for="item in species" :key="item.id" :value="item.id">
                    {{ item.polishName }} ({{ item.scientificName }})
                  </option>
                </select>
              </div>
              <label>Nazwa <span class="hint">(opcjonalnie)</span>
                <input v-model="name" maxlength="255">
              </label>
              <button :disabled="busy">{{ busy ? 'Zapisywanie…' : 'Dodaj zwierzę' }}</button>
            </form>
          </template>
          <section v-if="selectedWorkspaceId" aria-labelledby="animal-list">
            <h2 id="animal-list">Zwierzęta</h2>
            <p v-if="animalsLoading" role="status">Pobieranie zwierząt…</p>
            <template v-else-if="animalsError">
              <p class="error" role="alert">{{ animalsError }}</p>
              <button type="button" @click="loadAnimals(selectedWorkspaceId, animalPage)">Pobierz ponownie</button>
            </template>
            <p v-else-if="animals.length === 0" role="status">Brak zwierząt na tej stronie.</p>
            <ul v-else class="animal-list">
              <li v-for="animal in animals" :key="animal.id">
                <button type="button" :disabled="busy" @click="openAnimal(animal.id)">
                  {{ animal.name ?? 'Bez nazwy' }} <span class="status">{{ animal.status }}</span>
                </button>
              </li>
            </ul>
            <nav v-if="!animalsLoading && (animalPage > 1 || nextAnimalPage !== null)" aria-label="Strony listy zwierząt">
              <button v-if="animalPage > 1" type="button" @click="loadAnimals(selectedWorkspaceId, animalPage - 1)">Poprzednia</button>
              <button v-if="nextAnimalPage !== null" type="button" @click="loadAnimals(selectedWorkspaceId, nextAnimalPage)">Następna</button>
            </nav>
          </section>
        </template>
      </template>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
    </section>
  </main>
</template>

<style>
:root {
  font-family: system-ui, sans-serif;
  color: #172e28;
  background: #eaf3ef;
  line-height: 1.5;
}
body { margin: 0; }
main { max-width: 32rem; margin: 0 auto; padding: 3rem 1rem; }
.brand { font-size: 1.4rem; font-weight: 750; margin-bottom: 1rem; }
.panel {
  background: #fff;
  border: 1px solid #cbded4;
  border-radius: 1.25rem;
  padding: clamp(1.25rem, 5vw, 2rem);
  box-shadow: 0 1rem 2rem #172e280d;
}
h1 { margin: 0 0 1.25rem; line-height: 1.15; font-size: clamp(1.65rem, 6vw, 2rem); }
form, label, .field, dl { display: grid; gap: .55rem; }
form, dl { gap: 1rem; }
.workspace-form { padding-bottom: 1.5rem; border-bottom: 1px solid #cbded4; }
h2 { font-size: 1.25rem; }
.description-preview { display: grid; gap: .55rem; margin-bottom: 1.25rem; }
.description-preview h2, .description-preview p { margin: 0; }
.description-preview textarea { resize: vertical; }
.field { margin-bottom: 1rem; }
.animal-list { list-style: none; display: grid; gap: .5rem; padding: 0; }
.animal-list button { width: 100%; text-align: left; }
nav { display: flex; flex-wrap: wrap; gap: .5rem; }
.back { margin-right: .5rem; }
label, dt { font-weight: 650; }
input, select, textarea, button { font: inherit; border-radius: .6rem; padding: .65rem .8rem; }
input, select, textarea { min-width: 0; border: 1px solid #83998f; }
button { color: white; background: #175441; border: 0; font-weight: 700; cursor: pointer; }
button:disabled { opacity: .6; cursor: default; }
:focus-visible { outline: 3px solid #1877a3; outline-offset: 3px; }
.hint { color: #4a6057; font-weight: 400; }
.error { background: #fcebe7; color: #89250e; border-radius: .6rem; padding: .75rem; }
dd { margin: .2rem 0 0; }
.identifier { overflow-wrap: anywhere; }
.status { background: #ddf1e7; color: #124a38; border-radius: .4rem; padding: .15rem .45rem; }
</style>
