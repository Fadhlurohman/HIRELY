<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Manajemen Lowongan</h2>
        <p class="text-sm text-slate-500 mt-1">Kelola publikasi posisi, kualifikasi, dan batas akhir lamaran.</p>
      </div>
      <router-link
        to="/hr/jobs/create"
        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition shadow-xs"
      >
        <Plus class="w-4 h-4" />
        Tambah Lowongan
      </router-link>
    </div>

    <!-- Filter & Search Bar -->
    <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col md:flex-row gap-3 items-center justify-between shadow-xs">
      <div class="relative w-full md:w-80">
        <input
          v-model="filters.search"
          @input="debouncedFetch"
          type="text"
          placeholder="Cari judul, departemen, lokasi..."
          class="w-full px-3.5 py-2 pl-9 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
        />
        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
      </div>

      <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
        <select
          v-model="filters.status"
          @change="fetchJobs(1)"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20"
        >
          <option value="">Semua Status</option>
          <option value="draft">Draft</option>
          <option value="published">Published</option>
          <option value="closed">Closed</option>
        </select>

        <select
          v-model="filters.department"
          @change="fetchJobs(1)"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20"
        >
          <option value="">Semua Departemen</option>
          <option value="Engineering">Engineering</option>
          <option value="Product Design">Product Design</option>
          <option value="Operations">Operations</option>
          <option value="Human Resources">Human Resources</option>
        </select>

        <button
          v-if="hasActiveFilters"
          @click="resetFilters"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"
        >
          Reset Filter
        </button>
      </div>
    </div>

    <!-- Feedback Banner / Error Notification -->
    <div v-if="feedbackMessage" :class="['p-3 rounded-lg text-xs font-medium flex items-center justify-between', feedbackSuccess ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200']">
      <span>{{ feedbackMessage }}</span>
      <button @click="feedbackMessage = ''" class="text-xs font-bold px-1.5">&times;</button>
    </div>

    <!-- Table Container -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
      <!-- Loading State -->
      <div v-if="isLoading" class="p-12 text-center text-sm text-slate-500">
        <Loader2 class="w-6 h-6 animate-spin mx-auto text-blue-600 mb-2" />
        Memuat data lowongan...
      </div>

      <!-- Empty State -->
      <div v-else-if="jobs.length === 0" class="p-12 text-center">
        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mx-auto mb-3">
          <Briefcase class="w-6 h-6" />
        </div>
        <h4 class="text-sm font-semibold text-slate-900">Tidak ada lowongan ditemukan</h4>
        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
          Coba sesuaikan kata kunci pencarian atau buat lowongan baru sekarang.
        </p>
      </div>

      <!-- Table View -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 text-xs uppercase tracking-wider font-semibold">
              <th class="py-3 px-4">Posisi & Departemen</th>
              <th class="py-3 px-4">Lokasi / Tipe</th>
              <th class="py-3 px-4">Pelamar</th>
              <th class="py-3 px-4">Batas Akhir</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-slate-700">
            <tr v-for="job in jobs" :key="job.id" class="hover:bg-slate-50/50 transition">
              <td class="py-3.5 px-4">
                <router-link :to="`/hr/jobs/${job.id}`" class="font-semibold text-slate-900 hover:text-blue-600 transition">
                  {{ job.title }}
                </router-link>
                <p class="text-xs text-slate-400">{{ job.department || 'Umum' }}</p>
              </td>
              <td class="py-3.5 px-4 text-xs">
                <div>{{ job.location || 'Semua Lokasi' }}</div>
                <div class="text-slate-400">{{ job.employment_type || '-' }}</div>
              </td>
              <td class="py-3.5 px-4 text-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium bg-slate-100 text-slate-800">
                  {{ job.applications_count || 0 }} kandidat
                </span>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-500">
                {{ formatDate(job.deadline) }}
              </td>
              <td class="py-3.5 px-4">
                <select
                  :value="job.status"
                  @change="handleStatusChange(job, ($event.target as HTMLSelectElement).value as any)"
                  class="text-xs font-medium px-2 py-1 rounded-md border border-slate-200 bg-white cursor-pointer focus:outline-none focus:ring-1 focus:ring-blue-500"
                  :class="statusBadgeClass(job.status)"
                >
                  <option value="draft">Draft</option>
                  <option value="published">Published</option>
                  <option value="closed">Closed</option>
                </select>
              </td>
              <td class="py-3.5 px-4 text-right">
                <div class="flex items-center justify-end gap-2">
                  <router-link
                    :to="`/hr/jobs/${job.id}`"
                    class="p-1.5 rounded-md text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition"
                    title="Detail"
                  >
                    <Eye class="w-4 h-4" />
                  </router-link>
                  <router-link
                    :to="`/hr/jobs/${job.id}/edit`"
                    class="p-1.5 rounded-md text-slate-500 hover:text-blue-600 hover:bg-slate-100 transition"
                    title="Edit"
                  >
                    <Edit2 class="w-4 h-4" />
                  </router-link>
                  <button
                    @click="confirmDelete(job)"
                    class="p-1.5 rounded-md text-slate-400 hover:text-rose-600 hover:bg-slate-100 transition"
                    title="Hapus"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div v-if="pagination.total > 0" class="border-t border-slate-200 px-4 py-3 flex items-center justify-between text-xs text-slate-500">
        <div>
          Menampilkan <span class="font-medium text-slate-700">{{ pagination.from }}</span> - <span class="font-medium text-slate-700">{{ pagination.to }}</span> dari <span class="font-medium text-slate-700">{{ pagination.total }}</span> lowongan
        </div>
        <div class="flex gap-1">
          <button
            :disabled="pagination.current_page <= 1"
            @click="fetchJobs(pagination.current_page - 1)"
            class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed"
          >
            Sebelumnya
          </button>
          <button
            :disabled="pagination.current_page >= pagination.last_page"
            @click="fetchJobs(pagination.current_page + 1)"
            class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { Plus, Search, Briefcase, Eye, Edit2, Trash2, Loader2 } from 'lucide-vue-next'
