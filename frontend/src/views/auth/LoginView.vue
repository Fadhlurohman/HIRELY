<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-50 px-4 py-12">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-8 shadow-xs space-y-6">
      <div class="text-center space-y-2">
        <img src="/logo.png" alt="HIRELY Logo" class="w-12 h-12 mx-auto object-contain rounded-xl" />
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke HIRELY HR</h2>
        <p class="text-xs text-slate-500">Portal internal pengelolaan rekrutmen dan kandidat</p>
      </div>

      <!-- Error Alert -->
      <div v-if="authStore.error" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
        {{ authStore.error }}
      </div>

      <form class="space-y-4" @submit.prevent="handleLogin">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Email HR</label>
          <input
            v-model="email"
            type="email"
            required
            placeholder="admin@hirely.local"
            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
          <input
            v-model="password"
            type="password"
            required
            placeholder="••••••••"
            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          />
        </div>

        <button
          type="submit"
          :disabled="authStore.isLoading"
          class="w-full py-2.5 px-4 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition shadow-xs flex items-center justify-center gap-2 disabled:opacity-50"
        >
          <Loader2 v-if="authStore.isLoading" class="w-4 h-4 animate-spin" />
          <span>{{ authStore.isLoading ? 'Memverifikasi...' : 'Masuk ke Dashboard' }}</span>
        </button>
      </form>

      <!-- Demo Credentials Helper -->
      <button
        type="button"
        @click="fillDemoCredentials"
        class="w-full py-2 px-3 rounded-lg border border-dashed border-slate-300 text-xs text-slate-500 hover:border-blue-400 hover:text-blue-600 hover:bg-blue-50 transition text-center"
      >
        🔑 Klik untuk isi otomatis akun demo
      </button>

      <div class="text-center">
        <router-link to="/" class="text-xs text-slate-500 hover:text-slate-800 transition">
          &larr; Kembali ke Portal Karier
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { Loader2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')

function fillDemoCredentials() {
  email.value = 'admin@hirely.local'
  password.value = 'password123'
}

async function handleLogin() {
  const success = await authStore.login(email.value, password.value)
  if (success) {
    const redirect = (route.query.redirect as string) || '/hr/dashboard'
    router.push(redirect)
  }
}
</script>
