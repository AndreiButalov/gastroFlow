
<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { ChefHat, RefreshCw, Utensils, AlertCircle, Monitor, KeyRound, Link, } from '@lucide/vue'
import OrderItemCard from '@/components/OrderItemCard.vue'
import { connectMonitor, getMonitor, getStationOrders, startStationItem, markStationItemReady, clearMonitorToken, getStoredMonitorToken, setActiveMonitorId, type Station, type StationOrderItem, } from '@/services/api'

const route = useRoute()

const monitorId = computed(() => {
  const id = Number(route.params.id)
  return Number.isInteger(id) && id > 0 ? id : null
})

const station = ref<Station | null>(null)
const items = ref<StationOrderItem[]>([])
const loading = ref(true)
const refreshing = ref(false)
const connecting = ref(false)
const pairingRequired = ref(false)
const tokenInput = ref('')
const errorMessage = ref('')
const actionError = ref('')
const processingItems = ref<number[]>([])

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
  const id = monitorId.value

  if (!id || !station.value) return

  if (showLoading) refreshing.value = true

  try {
    const monitorResponse = await getMonitor(id)

    station.value = monitorResponse.station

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
  const id = monitorId.value

  loading.value = true
  pairingRequired.value = false
  errorMessage.value = ''

  station.value = null
  items.value = []

  if (!id) {
    errorMessage.value =
      'Ungültige Monitor-URL. Bitte öffne einen Monitor über seine ID.'

    loading.value = false
    return
  }

  setActiveMonitorId(id)

  const storedToken = getStoredMonitorToken(id)

  if (!storedToken) {
    pairingRequired.value = true
    loading.value = false
    return
  }

  try {
    const response = await getMonitor(id)

    station.value = response.station

    const orders = await getStationOrders(response.station.id)

    items.value = orders.items
    errorMessage.value = ''
  } catch {
    if (!getStoredMonitorToken(id)) {
      station.value = null
      items.value = []
      pairingRequired.value = true
      errorMessage.value = 'Bitte verbinde diesen Monitor erneut.'
    } else {
      errorMessage.value =
        'Verbindung zum Backend fehlgeschlagen. Bitte überprüfe die Verbindung.'
    }
  } finally {
    loading.value = false
  }
}

async function pairMonitor() {
  const id = monitorId.value
  const token = tokenInput.value.trim()

  if (!id) {
    errorMessage.value = 'Ungültige Monitor-ID.'
    return
  }

  if (!token) {
    errorMessage.value = 'Bitte gib einen Monitor-Token ein.'
    return
  }

  connecting.value = true
  errorMessage.value = ''

  try {
    const response = await connectMonitor(id, token)

    station.value = response.station
    pairingRequired.value = false
    tokenInput.value = ''

    await loadOrders()
  } catch (error: unknown) {
    const message = (
      error as {
        response?: { data?: { message?: string } }
        message?: string
      }
    ).response?.data?.message ?? (error as Error).message

    errorMessage.value =
      message ||
      'Monitor konnte nicht verbunden werden. Bitte versuche es erneut.'
  } finally {
    connecting.value = false
    loading.value = false
  }
}

function handleAuthInvalid() {
  const id = monitorId.value

  if (id) clearMonitorToken(id)

  station.value = null
  items.value = []
  tokenInput.value = ''

  pairingRequired.value = true
  loading.value = false

  errorMessage.value =
    'Dein Monitor-Token ist ungültig oder wurde deaktiviert. Bitte verbinde den Monitor erneut.'
}

function disconnectMonitor() {
  const id = monitorId.value

  if (!id) return

  if (!confirm('Möchtest du diesen Monitor wirklich trennen?')) return

  clearMonitorToken(id)

  station.value = null
  items.value = []
  tokenInput.value = ''

  pairingRequired.value = true
  errorMessage.value = ''
  actionError.value = ''
}

async function startItem(item: StationOrderItem) {
  if (!station.value || processingItems.value.includes(item.id)) return

  processingItems.value.push(item.id)
  actionError.value = ''

  try {
    await startStationItem(station.value.id, item.id)
    await loadOrders()
  } catch {
    actionError.value =
      `Bestellposition ${item.id} konnte nicht gestartet werden.`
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
    actionError.value =
      `Bestellposition ${item.id} konnte nicht abgeschlossen werden.`
  } finally {
    processingItems.value = processingItems.value.filter(
      (id) => id !== item.id,
    )
  }
}

function isProcessing(itemId: number) {
  return processingItems.value.includes(itemId)
}

onMounted(() => {
  window.addEventListener('monitor-auth-invalid', handleAuthInvalid)

  void initializeMonitor()

  refreshInterval = window.setInterval(() => {
    if (!loading.value && !refreshing.value && station.value) {
      void loadOrders()
    }
  }, 5000)
})

onUnmounted(() => {
  window.removeEventListener('monitor-auth-invalid', handleAuthInvalid)

  if (refreshInterval !== undefined) {
    window.clearInterval(refreshInterval)
  }
})
</script>

