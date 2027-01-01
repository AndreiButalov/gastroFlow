<script setup lang="ts">
import { computed } from 'vue'
import { Clock, CheckCircle2, Play, Check, } from '@lucide/vue'
import type { StationOrderItem } from '@/services/api'

const props = defineProps<{
  item: StationOrderItem
  variant: 'new' | 'preparing' | 'ready'
  processing?: boolean
}>()

const emit = defineEmits<{
  start: [item: StationOrderItem]
  finish: [item: StationOrderItem]
}>()

const styles = computed(() => {
  const variants = {
    new: {
      border: 'border-sky-500/20',
      badge: 'text-sky-300',
      quantity: 'bg-sky-500/10 text-sky-300',
      button: 'bg-sky-600 hover:bg-sky-500',
    },
    preparing: {
      border: 'border-amber-500/20',
      badge: 'text-amber-300',
      quantity: 'bg-amber-500/10 text-amber-300',
      button: 'bg-emerald-600 hover:bg-emerald-500',
    },
    ready: {
      border: 'border-emerald-500/20',
      badge: 'text-emerald-300',
      quantity: 'bg-emerald-500/10 text-emerald-300',
      button: '',
    },
  }

  return variants[props.variant]
})

const formattedTime = computed(() =>
  new Date(props.item.createdAt).toLocaleTimeString('de-DE', {
    hour: '2-digit',
    minute: '2-digit',
  }),
)
</script>

<template>
  <article
    class="rounded-2xl border bg-[#151d33] p-4 shadow-lg"
    :class="styles.border"
  >
    <div class="mb-3 flex items-center justify-between gap-2">
      <span class="text-sm font-bold" :class="styles.badge">
        Tisch {{ item.table.number }}
      </span>

      <span
        v-if="variant !== 'ready'"
        class="flex items-center gap-1 text-xs text-slate-400"
      >
        <Clock :size="13" />
        {{ formattedTime }}
      </span>

      <span
        v-else
        class="flex items-center gap-1 text-xs text-emerald-300"
      >
        <CheckCircle2 :size="14" />
        Fertig
      </span>
    </div>

    <p class="mb-3 text-xs text-slate-400">
      Bestellung {{ item.order.orderNumber }}
    </p>

    <div class="flex items-start gap-3">
      <span
        class="rounded-lg px-3 py-2 text-lg font-bold"
        :class="styles.quantity"
      >
        {{ item.quantity }}×
      </span>

      <div class="min-w-0 flex-1">
        <h3 class="font-semibold text-white">
          {{ item.product.name }}
        </h3>

        <p
          v-if="item.note"
          class="mt-2 text-sm text-amber-300"
        >
          Hinweis: {{ item.note }}
        </p>
      </div>
    </div>

    <button
      v-if="variant === 'new'"
      type="button"
      :disabled="processing"
      class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
      :class="styles.button"
      @click="emit('start', item)"
    >
      <Play :size="16" />
      Zubereitung starten
    </button>

    <button
      v-else-if="variant === 'preparing'"
      type="button"
      :disabled="processing"
      class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
      :class="styles.button"
      @click="emit('finish', item)"
    >
      <Check :size="16" />
      Als fertig markieren
    </button>
  </article>
</template>
