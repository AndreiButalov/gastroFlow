import axios from 'axios'

const TOKEN_STORAGE_PREFIX = 'gastroflow_monitor_token_'

let activeMonitorId: number | null = null

const api = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 10000,
})

export function setActiveMonitorId(id: number): void {
  activeMonitorId = id
}

export function setMonitorToken(id: number, token: string): void {
  localStorage.setItem(`${TOKEN_STORAGE_PREFIX}${id}`, token)
}

export function clearMonitorToken(id: number): void {
  localStorage.removeItem(`${TOKEN_STORAGE_PREFIX}${id}`)
}

export function getStoredMonitorToken(id: number): string | null {
  return localStorage.getItem(`${TOKEN_STORAGE_PREFIX}${id}`)
}

api.interceptors.request.use((config) => {
  if (!config.url?.includes('/monitors/connect') && activeMonitorId !== null) {
    const token = getStoredMonitorToken(activeMonitorId)

    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
  }

  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (
      error.response?.status === 401 &&
      activeMonitorId !== null &&
      typeof window !== 'undefined'
    ) {
      clearMonitorToken(activeMonitorId)
      window.dispatchEvent(new Event('monitor-auth-invalid'))
    }

    return Promise.reject(error)
  },
)

export interface Station {
  id: number
  name: string
  code: string
}

export interface Monitor {
  id: number
  name: string
}

export interface MonitorConnectionResponse {
  success: boolean
  monitor: Monitor
  station: Station
}

export interface StationOrderItem {
  id: number
  product: {
    id: number
    name: string
  }
  quantity: number
  unitPrice: string
  status: 'pending' | 'preparing' | 'ready'
  note: string | null
  createdAt: string
  order: {
    id: number
    orderNumber: string
    createdAt: string
  }
  table: {
    id: number
    number: string
  }
}

export interface StationOrdersResponse {
  success: boolean
  station: Station
  count: number
  items: StationOrderItem[]
}

export interface StationItemResponse {
  success: boolean
  message: string
  item: StationOrderItem
}

export async function connectMonitor(
  id: number,
  token: string,
): Promise<MonitorConnectionResponse> {
  const response = await api.post<MonitorConnectionResponse>(
    '/monitors/connect',
    { token },
  )

  if (response.data.monitor.id !== id) {
    throw new Error('Dieser Token gehört zu einem anderen Monitor.')
  }

  setMonitorToken(id, token)
  setActiveMonitorId(id)

  return response.data
}

export async function getMonitor(
  id: number,
): Promise<MonitorConnectionResponse> {
  setActiveMonitorId(id)

  const token = getStoredMonitorToken(id)

  if (!token) {
    throw new Error('Für diesen Monitor ist kein Token gespeichert.')
  }

  const response = await api.get<MonitorConnectionResponse>(
    '/monitors/me',
  )

  if (response.data.monitor.id !== id) {
    clearMonitorToken(id)
    throw new Error('Der Token gehört zu einem anderen Monitor.')
  }

  return response.data
}

export async function getStationOrders(
  stationId: number,
): Promise<StationOrdersResponse> {
  const response = await api.get<StationOrdersResponse>(
    `/stations/${stationId}/orders`,
  )

  return response.data
}

export async function startStationItem(
  stationId: number,
  itemId: number,
): Promise<StationOrderItem> {
  const response = await api.patch<StationItemResponse>(
    `/stations/${stationId}/items/${itemId}/start`,
  )

  return response.data.item
}

export async function markStationItemReady(
  stationId: number,
  itemId: number,
): Promise<StationOrderItem> {
  const response = await api.patch<StationItemResponse>(
    `/stations/${stationId}/items/${itemId}/ready`,
  )

  return response.data.item
}

export default api
