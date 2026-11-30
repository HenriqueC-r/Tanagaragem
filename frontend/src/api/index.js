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
  const isForm = body instanceof FormData
  if (body && !isForm) headers['Content-Type'] = 'application/json'
  if (token) headers.Authorization = `Bearer ${token}`

  const response = await fetch(url, {
    method,
    headers,
    body: body ? (isForm ? body : JSON.stringify(body)) : null,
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
export const updateProfilePhoto = (token, photo) => {
  const form = new FormData()
  form.append('photo', photo)
  return request('/me/photo', { method: 'POST', token, body: form })
}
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

export const getMyVehicle = (token, id) => request(`/my/vehicles/${id}`, { token })
export const createVehicle = (token, data) =>
  request('/my/vehicles', { method: 'POST', token, body: data })
export const updateVehicle = (token, id, data) =>
  request(`/my/vehicles/${id}`, { method: 'PUT', token, body: data })

export const uploadVehiclePhotos = (token, id, files) => {
  const form = new FormData()
  for (const file of files) form.append('photos[]', file)
  return request(`/my/vehicles/${id}/photos`, { method: 'POST', token, body: form })
}
export const deleteVehiclePhoto = (token, id, photoId) =>
  request(`/my/vehicles/${id}/photos/${photoId}`, { method: 'DELETE', token })
export const orderVehiclePhotos = (token, id, photoIds) =>
  request(`/my/vehicles/${id}/photos/order`, {
    method: 'PUT',
    token,
    body: { photo_ids: photoIds },
  })
