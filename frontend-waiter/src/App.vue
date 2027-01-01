<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppNavbar from '@/components/AppNavbar.vue'
import AppSidebar from '@/components/AppSidebar.vue'

const route = useRoute()

const sidebarCollapsed = ref(false)

const showLayout = computed(() => route.meta.requiresAuth === true)

watch(
  () => route.fullPath,
  () => {
    window.scrollTo({ top: 0, behavior: 'instant' })
  },
)
</script>

<template>
  <div class="min-h-screen bg-[#0b1020]">
    <AppNavbar v-if="showLayout" />

    <div class="min-h-[calc(100vh-76px)]">
      <AppSidebar
        v-if="showLayout"
        :collapsed="sidebarCollapsed"
        @toggle="sidebarCollapsed = !sidebarCollapsed"
      />

      <main
        class="min-h-[calc(100vh-76px)] min-w-0 transition-[margin-right] duration-300"
        :class="
          showLayout
            ? sidebarCollapsed
              ? 'mr-[76px]'
              : 'mr-[250px]'
            : ''
        "
      >
        <RouterView />
      </main>
    </div>
  </div>
</template>