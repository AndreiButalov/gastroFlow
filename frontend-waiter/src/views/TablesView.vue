
<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { LogOut, Utensils, RefreshCw } from '@lucide/vue'
import { useAuthStore } from '@/stores/auth'
import {
  getTables,
  getTableOrders,
  type RestaurantTable,
  type RestaurantOrder,
} from '@/services/api'

interface TableOverview extends RestaurantTable {
  orders: RestaurantOrder[]
  total: number
  loadingOrders: boolean
}

const authStore = useAuthStore()
const router = useRouter()

const tables = ref<TableOverview[]>([])
const loading = ref(true)
const errorMessage = ref('')
const selectedTableId = ref<number | null>(null)

const selectedTable = () =>
  tables.value.find((table) => table.id === selectedTableId.value) ?? null

async function loadTables() {
  loading.value = true
  errorMessage.value = ''

  try {
    const restaurantTables = await getTables()

    tables.value = restaurantTables.map((table) => ({
      ...table,
      orders: [],
      total: 0,
      loadingOrders: true,
    }))

    await Promise.all(
      tables.value.map(async (table) => {
        try {
          const response = await getTableOrders(table.tableNumber)

          table.orders = response.orders
          table.total = response.orders.reduce(
            (orderTotal, order) =>
              orderTotal +
              order.items.reduce(
                (itemTotal, item) =>
                  itemTotal + Number(item.unitPrice) * item.quantity,
                0,
              ),
            0,
          )
        } catch {
          table.orders = []
          table.total = 0
        } finally {
          table.loadingOrders = false
        }
      }),
    )

    if (
      selectedTableId.value !== null &&
      !tables.value.some((table) => table.id === selectedTableId.value)
    ) {
      selectedTableId.value = null
    }
  } catch {
    errorMessage.value = 'Die Tische konnten nicht geladen werden.'
  } finally {
    loading.value = false
  }
}

function selectTable(table: TableOverview) {
  if (!table.isActive || table.loadingOrders) return

  router.push({
    name: 'table-order',
    params: {
      tableNumber: table.tableNumber,
    },
  })
}

function handleLogout() {
  authStore.logout()
  router.push('/')
}

function formatPrice(value: number): string {
  return new Intl.NumberFormat('de-DE', {
    style: 'currency',
    currency: 'EUR',
  }).format(value)
}

onMounted(loadTables)
</script>

