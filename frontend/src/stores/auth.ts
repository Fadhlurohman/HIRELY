import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export interface User {
  id: number
  name: string
  email: string
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('hirely_hr_token'))
  const user = ref<User | null>(
    localStorage.getItem('hirely_hr_user')
      ? JSON.parse(localStorage.getItem('hirely_hr_user')!)
      : null
  )
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  const isAuthenticated = computed(() => !!token.value)

  async function login(email: string, password: string) {
    isLoading.value = true
    error.value = null
    try {
      const response = await api.post('/login', { email, password })
      const data = response.data.data
      token.value = data.token
      user.value = data.user
      localStorage.setItem('hirely_hr_token', data.token)
      localStorage.setItem('hirely_hr_user', JSON.stringify(data.user))
      return true
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Gagal masuk. Periksa email dan kata sandi Anda.'
      return false
    } finally {
      isLoading.value = false
    }
  }

  async function fetchMe() {
    if (!token.value) return null
    try {
      const response = await api.get('/me')
      user.value = response.data.data
      localStorage.setItem('hirely_hr_user', JSON.stringify(response.data.data))
      return user.value
    } catch {
      logout()
      return null
    }
  }

  async function logout() {
    try {
      if (token.value) {
        await api.post('/logout')
      }
    } catch {
      // Ignore network failure on logout
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('hirely_hr_token')
      localStorage.removeItem('hirely_hr_user')
    }
  }

  return {
    token,
    user,
    isLoading,
    error,
    isAuthenticated,
    login,
    fetchMe,
    logout,
  }
})
