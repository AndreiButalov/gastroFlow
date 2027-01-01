import { createRouter, createWebHistory } from 'vue-router'
import MonitorView from '@/views/MonitorView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'monitor', component: MonitorView, },
    { path: '/monitor/:id', name: 'monitor-by-id', component: MonitorView, props: true, },
  ],
})

export default router
