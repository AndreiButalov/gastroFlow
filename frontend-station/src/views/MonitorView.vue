<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { ChefHat, Clock, CheckCircle2, RefreshCw, Utensils, Play, Check, AlertCircle, } from '@lucide/vue'
import { getStationByCode, getStationOrders, startStationItem, markStationItemReady, type Station, type StationOrderItem, } from '@/services/api'

const station = ref<Station | null>(null)
const items = ref<StationOrderItem[]>([])
const loading = ref(true)
const refreshing = ref(false)
const errorMessage = ref('')
const actionError = ref('')
const processingItems = ref<number[]>([])
const stationCode = import.meta.env.VITE_STATION_CODE || 'kitchen'

let refreshInterval: number | undefined

const newItems = computed(() =>
  items.value.filter((item) => item.status === 'pending'),
)

const preparingItems = computed(() =>
  items.value.filter((item) => item.status === 'preparing'),
)

const readyItems = computed(() =>
  items.value.filter((item) => item.status === 'ready'),
)

async function loadOrders(showLoading = false) {
  if (!station.value) return

  if (showLoading) refreshing.value = true

  try {
    const response = await getStationOrders(station.value.id)
    items.value = response.items
    errorMessage.value = ''
  } catch {
    errorMessage.value = 'Bestellungen konnten nicht geladen werden.'
  } finally {
    loading.value = false
    refreshing.value = false
  }
}

async function initializeMonitor() {
  loading.value = true
  errorMessage.value = ''

  try {
    station.value = await getStationByCode(stationCode)
    await loadOrders()
  } catch {
    errorMessage.value =
      'Station konnte nicht geladen werden. Bitte Verbindung und Anmeldung überprüfen.'
    loading.value = false
  }
}

async function startItem(item: StationOrderItem) {
  if (!station.value || processingItems.value.includes(item.id)) return

  processingItems.value.push(item.id)
  actionError.value = ''

  try {
    await startStationItem(station.value.id, item.id)
    await loadOrders()
  } catch {
    actionError.value = `Bestellposition ${item.id} konnte nicht gestartet werden.`
  } finally {
    processingItems.value = processingItems.value.filter(
      (id) => id !== item.id,
    )
  }
}

async function finishItem(item: StationOrderItem) {
  if (!station.value || processingItems.value.includes(item.id)) return

  processingItems.value.push(item.id)
  actionError.value = ''

  try {
    await markStationItemReady(station.value.id, item.id)
    await loadOrders()
  } catch {
    actionError.value = `Bestellposition ${item.id} konnte nicht abgeschlossen werden.`
  } finally {
    processingItems.value = processingItems.value.filter(
      (id) => id !== item.id,
    )
  }
}

function formatTime(date: string) {
  return new Date(date).toLocaleTimeString('de-DE', {
    hour: '2-digit',
    minute: '2-digit',
  })
}

function isProcessing(itemId: number) {
  return processingItems.value.includes(itemId)
}

onMounted(() => {
  void initializeMonitor()

  refreshInterval = window.setInterval(() => {
    if (!loading.value && !refreshing.value && station.value) {
      void loadOrders()
    }
  }, 5000)
})

onUnmounted(() => {
  if (refreshInterval !== undefined) {
    window.clearInterval(refreshInterval)
  }
})
</script>

