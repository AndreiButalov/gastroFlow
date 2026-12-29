import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

interface Employee {
  id: number
  firstName: string
  lastName: string
  email: string
  roles: string[]
}

interface LoginResponse {
  success: boolean
  token: string
  tokenType: string
  expiresAt: string
  employee: Employee
}

interface LoginCredentials {
  email: string
  password: string
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('gastroflow_token'))
  const employee = ref<Employee | null>(null)

  const isAuthenticated = computed(() => token.value !== null)

  async function login(credentials: LoginCredentials): Promise<void> {
    const response = await api.post<LoginResponse>('/auth/login', credentials)

    token.value = response.data.token
    employee.value = response.data.employee

    localStorage.setItem('gastroflow_token', response.data.token)
    localStorage.setItem('gastroflow_employee', JSON.stringify(response.data.employee))
  }

  function logout(): void {
    token.value = null
    employee.value = null

    localStorage.removeItem('gastroflow_token')
    localStorage.removeItem('gastroflow_employee')
  }

  return {
    token,
    employee,
    isAuthenticated,
    login,
    logout,
  }
})
