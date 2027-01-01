<script setup lang="ts">
import { useRouter } from 'vue-router'
import { LogOut, ConciergeBell } from '@lucide/vue'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

function handleLogout() {
  authStore.logout()
  router.push('/')
}
</script>

<template>
  <header
    class="sticky top-0 z-50 flex h-[76px] w-full items-center justify-between border-b border-[#29334d] bg-[#111a2e]/95 px-5 backdrop-blur sm:px-8"
  >
    <!-- LOGO -->
    <div class="flex items-center gap-3">
      <div
        class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-600 text-white"
      >
        <ConciergeBell :size="21" />
      </div>

      <h1 class="text-xl font-bold tracking-tight text-white">
        Gastro<span class="text-violet-400">Flow</span>
      </h1>
    </div>

    <!-- USER + LOGOUT -->
    <div class="flex items-center gap-3">
      <span class="hidden text-sm text-slate-300 sm:block">
        {{ authStore.employee?.firstName }}
        {{ authStore.employee?.lastName }}
      </span>

      <button
        type="button"
        class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-3 py-2.5 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white"
        @click="handleLogout"
      >
        <LogOut :size="17" />
        <span class="hidden sm:inline">Abmelden</span>
      </button>
    </div>
  </header>
</template>