<template>
  <main class="min-h-full p-4 text-slate-100 sm:p-6">

    <!-- TOKEN-KOPPLUNG -->
    <div
      v-if="pairingRequired && !loading"
      class="flex min-h-[70vh] items-center justify-center"
    >
      <div
        class="w-full max-w-md rounded-3xl border border-[#29334d] bg-[#151d33] p-8 shadow-2xl"
      >
        <div
          class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-violet-500/10 text-violet-400"
        >
          <Monitor :size="32" />
        </div>

        <div class="mb-8 text-center">
          <p
            class="text-sm font-medium uppercase tracking-wider text-violet-400"
          >
            GastroFlow
          </p>

          <h1 class="mt-2 text-2xl font-bold text-white">
            Monitor verbinden
          </h1>

          <p class="mt-3 text-sm leading-6 text-slate-400">
            Monitor-ID: {{ monitorId }}. Gib den zugehörigen Monitor-Token ein.
          </p>
        </div>

        <form class="space-y-5" @submit.prevent="pairMonitor">
          <div>
            <label
              for="monitor-token"
              class="mb-2 block text-sm font-medium text-slate-300"
            >
              Monitor-Token
            </label>

            <div class="relative">
              <KeyRound
                :size="18"
                class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500"
              />

              <input
                id="monitor-token"
                v-model="tokenInput"
                type="password"
                autocomplete="off"
                placeholder="gfmon_..."
                class="w-full rounded-xl border border-[#35405c] bg-[#0b1020] py-3.5 pl-12 pr-4 text-sm text-white outline-none transition placeholder:text-slate-600 focus:border-violet-500"
                required
              />
            </div>
          </div>

          <div
            v-if="errorMessage"
            class="flex items-start gap-3 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-300"
          >
            <AlertCircle :size="18" class="mt-0.5 shrink-0" />
            <span>{{ errorMessage }}</span>
          </div>

          <button
            type="submit"
            :disabled="connecting || !tokenInput.trim()"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-violet-600 px-5 py-3.5 font-semibold text-white transition hover:bg-violet-500 disabled:cursor-not-allowed disabled:opacity-50"
          >
            <RefreshCw
              v-if="connecting"
              :size="18"
              class="animate-spin"
            />

            <Link v-else :size="18" />

            {{
              connecting
                ? 'Verbinde Monitor ...'
                : 'Monitor verbinden'
            }}
          </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-500">
          Der Token wird für diesen Monitor lokal im Browser gespeichert.
        </p>
      </div>
    </div>

    <!-- LADEZUSTAND -->
    <div
      v-else-if="loading"
      class="py-16 text-center text-slate-400"
    >
      Monitor wird geladen ...
    </div>

    <!-- VERBINDUNGSFEHLER -->
    <div
      v-else-if="!station"
      class="mx-auto mt-12 max-w-lg rounded-2xl border border-red-500/20 bg-red-500/10 p-6 text-center"
    >
      <AlertCircle :size="28" class="mx-auto mb-3 text-red-400" />

      <p class="text-sm text-red-300">
        {{ errorMessage }}
      </p>

      <button
        type="button"
        class="mt-5 rounded-xl bg-violet-600 px-5 py-3 text-sm font-semibold text-white hover:bg-violet-500"
        @click="initializeMonitor"
      >
        Erneut versuchen
      </button>

      <button
        v-if="monitorId && getStoredMonitorToken(monitorId)"
        type="button"
        class="ml-2 rounded-xl border border-[#35405c] px-5 py-3 text-sm text-slate-300 hover:text-white"
        @click="disconnectMonitor"
      >
        Neu verbinden
      </button>
    </div>

    <!-- BESTELLÜBERSICHT -->
    <template v-else>
      <header
        class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-[#29334d] pb-5"
      >
        <div>
          <p class="text-sm text-slate-400">
            Produktionsmonitor · {{ station.name }} · Monitor #{{ monitorId }}
          </p>

          <h1 class="mt-1 flex items-center gap-3 text-2xl font-bold text-white">
            <ChefHat
              v-if="station.code === 'kitchen'"
              class="text-orange-400"
            />

            <Utensils v-else class="text-violet-400" />

            {{ station.name }}
          </h1>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <button
            type="button"
            :disabled="refreshing || loading"
            class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white disabled:opacity-50"
            @click="loadOrders(true)"
          >
            <RefreshCw
              :size="17"
              :class="{ 'animate-spin': refreshing }"
            />

            Aktualisieren
          </button>

          <button
            type="button"
            class="rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-400 transition hover:border-red-400/50 hover:text-red-300"
            @click="disconnectMonitor"
          >
            Monitor trennen
          </button>
        </div>
      </header>

      <!-- FEHLER -->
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

      <!-- BESTELLUNGSSPALTEN -->
      <div class="grid w-full grid-cols-3 gap-3 sm:gap-5">

        <!-- NEU -->
        <section class="min-w-0">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="flex items-center gap-2 text-lg font-bold text-white">
              <span class="h-2.5 w-2.5 rounded-full bg-sky-400"></span>
              Neu
            </h2>

            <span
              class="rounded-lg bg-sky-500/10 px-3 py-1 text-sm font-bold text-sky-300"
            >
              {{ newItems.length }}
            </span>
          </div>

          <div class="space-y-3">
            <OrderItemCard
              v-for="item in newItems"
              :key="item.id"
              :item="item"
              variant="new"
              :processing="isProcessing(item.id)"
              @start="startItem"
            />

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
            <OrderItemCard
              v-for="item in preparingItems"
              :key="item.id"
              :item="item"
              variant="preparing"
              :processing="isProcessing(item.id)"
              @finish="finishItem"
            />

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
            <OrderItemCard
              v-for="item in readyItems"
              :key="item.id"
              :item="item"
              variant="ready"
            />

            <div
              v-if="readyItems.length === 0"
              class="rounded-2xl border border-dashed border-[#35405c] p-8 text-center text-sm text-slate-500"
            >
              Noch nichts fertig
            </div>
          </div>
        </section>

      </div>
    </template>
  </main>
</template>
