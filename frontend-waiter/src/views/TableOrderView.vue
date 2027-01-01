<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowLeft,
  Minus,
  Plus,
  ShoppingCart,
  Send,
  RefreshCw,
  Search,
  Utensils,
  Trash2,
} from '@lucide/vue'

import api, {
  getTables,
  getTableOrders,
  type RestaurantTable,
  type RestaurantOrder,
} from '@/services/api'

interface Product {
  id: number
  name: string
  description: string | null
  price: string
  imagePath: string | null
  sortOrder: number
  category: {
    id: number
    name: string
  }
  station: {
    id: number | null
    name: string | null
    code: string | null
  }
}

interface Category {
  id: number
  name: string
  description: string | null
  sortOrder: number
}

interface CartItem {
  product: Product
  quantity: number
  note: string
}

interface ProductsResponse {
  success: boolean
  count: number
  products: Product[]
}

interface CategoriesResponse {
  success: boolean
  count: number
  categories: Category[]
}

const route = useRoute()
const router = useRouter()

const table = ref<RestaurantTable | null>(null)
const orders = ref<RestaurantOrder[]>([])
const products = ref<Product[]>([])
const categories = ref<Category[]>([])
const cart = ref<CartItem[]>([])

const loading = ref(true)
const sending = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const selectedCategoryId = ref<number | null>(null)
const searchQuery = ref('')

const tableNumber = computed(() => {
  const value = route.params.tableNumber
  return Array.isArray(value) ? (value[0] ?? '') : (value ?? '')
})

const filteredProducts = computed(() => {
  return products.value.filter((product) => {
    const matchesCategory =
      selectedCategoryId.value === null ||
      product.category.id === selectedCategoryId.value

    const matchesSearch = product.name
      .toLowerCase()
      .includes(searchQuery.value.toLowerCase())

    return matchesCategory && matchesSearch
  })
})

const cartTotal = computed(() => {
  return cart.value.reduce(
    (total, item) => total + Number(item.product.price) * item.quantity,
    0,
  )
})

const openOrderTotal = computed(() => {
  return orders.value.reduce((total, order) => {
    return (
      total +
      order.items.reduce(
        (itemTotal, item) =>
          itemTotal + Number(item.unitPrice) * item.quantity,
        0,
      )
    )
  }, 0)
})

function formatPrice(value: number | string): string {
  return new Intl.NumberFormat('de-DE', {
    style: 'currency',
    currency: 'EUR',
  }).format(Number(value))
}

function formatDate(value: string): string {
  return new Intl.DateTimeFormat('de-DE', {
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(value))
}

function statusLabel(status: string): string {
  const labels: Record<string, string> = {
    pending: 'Wartend',
    preparing: 'In Zubereitung',
    ready: 'Fertig',
    completed: 'Abgeschlossen',
    open: 'Offen',
  }

  return labels[status] ?? status
}

function statusClass(status: string): string {
  if (status === 'ready') {
    return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300'
  }

  if (status === 'preparing') {
    return 'border-amber-500/30 bg-amber-500/10 text-amber-300'
  }

  if (status === 'pending') {
    return 'border-slate-500/30 bg-slate-500/10 text-slate-300'
  }

  return 'border-violet-500/30 bg-violet-500/10 text-violet-300'
}

async function loadData() {
  loading.value = true
  errorMessage.value = ''

  try {
    const [tablesResponse, productsResponse, categoriesResponse] =
      await Promise.all([
        getTables(),
        api.get<ProductsResponse>('/products'),
        api.get<CategoriesResponse>('/categories'),
      ])

    const foundTable = tablesResponse.find(
      (item) => item.tableNumber === tableNumber.value,
    )

    if (!foundTable) {
      errorMessage.value = 'Der ausgewählte Tisch wurde nicht gefunden.'
      return
    }

    table.value = foundTable
    products.value = productsResponse.data.products
    categories.value = categoriesResponse.data.categories

    await loadOrders()
  } catch {
    errorMessage.value =
      'Die Daten konnten nicht geladen werden. Bitte versuche es erneut.'
  } finally {
    loading.value = false
  }
}

async function loadOrders() {
  const response = await getTableOrders(tableNumber.value)
  orders.value = response.orders
}

function addProduct(product: Product) {
  const existingItem = cart.value.find(
    (item) => item.product.id === product.id,
  )

  if (existingItem) {
    existingItem.quantity++
    return
  }

  cart.value.push({
    product,
    quantity: 1,
    note: '',
  })
}

function increaseQuantity(item: CartItem) {
  item.quantity++
}

function decreaseQuantity(item: CartItem) {
  if (item.quantity > 1) {
    item.quantity--
  } else {
    removeItem(item)
  }
}

function removeItem(item: CartItem) {
  cart.value = cart.value.filter(
    (cartItem) => cartItem.product.id !== item.product.id,
  )
}

async function sendOrder() {
  if (cart.value.length === 0 || sending.value) return

  sending.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    for (const item of cart.value) {
      await api.post(
        `/tables/${encodeURIComponent(tableNumber.value)}/add-items`,
        {
          productId: item.product.id,
          quantity: item.quantity,
          note: item.note.trim() || null,
        },
      )
    }

    cart.value = []
    await loadOrders()

    successMessage.value = 'Die Bestellung wurde erfolgreich übermittelt.'
  } catch {
    errorMessage.value =
      'Die Bestellung konnte nicht vollständig übermittelt werden. Bitte prüfe die offenen Bestellungen.'
    await loadOrders().catch(() => undefined)
  } finally {
    sending.value = false
  }
}

