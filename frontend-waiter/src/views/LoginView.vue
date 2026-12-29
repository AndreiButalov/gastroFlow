<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { Utensils, Mail, Lock, Eye, EyeOff, LoaderCircle, } from '@lucide/vue'

const router = useRouter()
const authStore = useAuthStore()
const email = ref('')
const password = ref('')
const showPassword = ref(false)
const isLoading = ref(false)
const errorMessage = ref('')

async function handleLogin() {
  errorMessage.value = ''

  if (!email.value.trim() || !password.value) {
    errorMessage.value = 'Bitte E-Mail und Passwort eingeben.'
    return
  }

  isLoading.value = true

  try {
    await authStore.login({
      email: email.value.trim(),
      password: password.value,
    })

    await router.push('/tables')
  } catch (error: unknown) {
    console.error('Login error:', error)
    errorMessage.value =
      'Anmeldung fehlgeschlagen. Bitte Zugangsdaten prüfen.'
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <main class="relative flex h-screen min-h-0 items-center justify-center overflow-hidden bg-[#0b1020] px-4 py-4">
    <div class="pointer-events-none absolute -left-40 -top-40 h-96 w-96 rounded-full bg-violet-600/10 blur-[120px]"></div>
    <div class="pointer-events-none absolute -bottom-40 -right-40 h-96 w-96 rounded-full bg-blue-600/10 blur-[120px]"></div>
    <div class="relative z-10 w-full max-w-md pt-10">
      <div class="mb-9 text-center">
        <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-3xl border border-violet-400/20 bg-gradient-to-br from-[#25264b] to-[#171d35] text-violet-300 shadow-xl shadow-violet-950/30">
          <Utensils :size="34" />
        </div>
        <h1 class="text-4xl font-bold tracking-tight text-white">Gastro<span class="text-violet-400">Flow</span></h1>
        <p class="mt-3 text-sm tracking-wide text-slate-400">Restaurant Management System</p>
      </div>
      <div class="rounded-3xl border border-[#29334d] bg-[#151d33]/95 p-8 shadow-2xl shadow-black/30 sm:p-9">
        <div class="mb-8">
          <h2 class="text-2xl font-semibold text-white">Willkommen zurück</h2>
          <p class="mt-2 text-sm text-slate-400">Melde dich mit deinen Mitarbeiterdaten an.</p>
        </div>
        <form class="space-y-6" @submit.prevent="handleLogin">
          <div>
            <label
              for="email"
              class="mb-2 block text-sm font-medium text-slate-300"
            >
              E-Mail-Adresse
            </label>

            <div class="relative">
              <Mail
                :size="19"
                class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500"
              />

              <input
                id="email"
                v-model="email"
                type="email"
                autocomplete="username"
                placeholder="name@restaurant.de"
                required
                class="w-full rounded-xl border border-[#303b56] bg-[#0e162a] py-4 pl-12 pr-4 text-base text-white outline-none transition placeholder:text-slate-600 focus:border-violet-400 focus:ring-2 focus:ring-violet-500/20"
              />
            </div>
          </div>
          <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-300">Passwort</label>

            <div class="relative">
              <Lock
                :size="19"
                class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500"
              />

              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="Dein Passwort"
                required
                class="w-full rounded-xl border border-[#303b56] bg-[#0e162a] py-4 pl-12 pr-12 text-base text-white outline-none transition placeholder:text-slate-600 focus:border-violet-400 focus:ring-2 focus:ring-violet-500/20"
              />

              <button
                type="button"
                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 transition hover:text-violet-300"
                :aria-label="
                  showPassword ? 'Passwort verbergen' : 'Passwort anzeigen'
                "
                @click="showPassword = !showPassword"
              >
                <EyeOff v-if="showPassword" :size="19" />
                <Eye v-else :size="19" />
              </button>
            </div>
          </div>

          <div
            v-if="errorMessage"
            role="alert"
            class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300"
          >
            {{ errorMessage }}
          </div>

          <button
            type="submit"
            :disabled="isLoading"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#6856d9] to-[#8068ef] py-4 text-base font-semibold text-white shadow-lg shadow-violet-950/30 transition hover:from-[#7968ed] hover:to-[#927dff] disabled:cursor-not-allowed disabled:opacity-50"
          >
            <LoaderCircle
              v-if="isLoading"
              :size="20"
              class="animate-spin"
            />

            {{ isLoading ? 'Anmeldung läuft...' : 'Anmelden' }}
          </button>
        </form>
      </div>
      <p class="mt-7 text-center text-xs tracking-wide text-slate-600">GastroFlow · Waiter Terminal</p>
    </div>
  </main>
</template>
