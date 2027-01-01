
import axios from 'axios'

const api = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 10000,
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('gastroflow_token')

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

export interface RestaurantTable {
  id: number
  tableNumber: string
  seats: number
  isActive: boolean
  positionX: number
  positionY: number
}

export interface OrderItem {
  id: number
  productId: number
  productName: string
  quantity: number
  unitPrice: string
  status: string
  note: string | null
  station: {
    id: number
    name: string
    code: string
  }
}

export interface RestaurantOrder {
  id: number
  orderNumber: string
  status: string
  createdAt: string
  note: string | null
  items: OrderItem[]
}

export interface TablesResponse {
  success: boolean
  count: number
  tables: RestaurantTable[]
}

export interface TableOrdersResponse {
  success: boolean
  table: {
    id: number
    tableNumber: string
    seats: number
  }
  count: number
  orders: RestaurantOrder[]
}

export async function getTables(): Promise<RestaurantTable[]> {
  const response = await api.get<TablesResponse>('/tables')

  return response.data.tables
}

export async function getTableOrders(
  tableNumber: string,
): Promise<TableOrdersResponse> {
  const response = await api.get<TableOrdersResponse>(
    `/tables/${encodeURIComponent(tableNumber)}/orders`,
  )

  return response.data
}

export default api