import { jobService, type JobOpening } from '@/services/jobService'

const jobs = ref<JobOpening[]>([])
const isLoading = ref(false)
const feedbackMessage = ref('')
const feedbackSuccess = ref(true)

const filters = reactive({
  search: '',
  status: '',
  department: '',
})

const pagination = reactive({
  current_page: 1,
  last_page: 1,
  total: 0,
  from: 0,
  to: 0,
})

const hasActiveFilters = computed(() => {
  return !!filters.search || !!filters.status || !!filters.department
})

function resetFilters() {
  filters.search = ''
  filters.status = ''
  filters.department = ''
  fetchJobs(1)
}

let debounceTimer: any = null
function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    fetchJobs(1)
  }, 300)
}

async function fetchJobs(page = 1) {
  isLoading.value = true
  try {
    const data = await jobService.getJobs({
      page,
      search: filters.search || undefined,
      status: filters.status || undefined,
      department: filters.department || undefined,
    })
    jobs.value = data.data
    pagination.current_page = data.current_page
    pagination.last_page = data.last_page
    pagination.total = data.total
    pagination.from = data.from || 0
    pagination.to = data.to || 0
  } catch (err: any) {
    feedbackSuccess.value = false
    feedbackMessage.value = 'Gagal memuat lowongan: ' + (err.response?.data?.message || err.message)
  } finally {
    isLoading.value = false
  }
}

async function handleStatusChange(job: JobOpening, newStatus: 'draft' | 'published' | 'closed') {
  try {
    await jobService.updateStatus(job.id, newStatus)
    job.status = newStatus
    feedbackSuccess.value = true
    feedbackMessage.value = `Status "${job.title}" diubah menjadi ${newStatus}.`
  } catch (err: any) {
    feedbackSuccess.value = false
    feedbackMessage.value = err.response?.data?.message || 'Gagal mengubah status.'
  }
}

async function confirmDelete(job: JobOpening) {
  if (!confirm(`Hapus lowongan "${job.title}"? Tindakan ini tidak dapat dibatalkan.`)) return
  try {
    await jobService.deleteJob(job.id)
    feedbackSuccess.value = true
    feedbackMessage.value = `Lowongan "${job.title}" berhasil dihapus.`
    fetchJobs(pagination.current_page)
  } catch (err: any) {
    feedbackSuccess.value = false
    feedbackMessage.value = err.response?.data?.message || 'Gagal menghapus lowongan.'
  }
}

function formatDate(dateStr: string | null) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
}

function statusBadgeClass(status: string) {
  switch (status) {
    case 'published':
      return 'text-emerald-700 bg-emerald-50 border-emerald-200'
    case 'closed':
      return 'text-rose-700 bg-rose-50 border-rose-200'
    default:
      return 'text-slate-600 bg-slate-100 border-slate-200'
  }
}

onMounted(() => {
  fetchJobs()
})
</script>
