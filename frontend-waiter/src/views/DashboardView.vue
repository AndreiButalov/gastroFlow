<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Armchair, CheckCircle2, Clock, ClipboardList, RefreshCw, Users, Utensils, } from '@lucide/vue'
import { getTables, getTableOrders, type RestaurantOrder, type RestaurantTable, } from '@/services/api'

interface DashboardOrder extends RestaurantOrder {
  tableNumber: string
}

const tables = ref<RestaurantTable[]>([])
const orders = ref<DashboardOrder[]>([])
const loading = ref(true)
const errorMessage = ref('')
let refreshInterval: number | undefined

const occupiedTables = computed(() =>
  tables.value.filter((table) =>
    orders.value.some((order) => order.tableNumber === table.tableNumber),
  ).length,
)

const freeTables = computed(() => tables.value.length - occupiedTables.value)

const recentOrders = computed(() =>
  [...orders.value]
    .sort(
      (a, b) =>
        new Date(b.createdAt).getTime() - new Date(a.createdAt).getTime(),
    )
    .slice(0, 5),
)

async function loadDashboard() {
  loading.value = true
  errorMessage.value = ''

  try {
    const restaurantTables = await getTables()
    tables.value = restaurantTables

    const orderResponses = await Promise.all(
      restaurantTables.map(async (table) => {
        try {
          const response = await getTableOrders(table.tableNumber)

          return response.orders.map((order) => ({
            ...order,
            tableNumber: table.tableNumber,
          }))
        } catch {
          return []
        }
      }),
    )

    orders.value = orderResponses.flat()
  } catch {
    errorMessage.value = 'Das Dashboard konnte nicht geladen werden.'
  } finally {
    loading.value = false
  }
}

