<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{
  name: string
  description: string
  icon: Component
  iconColor: string
  iconBackground: string
}>()
</script>

<template>
  <article
    class="rounded-2xl border border-[#29334d] bg-[#151d33] p-6 transition hover:border-violet-400/60 hover:bg-[#1a2540]"
  >
    <div
      class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl"
      :class="[iconColor, iconBackground]"
    >
      <component :is="icon" :size="30" />
    </div>

    <h3 class="text-xl font-bold text-white">
      {{ name }}
    </h3>

    <p class="mt-2 text-sm text-slate-400">
      {{ description }}
    </p>

    <div
      class="mt-6 flex items-center justify-between border-t border-[#29334d] pt-4"
    >
      <span class="text-sm text-slate-400">
        Bestellungen
      </span>

      <span class="text-sm font-semibold text-white">
        0 offen
      </span>
    </div>
  </article>
</template>