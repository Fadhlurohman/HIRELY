<template>
  <div class="min-h-screen flex bg-slate-50 text-slate-900 font-sans">
    <!-- Desktop Sidebar -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-30 flex flex-col bg-slate-900 text-slate-200 transition-all duration-200 ease-in-out md:static',
        isSidebarOpen ? 'w-64 translate-x-0' : '-translate-x-full md:translate-x-0 md:w-20'
      ]"
    >
      <!-- Brand Logo -->
      <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800">
        <div class="flex items-center gap-3 overflow-hidden">
          <img src="/logo.png" alt="HIRELY Logo" class="w-8 h-8 min-w-8 object-contain rounded-lg bg-white p-0.5" />
          <span v-if="isSidebarOpen" class="text-base font-bold tracking-tight text-white whitespace-nowrap">
            HIRELY <span class="text-xs font-normal text-blue-400 uppercase tracking-widest ml-1">HR</span>
          </span>
        </div>
        <button
          @click="toggleSidebar"
          class="hidden md:flex p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
          title="Toggle Sidebar"
        >
          <ChevronLeft v-if="isSidebarOpen" class="w-4 h-4" />
          <ChevronRight v-else class="w-4 h-4" />
        </button>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
        <router-link
          v-for="item in navItems"
          :key="item.name"
          :to="item.to"
          @click="closeSidebarOnMobile"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors group',
            isActiveRoute(item.to)
              ? 'bg-blue-600 text-white'
              : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'
          ]"
          :title="item.title"
        >
          <component :is="item.icon" class="w-5 h-5 min-w-5" />
          <span v-if="isSidebarOpen" class="truncate">{{ item.title }}</span>
        </router-link>
      </nav>

      <!-- User / Logout Footer -->
      <div class="p-3 border-t border-slate-800">
        <div class="flex items-center gap-3 px-2 py-2">
          <div class="w-8 h-8 min-w-8 rounded-full bg-slate-700 flex items-center justify-center text-xs font-semibold text-white">
            HR
          </div>
          <div v-if="isSidebarOpen" class="flex-1 min-w-0">
            <p class="text-xs font-medium text-white truncate">{{ authStore.user?.name || 'Administrator' }}</p>
            <p class="text-[11px] text-slate-400 truncate">{{ authStore.user?.email || 'hr@hirely.local' }}</p>
          </div>
          <button
            v-if="isSidebarOpen"
            @click="handleLogout"
            class="p-1 rounded text-slate-400 hover:text-rose-400 transition"
            title="Keluar"
          >
            <LogOut class="w-4 h-4" />
          </button>
        </div>
        <router-link
          to="/"
          class="mt-2 w-full flex items-center gap-2 px-3 py-2 rounded-lg text-xs text-slate-400 hover:text-white hover:bg-slate-800 transition"
        >
          <ExternalLink class="w-4 h-4" />
          <span v-if="isSidebarOpen">Lihat Portal Karier</span>
        </router-link>
      </div>
    </aside>

    <!-- Mobile Backdrop -->
    <div
      v-if="isSidebarOpen"
      @click="isSidebarOpen = false"
      class="fixed inset-0 z-20 bg-slate-900/50 backdrop-blur-xs md:hidden"
    ></div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Top Bar -->
      <header class="h-16 border-b border-slate-200 bg-white flex items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-3">
          <button
            @click="isSidebarOpen = !isSidebarOpen"
            class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
          >
            <Menu class="w-5 h-5" />
          </button>
          <h1 class="text-lg font-semibold text-slate-900">Portal Rekrutmen</h1>
        </div>

        <div class="flex items-center gap-3">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
            Sistem Aktif
          </span>
        </div>
      </header>

      <!-- View Router -->
      <main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  LayoutDashboard,
  Briefcase,
  Users,
  Kanban,
  ChevronLeft,
  ChevronRight,
  ExternalLink,
  Menu,
  LogOut,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const isSidebarOpen = ref(true)

function toggleSidebar() {
  isSidebarOpen.value = !isSidebarOpen.value
}

function closeSidebarOnMobile() {
  if (window.innerWidth < 768) {
    isSidebarOpen.value = false
  }
}

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}

const navItems = [
  { title: 'Overview', to: '/hr/dashboard', icon: LayoutDashboard, name: 'hr.dashboard' },
  { title: 'Jobs', to: '/hr/jobs', icon: Briefcase, name: 'hr.jobs' },
  { title: 'Applicants', to: '/hr/applicants', icon: Users, name: 'hr.applicants' },
  { title: 'Pipeline', to: '/hr/pipeline', icon: Kanban, name: 'hr.pipeline' },
]

function isActiveRoute(path: string) {
  if (path === '/hr/dashboard') {
    return route.path === path
  }
  return route.path === path || route.path.startsWith(path + '/')
}
</script>