function goBack() {
  router.push({ name: 'tables' })
}

onMounted(loadData)
</script>

<template>
  <main class="min-h-screen w-full bg-[#0b1020] p-4 pb-10 text-slate-100 sm:p-6">

    <!-- HEADER -->
    <header class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-[#29334d] pb-5">
      <div class="flex items-center gap-4">
        <button
          type="button"
          class="flex h-11 w-11 items-center justify-center rounded-xl border border-[#35405c] bg-[#151d33] text-slate-300 transition hover:border-violet-400 hover:text-white"
          @click="goBack"
        >
          <ArrowLeft :size="20" />
        </button>

        <div>
          <h1 class="text-xl font-bold text-white">
            Gastro<span class="text-violet-400">Flow</span>
          </h1>
          <p class="text-xs text-slate-500">Bestellaufnahme</p>
        </div>
      </div>

      <div
        v-if="table"
        class="rounded-xl border border-violet-400/30 bg-violet-500/10 px-5 py-3"
      >
        <p class="text-[10px] font-bold uppercase tracking-wider text-violet-300">
          Aktueller Tisch
        </p>
        <p class="text-xl font-bold text-white">
          Tisch {{ table.tableNumber }}
          <span class="ml-1 text-xs font-normal text-slate-400">
            · {{ table.seats }} Plätze
          </span>
        </p>
      </div>
    </header>

    <!-- LOADING -->
    <div
      v-if="loading"
      class="rounded-2xl border border-[#29334d] bg-[#151d33] p-12 text-center text-slate-400"
    >
      Bestellübersicht wird geladen ...
    </div>

    <!-- ERROR -->
    <div
      v-else-if="errorMessage && !table"
      class="rounded-2xl border border-red-500/30 bg-red-500/10 p-8 text-center"
    >
      <p class="text-red-300">{{ errorMessage }}</p>

      <button
        type="button"
        class="mt-4 rounded-xl bg-violet-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-violet-500"
        @click="loadData"
      >
        Erneut versuchen
      </button>
    </div>

    <template v-else-if="table">

      <!-- MESSAGES -->
      <div
        v-if="successMessage"
        class="mb-5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-3 text-sm text-emerald-300"
      >
        {{ successMessage }}
      </div>

      <div
        v-if="errorMessage"
        class="mb-5 rounded-xl border border-red-500/30 bg-red-500/10 px-5 py-3 text-sm text-red-300"
      >
        {{ errorMessage }}
      </div>

      <!-- MAIN LAYOUT -->
      <div class="grid min-w-0 grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">

        <!-- PRODUCTS -->
        <section class="min-w-0">

          <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="text-xs font-bold uppercase tracking-[0.18em] text-violet-400">
                Speisekarte
              </p>
              <h2 class="mt-1 text-2xl font-bold text-white">
                Produkte auswählen
              </h2>
            </div>

            <button
              type="button"
              class="flex items-center gap-2 rounded-xl border border-[#35405c] bg-[#151d33] px-4 py-2.5 text-sm text-slate-300 transition hover:border-violet-400 hover:text-white"
              @click="loadData"
            >
              <RefreshCw :size="16" />
              Aktualisieren
            </button>
          </div>

          <!-- SEARCH -->
          <div class="relative mb-5">
            <Search
              :size="18"
              class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500"
            />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Produkt suchen ..."
              class="w-full rounded-xl border border-[#35405c] bg-[#151d33] py-3 pl-11 pr-4 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-violet-400"
            />
          </div>

          <!-- CATEGORIES -->
          <div class="mb-6 flex gap-2 overflow-x-auto pb-2">
            <button
              type="button"
              class="shrink-0 rounded-xl px-5 py-2.5 text-sm font-semibold transition"
              :class="
                selectedCategoryId === null
                  ? 'bg-violet-600 text-white'
                  : 'border border-[#35405c] bg-[#151d33] text-slate-400 hover:text-white'
              "
              @click="selectedCategoryId = null"
            >
              Alle
            </button>

            <button
              v-for="category in categories"
              :key="category.id"
              type="button"
              class="shrink-0 rounded-xl px-5 py-2.5 text-sm font-semibold transition"
              :class="
                selectedCategoryId === category.id
                  ? 'bg-violet-600 text-white'
                  : 'border border-[#35405c] bg-[#151d33] text-slate-400 hover:text-white'
              "
              @click="selectedCategoryId = category.id"
            >
              {{ category.name }}
            </button>
          </div>

          <!-- PRODUCT GRID -->
          <div
            v-if="filteredProducts.length > 0"
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 2xl:grid-cols-3"
          >
            <button
              v-for="product in filteredProducts"
              :key="product.id"
              type="button"
              class="group flex min-h-[130px] flex-col justify-between rounded-2xl border border-[#29334d] bg-[#151d33] p-5 text-left transition hover:border-violet-400/60 hover:bg-[#1b2540]"
              @click="addProduct(product)"
            >
              <div>
                <div class="flex items-start justify-between gap-3">
                  <h3 class="font-semibold text-white transition group-hover:text-violet-300">
                    {{ product.name }}
                  </h3>

                  <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-violet-500/10 text-violet-300">
                    <Plus :size="17" />
                  </span>
                </div>

                <p
                  v-if="product.description"
                  class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-500"
                >
                  {{ product.description }}
                </p>
              </div>

              <div class="mt-4 flex items-center justify-between gap-2">
                <span class="text-xs text-slate-500">
                  {{ product.category.name }}
                </span>

                <strong class="text-base text-emerald-300">
                  {{ formatPrice(product.price) }}
                </strong>
              </div>
            </button>
          </div>

          <div
            v-else
            class="rounded-2xl border border-[#29334d] bg-[#151d33] p-10 text-center text-sm text-slate-500"
          >
            Keine passenden Produkte gefunden.
          </div>

        </section>

        <!-- CART -->
        <aside class="min-w-0 rounded-2xl border border-[#29334d] bg-[#151d33] xl:sticky xl:top-5">

          <div class="flex items-center justify-between border-b border-[#29334d] p-5">
            <div class="flex items-center gap-3">
              <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-500/10 text-violet-300">
                <ShoppingCart :size="20" />
              </div>

              <div>
                <h2 class="font-bold text-white">Warenkorb</h2>
                <p class="text-xs text-slate-500">
                  Tisch {{ table.tableNumber }}
                </p>
              </div>
            </div>

            <span class="rounded-full bg-violet-500/15 px-3 py-1 text-xs font-bold text-violet-300">
              {{ cart.reduce((total, item) => total + item.quantity, 0) }}
            </span>
          </div>

          <!-- EMPTY CART -->
          <div
            v-if="cart.length === 0"
            class="px-5 py-10 text-center"
          >
            <ShoppingCart
              :size="34"
              class="mx-auto text-slate-600"
            />
            <p class="mt-4 font-medium text-slate-300">
              Warenkorb ist leer
            </p>
            <p class="mt-1 text-xs text-slate-500">
              Wähle Produkte aus der Speisekarte.
            </p>
          </div>

          <!-- CART ITEMS -->
          <div v-else class="max-h-[440px] space-y-4 overflow-y-auto p-5">
            <div
              v-for="item in cart"
              :key="item.product.id"
              class="border-b border-[#29334d] pb-4 last:border-0"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <h3 class="font-semibold text-white">
                    {{ item.product.name }}
                  </h3>
                  <p class="mt-1 text-sm text-emerald-300">
                    {{ formatPrice(item.product.price) }}
                  </p>
                </div>

                <button
                  type="button"
                  class="text-slate-500 transition hover:text-red-400"
                  title="Produkt entfernen"
                  @click="removeItem(item)"
                >
                  <Trash2 :size="17" />
                </button>
              </div>

              <div class="mt-3 flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#35405c] text-slate-300 hover:bg-[#26324d]"
                    @click="decreaseQuantity(item)"
                  >
                    <Minus :size="14" />
                  </button>

                  <span class="min-w-5 text-center text-sm font-bold text-white">
                    {{ item.quantity }}
                  </span>

                  <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#35405c] text-slate-300 hover:bg-[#26324d]"
                    @click="increaseQuantity(item)"
                  >
                    <Plus :size="14" />
                  </button>
                </div>

                <strong class="text-sm text-white">
                  {{ formatPrice(Number(item.product.price) * item.quantity) }}
                </strong>
              </div>

              <input
                v-model="item.note"
                type="text"
                placeholder="Anmerkung (optional)"
                class="mt-3 w-full rounded-lg border border-[#35405c] bg-[#0e1629] px-3 py-2 text-xs text-white outline-none placeholder:text-slate-600 focus:border-violet-400"
              />
            </div>
          </div>

          <!-- TOTAL AND SEND -->
          <div class="border-t border-[#29334d] p-5">
            <div class="mb-4 flex items-center justify-between">
              <span class="text-sm text-slate-400">Zwischensumme</span>
              <strong class="text-xl text-white">
                {{ formatPrice(cartTotal) }}
              </strong>
            </div>

            <button
              type="button"
              class="flex w-full items-center justify-center gap-2 rounded-xl bg-violet-600 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-violet-500 disabled:cursor-not-allowed disabled:opacity-40"
              :disabled="cart.length === 0 || sending"
              @click="sendOrder"
            >
              <Send :size="17" />
              {{ sending ? 'Wird übermittelt ...' : 'Bestellung senden' }}
            </button>
          </div>
        </aside>

      </div>

      <!-- EXISTING ORDERS -->
      <section class="mt-8 rounded-2xl border border-[#29334d] bg-[#151d33]">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#29334d] p-5">
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-violet-400">
              Bestellverlauf
            </p>
            <h2 class="mt-1 text-xl font-bold text-white">
              Offene Bestellungen
            </h2>
          </div>

          <div class="text-right">
            <p class="text-xs text-slate-500">Gesamtbetrag</p>
            <strong class="text-lg text-white">
              {{ formatPrice(openOrderTotal) }}
            </strong>
          </div>
        </div>

        <div
          v-if="orders.length === 0"
          class="p-8 text-center"
        >
          <Utensils :size="30" class="mx-auto text-slate-600" />
          <p class="mt-3 text-sm text-slate-400">
            Für diesen Tisch gibt es noch keine offenen Bestellungen.
          </p>
        </div>

        <div v-else class="space-y-5 p-5">
          <article
            v-for="order in orders"
            :key="order.id"
            class="rounded-xl border border-[#35405c] bg-[#10182b] p-4"
          >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="font-bold text-white">
                  Bestellung {{ order.orderNumber }}
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                  {{ formatDate(order.createdAt) }} Uhr
                </p>
              </div>

              <span
                class="rounded-full border px-3 py-1 text-xs font-semibold"
                :class="statusClass(order.status)"
              >
                {{ statusLabel(order.status) }}
              </span>
            </div>

            <div class="space-y-3">
              <div
                v-for="item in order.items"
                :key="item.id"
                class="flex flex-wrap items-center justify-between gap-3 border-t border-[#29334d] pt-3"
              >
                <div class="min-w-0">
                  <p class="text-sm font-medium text-white">
                    {{ item.quantity }} × {{ item.productName }}
                  </p>

                  <p class="mt-1 text-xs text-slate-500">
                    {{ item.station.name ?? 'Keine Station' }}
                    <span v-if="item.note"> · {{ item.note }}</span>
                  </p>
                </div>

                <div class="text-right">
                  <p class="text-sm font-semibold text-white">
                    {{ formatPrice(Number(item.unitPrice) * item.quantity) }}
                  </p>

                  <span
                    class="text-[11px]"
                    :class="
                      item.status === 'ready'
                        ? 'text-emerald-300'
                        : item.status === 'preparing'
                          ? 'text-amber-300'
                          : 'text-slate-500'
                    "
                  >
                    {{ statusLabel(item.status) }}
                  </span>
                </div>
              </div>
            </div>
          </article>
        </div>
      </section>
    </template>
  </main>
</template>