function formatDate(value: string): string {
  return new Intl.DateTimeFormat('de-DE', {
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(value))
}

function formatPrice(value: string): string {
  return new Intl.NumberFormat('de-DE', {
    style: 'currency',
    currency: 'EUR',
  }).format(Number(value))
}

function orderTotal(order: DashboardOrder): number {
  return order.items.reduce(
    (total, item) => total + Number(item.unitPrice) * item.quantity,
    0,
  )
}

onMounted(() => {
  void loadDashboard()

  refreshInterval = window.setInterval(() => {
    if (!loading.value) {
      void loadDashboard()
    }
  }, 10000)
})

onUnmounted(() => {
  if (refreshInterval !== undefined) {
    window.clearInterval(refreshInterval)
  }
})
</script>

<template>
  <div class="min-h-full w-full bg-[#0b1020] p-5 pb-10 text-slate-100 sm:p-8">
    <!-- PAGE HEADER -->
    <section class="mb-8 flex flex-wrap items-center justify-between gap-4">
      <div>
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-violet-400">
          Servicebereich
        </p>

        <h1 class="mt-2 text-3xl font-bold text-white">
          Dashboard
        </h1>

        <p class="mt-2 text-sm text-slate-400">
          Willkommen! Hier findest du die aktuelle Übersicht deines Gastraums.
        </p>
      </div>

      <button
        type="button"
        class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white disabled:opacity-50"
        :disabled="loading"
        @click="loadDashboard"
      >
        <RefreshCw :size="17" />
        Aktualisieren
      </button>
    </section>

    <!-- LOADING -->
    <div
      v-if="loading"
      class="rounded-2xl border border-[#29334d] bg-[#151d33] p-10 text-center text-slate-400"
    >
      Dashboard wird geladen ...
    </div>

    <!-- ERROR -->
    <div
      v-else-if="errorMessage"
      class="rounded-2xl border border-red-500/30 bg-red-500/10 p-6 text-center"
    >
      <p class="text-red-300">{{ errorMessage }}</p>

      <button
        type="button"
        class="mt-4 rounded-xl bg-violet-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-violet-500"
        @click="loadDashboard"
      >
        Erneut versuchen
      </button>
    </div>

    <template v-else>
      <!-- STATISTICS -->
      <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <!-- ALL TABLES -->
        <div class="rounded-2xl border border-[#29334d] bg-[#151d33] p-5">
          <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Aktive Tische</p>
            <div class="rounded-xl bg-violet-500/10 p-3 text-violet-400">
              <Armchair :size="21" />
            </div>
          </div>

          <p class="mt-5 text-3xl font-bold text-white">
            {{ tables.length }}
          </p>

          <p class="mt-1 text-xs text-slate-500">
            Im Gastraum eingerichtet
          </p>
        </div>

        <!-- FREE TABLES -->
        <div class="rounded-2xl border border-[#29334d] bg-[#151d33] p-5">
          <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Freie Tische</p>
            <div class="rounded-xl bg-emerald-500/10 p-3 text-emerald-400">
              <CheckCircle2 :size="21" />
            </div>
          </div>

          <p class="mt-5 text-3xl font-bold text-emerald-400">
            {{ freeTables }}
          </p>

          <p class="mt-1 text-xs text-slate-500">
            Aktuell verfügbar
          </p>
        </div>

        <!-- OCCUPIED TABLES -->
        <div class="rounded-2xl border border-[#29334d] bg-[#151d33] p-5">
          <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Belegte Tische</p>
            <div class="rounded-xl bg-amber-500/10 p-3 text-amber-400">
              <Users :size="21" />
            </div>
          </div>

          <p class="mt-5 text-3xl font-bold text-amber-400">
            {{ occupiedTables }}
          </p>

          <p class="mt-1 text-xs text-slate-500">
            Mit offenen Bestellungen
          </p>
        </div>

        <!-- OPEN ORDERS -->
        <div class="rounded-2xl border border-[#29334d] bg-[#151d33] p-5">
          <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Offene Bestellungen</p>
            <div class="rounded-xl bg-blue-500/10 p-3 text-blue-400">
              <ClipboardList :size="21" />
            </div>
          </div>

          <p class="mt-5 text-3xl font-bold text-blue-400">
            {{ orders.length }}
          </p>

          <p class="mt-1 text-xs text-slate-500">
            Aktuell in Bearbeitung
          </p>
        </div>
      </section>

      <!-- LOWER CONTENT -->
      <section class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <!-- RECENT ORDERS -->
        <div class="overflow-hidden rounded-2xl border border-[#29334d] bg-[#151d33] xl:col-span-2">
          <div class="flex items-center justify-between border-b border-[#29334d] px-5 py-5">
            <div>
              <h2 class="font-semibold text-white">
                Letzte Bestellungen
              </h2>
              <p class="mt-1 text-xs text-slate-500">
                Die neuesten offenen Bestellungen
              </p>
            </div>

            <ClipboardList :size="21" class="text-violet-400" />
          </div>

          <div v-if="recentOrders.length === 0" class="px-5 py-12 text-center">
            <Utensils :size="32" class="mx-auto text-slate-600" />

            <p class="mt-3 text-sm font-medium text-slate-300">
              Keine offenen Bestellungen
            </p>

            <p class="mt-1 text-xs text-slate-500">
              Neue Bestellungen erscheinen hier.
            </p>
          </div>

          <div v-else class="divide-y divide-[#29334d]">
            <div
              v-for="order in recentOrders"
              :key="order.id"
              class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 transition hover:bg-[#1b2740]"
            >
              <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-500/10 text-violet-400">
                  <Utensils :size="19" />
                </div>

                <div>
                  <p class="text-sm font-semibold text-white">
                    Bestellung {{ order.orderNumber }}
                  </p>

                  <p class="mt-1 text-xs text-slate-500">
                    Tisch {{ order.tableNumber }} · {{ order.items.length }} Positionen
                  </p>
                </div>
              </div>

              <div class="text-right">
                <p class="text-sm font-semibold text-white">
                  {{ formatPrice(orderTotal(order).toFixed(2)) }}
                </p>

                <p class="mt-1 flex items-center justify-end gap-1 text-xs text-slate-500">
                  <Clock :size="12" />
                  {{ formatDate(order.createdAt) }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- QUICK OVERVIEW -->
        <div class="rounded-2xl border border-[#29334d] bg-[#151d33] p-5">
          <h2 class="font-semibold text-white">
            Tischübersicht
          </h2>

          <p class="mt-1 text-xs text-slate-500">
            Aktuelle Auslastung
          </p>

          <div class="mt-6">
            <div class="mb-2 flex items-center justify-between text-sm">
              <span class="text-slate-400">Belegung</span>
              <span class="font-semibold text-white">
                {{ tables.length > 0
                  ? Math.round((occupiedTables / tables.length) * 100)
                  : 0 }} %
              </span>
            </div>

            <div class="h-3 overflow-hidden rounded-full bg-[#29334d]">
              <div
                class="h-full rounded-full bg-gradient-to-r from-violet-600 to-violet-400 transition-all duration-500"
                :style="{
                  width: `${tables.length > 0 ? (occupiedTables / tables.length) * 100 : 0}%`,
                }"
              ></div>
            </div>
          </div>

          <div class="mt-7 space-y-4">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                <span class="text-sm text-slate-400">Frei</span>
              </div>

              <span class="font-semibold text-white">{{ freeTables }}</span>
            </div>

            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                <span class="text-sm text-slate-400">Belegt</span>
              </div>

              <span class="font-semibold text-white">{{ occupiedTables }}</span>
            </div>
          </div>

          <div class="mt-8 rounded-xl border border-violet-500/20 bg-violet-500/5 p-4">
            <div class="flex items-center gap-2 text-violet-300">
              <Utensils :size="17" />
              <span class="text-sm font-semibold">Servicebereich</span>
            </div>

            <p class="mt-2 text-xs leading-relaxed text-slate-400">
              Wähle einen Tisch in der Tischübersicht, um eine Bestellung aufzunehmen oder bestehende Bestellungen zu bearbeiten.
            </p>
          </div>
        </div>
      </section>
    </template>
  </div>
</template>