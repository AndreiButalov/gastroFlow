<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { ChefHat } from '@lucide/vue'

const currentTime = ref(new Date())

let clockInterval: number | undefined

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
</script>

<template>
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

        <h1 class="mt-1 text-xl font-bold text-white">
          Stationsmonitor
        </h1>
      </div>
    </div>

    <div class="text-right">
      <p class="text-lg font-semibold tabular-nums text-white">
        {{ formattedTime() }}
      </p>

      <p class="text-xs capitalize text-slate-400">
        {{ formattedDate() }}
      </p>
    </div>
  </header>
</template>