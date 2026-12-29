<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { LogOut, Utensils } from '@lucide/vue'

const authStore = useAuthStore()
const router = useRouter()

function handleLogout() {
  authStore.logout()
  router.push('/')
}
</script>

<template>
  <main class="min-h-screen bg-[#0b1020] p-6 text-slate-100 sm:p-8">
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-[#29334d] pb-6">
      <div class="flex items-center gap-3">
        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#25264b] text-violet-300"><Utensils :size="24" /></div>
        <div>
          <h1 class="text-2xl font-bold text-white">Gastro<span class="text-violet-400">Flow</span></h1>
          <p class="text-sm text-slate-500">Tischübersicht</p>
        </div>
      </div>

      <div class="flex items-center gap-4">
        <span class="text-sm text-slate-300">
          {{ authStore.employee?.firstName }}
          {{ authStore.employee?.lastName }}
        </span>

        <button
          class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white"
          @click="handleLogout"
        >
          <LogOut :size="17" />
          Abmelden
        </button>
      </div>
    </header>
    <section class="mt-8 rounded-2xl border border-[#29334d] bg-[#151d33] p-8 shadow-xl shadow-black/10">
      <h2 class="text-xl font-semibold text-white">Willkommen bei GastroFlow!</h2>
      <p class="mt-3 text-slate-400">Hier entsteht die Tischübersicht für den Service.</p>
    </section>
  </main>
</template>
