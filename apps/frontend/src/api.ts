export interface Species {
  id: string
  polishName: string
  scientificName: string
}

export async function listSpecies(): Promise<Species[]> {
  const response = await request('/api/v1/species')
  return response.json()
}

export interface Workspace {
  id: string
  name: string
  type: 'personal' | 'organization'
  role: 'OWNER' | 'EDITOR' | 'VIEWER'
}

export async function listWorkspaces(): Promise<Workspace[]> {
  const response = await request('/api/v1/workspaces')
  return response.json()
}

export interface AnimalDetails {
  id: string
  speciesId: string | null
  name: string | null
  status: string
}

export class ApiError extends Error {
  constructor(readonly status: number) {
    super(`HTTP ${status}`)
  }
}

async function request(path: string, init?: RequestInit): Promise<Response> {
  const response = await fetch(path, { ...init, credentials: 'same-origin' })
  if (!response.ok) throw new ApiError(response.status)
  return response
}

async function post(path: string, body: object, csrfPurpose: 'login' | 'write', signal?: AbortSignal) {
  const tokenResponse = await request(`/api/v1/csrf/${csrfPurpose}`, { signal })
  const { csrfToken } = await tokenResponse.json()
  return request(path, {
    method: 'POST',
    signal,
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken,
    },
    body: JSON.stringify(body),
  })
}

export async function login(email: string, password: string): Promise<void> {
  const response = await post('/api/v1/login', { email, password }, 'login')
  if (response.status !== 204) throw new ApiError(response.status)
}

export async function createWorkspace(name: string): Promise<Pick<Workspace, 'id'>> {
  const response = await post('/api/v1/workspaces', { name, type: 'personal' }, 'write')
  if (response.status !== 201) throw new ApiError(response.status)
  return response.json()
}

interface AnimalPage {
  items: AnimalDetails[]
  nextPage: number | null
}

function animalsPath(workspaceId: string): string {
  return `/api/v1/workspaces/${encodeURIComponent(workspaceId)}/animals`
}

export async function listAnimals(workspaceId: string, page: number, signal: AbortSignal): Promise<AnimalPage> {
  const response = await request(`${animalsPath(workspaceId)}?page=${page}`, { signal })
  return response.json()
}

export function animalDetailsPath(workspaceId: string, animalId: string): string {
  return `${animalsPath(workspaceId)}/${encodeURIComponent(animalId)}`
}

export interface AnimalPreview {
  name: string | null
  species_query: string | null
  weight_grams: number | null
}

export async function previewAnimal(workspaceId: string, text: string, signal: AbortSignal): Promise<AnimalPreview> {
  const response = await post(`${animalsPath(workspaceId)}/preview`, { text }, 'write', signal)
  return response.json()
}

export async function registerAnimal(workspaceId: string, speciesId: string | null, name: string | null): Promise<Response> {
  const response = await post(
    animalsPath(workspaceId),
    { speciesId, name },
    'write',
  )
  if (response.status !== 201) throw new ApiError(response.status)
  return response
}

export async function readAnimal(location: string): Promise<AnimalDetails> {
  const url = new URL(location, window.location.origin)
  if (url.origin !== window.location.origin || !url.pathname.startsWith('/api/v1/workspaces/')) {
    throw new Error('Invalid animal Location')
  }
  const response = await request(url.pathname + url.search)
  return response.json()
}
