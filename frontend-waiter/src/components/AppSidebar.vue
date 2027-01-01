<script setup lang="ts">
import { PanelRightClose, PanelRightOpen, LayoutDashboard, Armchair, Ban, ShoppingBag, ConciergeBell, History, } from '@lucide/vue'

defineProps<{
  collapsed: boolean
}>()

const emit = defineEmits<{ toggle: [] }>()
</script>

<template>
  <aside
    class="fixed right-0 top-[76px] z-40 flex h-[calc(100vh-76px)] flex-col border-l border-[#29334d] bg-[#111a2e] transition-[width] duration-300"
    :class="collapsed ? 'w-[76px]' : 'w-[250px]'"
  >
    <!-- COLLAPSE BUTTON -->
    <div class="flex shrink-0 justify-center border-b border-[#29334d] p-3">
      <button
        type="button"
        class="flex h-10 w-full items-center justify-center gap-3 rounded-xl text-slate-400 transition hover:bg-[#202b45] hover:text-white"
        :title="collapsed ? 'Menü ausklappen' : 'Menü einklappen'"
        @click="emit('toggle')"
      >
        <PanelRightOpen v-if="collapsed" :size="19" />
        <PanelRightClose v-else :size="19" />
        <span v-if="!collapsed" class="text-sm">Menü einklappen</span>
      </button>
    </div>

    <!-- NAVIGATION -->
    <nav class="flex-1 space-y-2 overflow-y-auto p-3">
      <p
        v-if="!collapsed"
        class="mb-3 px-3 pt-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-500"
      >
        Service
      </p>

      <!-- DASHBOARD -->
      <RouterLink
        to="/dashboard"
        class="flex min-h-11 items-center gap-3 rounded-xl border border-transparent px-3 text-sm font-medium transition"
        active-class="!border-violet-400/20 !bg-violet-500/15 !text-violet-300"
        :class="$route.name === 'dashboard'
          ? ''
          : 'text-slate-400 hover:bg-[#202b45] hover:text-white'"
        :title="collapsed ? 'Dashboard' : undefined"
      >
        <LayoutDashboard :size="19" class="shrink-0" />
        <span v-if="!collapsed">Dashboard</span>
      </RouterLink>

      <!-- TABLES -->
      <RouterLink
        to="/tables"
        class="flex min-h-11 items-center gap-3 rounded-xl border border-transparent px-3 text-sm font-medium transition"
        active-class="!border-violet-400/20 !bg-violet-500/15 !text-violet-300"
        :class="$route.name === 'tables'
          ? ''
          : 'text-slate-400 hover:bg-[#202b45] hover:text-white'"
        :title="collapsed ? 'Tische' : undefined"
      >
        <Armchair :size="19" class="shrink-0" />
        <span v-if="!collapsed">Tische</span>
      </RouterLink>

      <!-- STORNO -->
      <div
        class="flex min-h-11 cursor-not-allowed items-center gap-3 rounded-xl px-3 text-sm text-slate-600"
        :title="collapsed ? 'Storno – demnächst' : undefined"
      >
        <Ban :size="19" class="shrink-0" />
        <span v-if="!collapsed" class="flex-1">Storno</span>
        <span v-if="!collapsed" class="text-[9px] uppercase tracking-wide">Später</span>
      </div>

      <!-- PICKUP -->
      <div
        class="flex min-h-11 cursor-not-allowed items-center gap-3 rounded-xl px-3 text-sm text-slate-600"
        :title="collapsed ? 'Abholung – demnächst' : undefined"
      >
        <ShoppingBag :size="19" class="shrink-0" />
        <span v-if="!collapsed" class="flex-1">Abholung</span>
        <span v-if="!collapsed" class="text-[9px] uppercase tracking-wide">Später</span>
      </div>

      <!-- SERVICE -->
      <div
        class="flex min-h-11 cursor-not-allowed items-center gap-3 rounded-xl px-3 text-sm text-slate-600"
        :title="collapsed ? 'Service – demnächst' : undefined"
      >
        <ConciergeBell :size="19" class="shrink-0" />
        <span v-if="!collapsed" class="flex-1">Service</span>
        <span v-if="!collapsed" class="text-[9px] uppercase tracking-wide">Später</span>
      </div>

      <!-- HISTORY -->
      <div
        class="flex min-h-11 cursor-not-allowed items-center gap-3 rounded-xl px-3 text-sm text-slate-600"
        :title="collapsed ? 'Verlauf – demnächst' : undefined"
      >
        <History :size="19" class="shrink-0" />
        <span v-if="!collapsed" class="flex-1">Verlauf</span>
        <span v-if="!collapsed" class="text-[9px] uppercase tracking-wide">Später</span>
      </div>
    </nav>

    <!-- FOOTER -->
    <div class="shrink-0 border-t border-[#29334d] p-3">
      <div
        class="flex items-center gap-3 rounded-xl bg-[#1a2540] p-3"
        :class="collapsed ? 'justify-center' : ''"
      >
        <div
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-violet-500/20 text-sm font-bold text-violet-300"
        >
          W
        </div>

        <div v-if="!collapsed" class="min-w-0">
          <p class="text-xs font-semibold text-slate-200">Service</p>
          <p class="text-[10px] text-slate-500">Mitarbeiterbereich</p>
        </div>
      </div>
    </div>
  </aside>
</template>