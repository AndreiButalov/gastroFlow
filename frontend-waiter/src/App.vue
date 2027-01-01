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
    const content = document.querySelector('.main-content')
    content?.scrollTo({ top: 0, behavior: 'instant' })
  },
)
</script>

<template>
  <div class="h-screen overflow-hidden bg-[#0b1020]">
    <AppNavbar v-if="showLayout" />

    <div >
      <AppSidebar
        v-if="showLayout"
        :collapsed="sidebarCollapsed"
        @toggle="sidebarCollapsed = !sidebarCollapsed"
      />

      <main
        class="main-content h-[calc(100vh-76px)] min-w-0 overflow-x-hidden overflow-y-auto transition-[margin-right] duration-300"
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