<template>
  <main class="min-h-screen w-full bg-[#0b1020] p-5 pb-12 text-slate-100 sm:p-8">

    <!-- HEADER -->
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-[#29334d] pb-6">
      <div class="flex items-center gap-3">
        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#25264b] text-violet-300">
          <Utensils :size="24" />
        </div>

        <div>
          <h1 class="text-2xl font-bold text-white">
            Gastro<span class="text-violet-400">Flow</span>
          </h1>
          <p class="text-sm text-slate-500">Tischübersicht</p>
        </div>
      </div>

      <div class="flex items-center gap-4">
        <span class="text-sm text-slate-300">
          {{ authStore.employee?.firstName }}
          {{ authStore.employee?.lastName }}
        </span>

        <button
          type="button"
          class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white"
          @click="handleLogout"
        >
          <LogOut :size="17" />
          Abmelden
        </button>
      </div>
    </header>

    <!-- PAGE HEADER -->
    <section class="mt-8 flex flex-col gap-5 pb-10">

      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-violet-400">
            Servicebereich
          </p>

          <h2 class="mt-2 text-3xl font-bold text-white">
            Gastraum
          </h2>

          <p class="mt-2 text-sm text-slate-400">
            Wähle einen Tisch direkt im Gastraum aus.
          </p>
        </div>

        <button
          type="button"
          class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-3 text-sm text-slate-300 transition hover:border-violet-400/50 hover:text-white disabled:opacity-50"
          :disabled="loading"
          @click="loadTables"
        >
          <RefreshCw :size="17" />
          Aktualisieren
        </button>
      </div>

      <!-- LEGEND -->
      <div class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-xl border border-[#29334d] bg-[#151d33] px-5 py-3 text-sm text-slate-400">
        <span class="flex items-center gap-2">
          <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
          Frei
        </span>

        <span class="flex items-center gap-2">
          <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
          Belegt
        </span>

        <span class="flex items-center gap-2">
          <span class="h-2.5 w-2.5 rounded-full bg-[#8b7180]"></span>
          Inaktiv
        </span>
      </div>

      <!-- LOADING -->
      <div
        v-if="loading"
        class="rounded-2xl border border-[#29334d] bg-[#151d33] p-10 text-center text-slate-400"
      >
        Gastraum wird geladen ...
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
          @click="loadTables"
        >
          Erneut versuchen
        </button>
      </div>

      <!-- EMPTY -->
      <div
        v-else-if="tables.length === 0"
        class="rounded-2xl border border-[#29334d] bg-[#151d33] p-10 text-center"
      >
        <Utensils class="mx-auto text-slate-500" :size="36" />

        <h3 class="mt-4 font-semibold text-white">
          Keine Tische vorhanden
        </h3>

        <p class="mt-2 text-sm text-slate-400">
          Aktuell sind keine aktiven Tische eingerichtet.
        </p>
      </div>

      <!-- FLOORPLAN -->
      <div
        v-else
        class="min-w-0 rounded-2xl border border-[#29334d] bg-[#151d33] p-3 sm:p-5"
      >
        <div class="mb-2 flex justify-center">
          <span class="rounded-full border border-[#35405a] bg-[#202a42] px-3 py-1 text-[9px] font-bold tracking-[2px] text-[#8994ab]">
            GASTRAUM
          </span>
        </div>

        <!-- HORIZONTAL SCROLL -->
        <div class="w-full max-w-full overflow-x-auto overflow-y-hidden pb-3">
          <div
            class="relative h-[510px] min-h-[510px] min-w-[680px] rounded-xl border-2 border-[#394663]"
            style="background-color:#111a2e;background-image:linear-gradient(rgba(128,104,239,.055) 1px,transparent 1px),linear-gradient(90deg,rgba(128,104,239,.055) 1px,transparent 1px);background-size:30px 30px;box-shadow:inset 0 0 35px rgba(0,0,0,.18)"
          >
            <div class="pointer-events-none absolute inset-3 rounded-lg border border-dashed border-white/10"></div>

            <button
              v-for="table in tables"
              :key="table.id"
              type="button"
              class="absolute z-[2] flex h-[88px] w-[88px] flex-col items-center justify-center rounded-xl border-2 shadow-lg transition duration-150 focus:outline-none focus:ring-2 focus:ring-violet-400 focus:ring-offset-2 focus:ring-offset-[#111a2e] disabled:cursor-not-allowed"
              :class="[
                !table.isActive
                  ? 'border-[#66505b] bg-gradient-to-br from-[#49313d] to-[#332630] text-[#f3c7d0] opacity-60'
                  : table.orders.length > 0
                    ? 'border-amber-400 bg-gradient-to-br from-[#62451f] to-[#493316] text-amber-100 hover:border-amber-300'
                    : 'border-[#3b8c70] bg-gradient-to-br from-[#1d493f] to-[#17372f] text-emerald-100 hover:border-emerald-300',
                selectedTableId === table.id
                  ? 'z-10 ring-2 ring-violet-400 ring-offset-2 ring-offset-[#111a2e]'
                  : '',
              ]"
              :style="{
                left: `${table.positionX}%`,
                top: `${table.positionY}%`,
              }"
              :disabled="!table.isActive || table.loadingOrders"
              :title="`Tisch ${table.tableNumber} – ${table.seats} Sitzplätze`"
              @click="selectTable(table)"
            >
              <span class="mb-1 text-[17px] opacity-80">▦</span>

              <strong class="text-base font-bold">
                {{ table.tableNumber }}
              </strong>

              <small class="mt-1 text-[10px] opacity-75">
                {{ table.seats }} Plätze
              </small>
            </button>
          </div>
        </div>
        <!-- FLOORPLAN FOOTER -->
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-[#35405c] pt-4">
          <p class="text-sm text-slate-400">
            {{ tables.length }} Tische im Gastraum
          </p>

          <p class="text-xs text-slate-500">
            Tischpositionen werden in der Administration verwaltet.
          </p>
        </div>
      </div>
    </section>
  </main>
</template>