<template>
  <main class="min-h-full p-4 text-slate-100 sm:p-6">
    <header
      class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-[#29334d] pb-5"
    >
      <div>
        <p class="text-sm text-slate-400">Produktionsmonitor</p>
        <h1 class="mt-1 flex items-center gap-3 text-2xl font-bold text-white">
          <ChefHat v-if="station?.code === 'kitchen'" class="text-orange-400" />
          <Utensils v-else class="text-violet-400" />
          {{ station?.name || 'Station wird geladen ...' }}
        </h1>
      </div>

      <button
        type="button"
        :disabled="refreshing || loading"
        class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white disabled:opacity-50"
        @click="loadOrders(true)"
      >
        <RefreshCw :size="17" :class="{ 'animate-spin': refreshing }" />
        Aktualisieren
      </button>
    </header>
    <div
      v-if="errorMessage"
      class="mb-5 flex items-center gap-3 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-300"
    >
      <AlertCircle :size="20" />
      {{ errorMessage }}
    </div>

    <div
      v-if="actionError"
      class="mb-5 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-300"
    >
      {{ actionError }}
    </div>

    <div v-if="loading" class="py-16 text-center text-slate-400">Monitor wird geladen ...</div>
    <div v-else class="grid w-full grid-cols-3 gap-3 sm:gap-5">
      <section class="min-w-0">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="flex items-center gap-2 text-lg font-bold text-white">
            <span class="h-2.5 w-2.5 rounded-full bg-sky-400"></span>Neu</h2>
          <span
            class="rounded-lg bg-sky-500/10 px-3 py-1 text-sm font-bold text-sky-300"
          >
            {{ newItems.length }}
          </span>
        </div>

        <div class="space-y-3">
          <article
            v-for="item in newItems"
            :key="item.id"
            class="rounded-2xl border border-sky-500/20 bg-[#151d33] p-4 shadow-lg"
          >
            <div class="mb-3 flex items-center justify-between gap-2">
              <span class="text-sm font-bold text-sky-300">
                Tisch {{ item.table.number }}
              </span>

              <span class="flex items-center gap-1 text-xs text-slate-400">
                <Clock :size="13" />
                {{ formatTime(item.createdAt) }}
              </span>
            </div>

            <p class="mb-3 text-xs text-slate-400">Bestellung {{ item.order.orderNumber }}</p>

            <div class="flex items-start gap-3">
              <span
                class="rounded-lg bg-sky-500/10 px-3 py-2 text-lg font-bold text-sky-300"
              >
                {{ item.quantity }}×
              </span>

              <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-white">
                  {{ item.product.name }}
                </h3>

                <p v-if="item.note" class="mt-2 text-sm text-amber-300">
                  Hinweis: {{ item.note }}
                </p>
              </div>
            </div>

            <button
              type="button"
              :disabled="isProcessing(item.id)"
              class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-sky-500 disabled:opacity-50"
              @click="startItem(item)"
            >
              <Play :size="16" />
              Zubereitung starten
            </button>
          </article>

          <div
            v-if="newItems.length === 0"
            class="rounded-2xl border border-dashed border-[#35405c] p-8 text-center text-sm text-slate-500"
          >
            Keine neuen Bestellungen
          </div>
        </div>
      </section>

      <!-- ZUBEREITUNG -->
      <section class="min-w-0">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="flex items-center gap-2 text-lg font-bold text-white">
            <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
            Zubereitung
          </h2>

          <span
            class="rounded-lg bg-amber-500/10 px-3 py-1 text-sm font-bold text-amber-300"
          >
            {{ preparingItems.length }}
          </span>
        </div>

        <div class="space-y-3">
          <article
            v-for="item in preparingItems"
            :key="item.id"
            class="rounded-2xl border border-amber-500/20 bg-[#151d33] p-4 shadow-lg"
          >
            <div class="mb-3 flex items-center justify-between gap-2">
              <span class="text-sm font-bold text-amber-300">
                Tisch {{ item.table.number }}
              </span>

              <span class="flex items-center gap-1 text-xs text-slate-400">
                <Clock :size="13" />
                {{ formatTime(item.createdAt) }}
              </span>
            </div>

            <p class="mb-3 text-xs text-slate-400">
              Bestellung {{ item.order.orderNumber }}
            </p>

            <div class="flex items-start gap-3">
              <span
                class="rounded-lg bg-amber-500/10 px-3 py-2 text-lg font-bold text-amber-300"
              >
                {{ item.quantity }}×
              </span>

              <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-white">
                  {{ item.product.name }}
                </h3>

                <p v-if="item.note" class="mt-2 text-sm text-amber-300">
                  Hinweis: {{ item.note }}
                </p>
              </div>
            </div>

            <button
              type="button"
              :disabled="isProcessing(item.id)"
              class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500 disabled:opacity-50"
              @click="finishItem(item)"
            >
              <Check :size="16" />
              Als fertig markieren
            </button>
          </article>

          <div
            v-if="preparingItems.length === 0"
            class="rounded-2xl border border-dashed border-[#35405c] p-8 text-center text-sm text-slate-500"
          >
            Keine laufenden Zubereitungen
          </div>
        </div>
      </section>

      <!-- FERTIG -->
      <section class="min-w-0">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="flex items-center gap-2 text-lg font-bold text-white">
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
            Fertig
          </h2>

          <span
            class="rounded-lg bg-emerald-500/10 px-3 py-1 text-sm font-bold text-emerald-300"
          >
            {{ readyItems.length }}
          </span>
        </div>

        <div class="space-y-3">
          <article
            v-for="item in readyItems"
            :key="item.id"
            class="rounded-2xl border border-emerald-500/20 bg-[#151d33] p-4 shadow-lg"
          >
            <div class="mb-3 flex items-center justify-between gap-2">
              <span class="text-sm font-bold text-emerald-300">
                Tisch {{ item.table.number }}
              </span>

              <span class="flex items-center gap-1 text-xs text-slate-400">
                <CheckCircle2 :size="14" />
                Fertig
              </span>
            </div>

            <p class="mb-3 text-xs text-slate-400">
              Bestellung {{ item.order.orderNumber }}
            </p>

            <div class="flex items-start gap-3">
              <span
                class="rounded-lg bg-emerald-500/10 px-3 py-2 text-lg font-bold text-emerald-300"
              >
                {{ item.quantity }}×
              </span>

              <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-white">
                  {{ item.product.name }}
                </h3>

                <p v-if="item.note" class="mt-2 text-sm text-amber-300">
                  Hinweis: {{ item.note }}
                </p>
              </div>
            </div>
          </article>

          <div
            v-if="readyItems.length === 0"
            class="rounded-2xl border border-dashed border-[#35405c] p-8 text-center text-sm text-slate-500"
          >
            Noch nichts fertig
          </div>
        </div>
      </section>
    </div>
  </main>
</template>
