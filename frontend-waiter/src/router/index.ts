import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/LoginView.vue'
import TablesView from '@/views/TablesView.vue'
import TableOrderView from '@/views/TableOrderView.vue'
import DashboardView from '@/views/DashboardView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'login', component: LoginView, },
    { path: '/dashboard', name: 'dashboard', component: DashboardView, meta: { requiresAuth: true },},
    { path: '/tables', name: 'tables', component: TablesView, meta: { requiresAuth: true } },
    { path: '/tables/:tableNumber/order', name: 'table-order', component: TableOrderView, meta: { requiresAuth: true } }
  ],
})

router.beforeEach((to) => {
  const authStore = useAuthStore()

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.name === 'login' && authStore.isAuthenticated) {
    return { name: 'tables' }
  }
})

export default router
