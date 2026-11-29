// Tudo o que o site pede à API passa por aqui.
// Para apontar para outro servidor, defina VITE_API_URL num arquivo .env.

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8081/api'

export class ApiError extends Error {
  constructor(status, data) {
    super(data?.message || `Erro ${status}`)
    this.status = status
    this.data = data
  }
}

let unauthorizedHandler = null

// O roteador registra aqui o que fazer quando o servidor recusa um token (401).
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = handler
}

async function request(path, { params = {}, method = 'GET', body = null, token = null } = {}) {
  const url = new URL(API_URL + path)

  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== '') {
      url.searchParams.set(key, value)
    }
  }

  const headers = { Accept: 'application/json' }
  if (body) headers['Content-Type'] = 'application/json'
  if (token) headers.Authorization = `Bearer ${token}`

  const response = await fetch(url, {
    method,
    headers,
    body: body ? JSON.stringify(body) : null,
  })

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    // Mandamos um token e ele foi recusado: a sessão venceu ou foi revogada.
    if (response.status === 401 && token && unauthorizedHandler) {
      unauthorizedHandler()
    }

    throw new ApiError(response.status, data)
  }

  return data
}

export const getFeatured = (limit = 8) => request('/vehicles/featured', { params: { limit } })
export const getVehicles = (params = {}) => request('/vehicles', { params })
export const getVehicle = (id) => request(`/vehicles/${id}`)
export const getCategories = () => request('/categories')
export const getPlans = (type) => request('/plans', { params: { for: type } })
export const login = (credentials) => request('/login', { method: 'POST', body: credentials })
export const register = (details) => request('/register', { method: 'POST', body: details })
export const getCurrentUser = (token) => request('/me', { token })
export const logout = (token) => request('/logout', { method: 'POST', token })

// Área do anunciante (exigem login)
export const getMyVehicles = (token, params = {}) => request('/my/vehicles', { token, params })
export const publishVehicle = (token, id) =>
  request(`/my/vehicles/${id}/publish`, { method: 'POST', token })
export const pauseVehicle = (token, id) =>
  request(`/my/vehicles/${id}/pause`, { method: 'POST', token })
export const markVehicleSold = (token, id) =>
  request(`/my/vehicles/${id}/sold`, { method: 'POST', token })
export const deleteVehicle = (token, id) =>
  request(`/my/vehicles/${id}`, { method: 'DELETE', token })
