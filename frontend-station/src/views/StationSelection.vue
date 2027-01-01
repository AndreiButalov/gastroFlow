<script setup lang="ts">
import { ChefHat, GlassWater } from '@lucide/vue'
import { RefreshCw } from '@lucide/vue'
import StationCard from '@/components/StationCard.vue'
</script>

<template>
  <main class="min-h-full p-6 sm:p-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
      <div>
        <p class="text-sm text-slate-400">
          Arbeitsbereich
        </p>

        <h2 class="mt-1 text-2xl font-bold text-white">
          Station auswählen
        </h2>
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
      <StationCard
        name="Küche"
        description="Speisen und warme Gerichte"
        :icon="ChefHat"
        icon-color="text-orange-400"
        icon-background="bg-orange-500/10"
      />

      <StationCard
        name="Bar"
        description="Getränke und Cocktails"
        :icon="GlassWater"
        icon-color="text-sky-400"
        icon-background="bg-sky-500/10"
      />
    </div>
  </main>
</template>