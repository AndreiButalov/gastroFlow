<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { ChefHat, RefreshCw, Wifi, WifiOff } from '@lucide/vue'

const currentTime = ref(new Date())
const connected = ref(true)

let clockInterval: number | undefined

onMounted(() => {
  clockInterval = window.setInterval(() => {
    currentTime.value = new Date()
  }, 1000)
})

onUnmounted(() => {
  if (clockInterval !== undefined) {
    window.clearInterval(clockInterval)
  }
})

const formattedTime = () =>
  currentTime.value.toLocaleTimeString('de-DE', {
    hour: '2-digit',
    minute: '2-digit',
  })

const formattedDate = () =>
  currentTime.value.toLocaleDateString('de-DE', {
    weekday: 'long',
    day: '2-digit',
    month: 'long',
    year: 'numeric',
  })
</script>

<template>
  <div class="min-h-screen bg-[#0b1020] text-slate-100">
    <header
      class="flex flex-wrap items-center justify-between gap-4 border-b border-[#29334d] bg-[#111a2e] px-6 py-5"
    >
      <div class="flex items-center gap-4">
        <div
          class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-600/20 text-violet-400"
        >
          <ChefHat :size="26" />
        </div>

        <div>
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-violet-400">
            GastroFlow
          </p>
          <h1 class="mt-1 text-xl font-bold text-white">Stationsmonitor</h1>
        </div>
      </div>

      <div class="flex items-center gap-6">
        <div class="hidden text-right sm:block">
          <p class="text-sm font-semibold text-white">{{ formattedTime() }}</p>
          <p class="text-xs capitalize text-slate-400">{{ formattedDate() }}</p>
        </div>

        <div
          class="flex items-center gap-2 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-3 py-2 text-xs font-semibold text-emerald-400"
        >
          <Wifi :size="15" />
          Verbunden
        </div>
      </div>
    </header>

    <main class="p-6">
      <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <p class="text-sm text-slate-400">Arbeitsbereich</p>
          <h2 class="mt-1 text-2xl font-bold text-white">Station auswählen</h2>
        </div>

        <button
          type="button"
          class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white"
        >
          <RefreshCw :size="17" />
          Aktualisieren
        </button>
      </div>

      <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
        <button
          type="button"
          class="group rounded-2xl border border-[#29334d] bg-[#151d33] p-6 text-left transition hover:border-violet-400/60 hover:bg-[#1a2540]"
        >
          <div
            class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-orange-500/10 text-orange-400"
          >
            <ChefHat :size="30" />
          </div>

          <h3 class="text-xl font-bold text-white">Küche</h3>
          <p class="mt-2 text-sm text-slate-400">
            Speisen und warme Gerichte
          </p>

          <div class="mt-6 flex items-center justify-between border-t border-[#29334d] pt-4">
            <span class="text-sm text-slate-400">Bestellungen</span>
            <span class="text-sm font-semibold text-white">0 offen</span>
          </div>
        </button>

        <button
          type="button"
          class="group rounded-2xl border border-[#29334d] bg-[#151d33] p-6 text-left transition hover:border-violet-400/60 hover:bg-[#1a2540]"
        >
          <div
            class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-sky-500/10 text-sky-400"
          >
            <span class="text-3xl">🥤</span>
          </div>

          <h3 class="text-xl font-bold text-white">Bar</h3>
          <p class="mt-2 text-sm text-slate-400">
            Getränke und Cocktails
          </p>

          <div class="mt-6 flex items-center justify-between border-t border-[#29334d] pt-4">
            <span class="text-sm text-slate-400">Bestellungen</span>
            <span class="text-sm font-semibold text-white">0 offen</span>
          </div>
        </button>
      </div>
    </main>
  </div>
</template>