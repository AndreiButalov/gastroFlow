import axios from 'axios'

const api = axios.create({ baseURL: '/api', headers: {'Content-Type': 'application/json', Accept: 'application/json', }, timeout: 10000,})

export interface Station {
  id: number
  name: string
  code: string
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

export interface StationResponse {
  success: boolean
  station: Station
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

export async function getStationByCode(code: string): Promise<Station> {
  const response = await api.get<StationResponse>(
    `/stations/by-code/${encodeURIComponent(code)}`,
  )

  return response.data.station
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
