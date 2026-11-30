<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Daftar Pelamar</h2>
        <p class="text-sm text-slate-500 mt-1">Pantau seluruh berkas lamaran yang masuk dan buka detail evaluasi.</p>
      </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col md:flex-row gap-3 items-center justify-between shadow-xs">
      <div class="relative w-full md:w-80">
        <input
          v-model="filters.search"
          @input="debouncedFetch"
          type="text"
          placeholder="Cari nama, email, atau telepon..."
          class="w-full px-3.5 py-2 pl-9 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
        />
        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
      </div>

      <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
        <select
          v-model="filters.status"
          @change="fetchApplications(1)"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20"
        >
          <option value="">Semua Tahapan</option>
          <option value="applied">Applied</option>
          <option value="screening">Screening</option>
          <option value="interview">Interview</option>
          <option value="hired">Hired</option>
          <option value="rejected">Rejected</option>
        </select>

        <select
          v-model="filters.job_id"
          @change="fetchApplications(1)"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20"
        >
          <option value="">Semua Posisi Pekerjaan</option>
          <option v-for="job in jobOptions" :key="job.id" :value="job.id">
            {{ job.title }}
          </option>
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

    <!-- Table Container -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
      <!-- Loading State -->
      <div v-if="isLoading" class="p-12 text-center text-sm text-slate-500">
        <Loader2 class="w-6 h-6 animate-spin mx-auto text-blue-600 mb-2" />
        Memuat daftar kandidat...
      </div>

      <!-- Empty State -->
      <div v-else-if="applications.length === 0" class="p-12 text-center">
        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mx-auto mb-3">
          <Users class="w-6 h-6" />
        </div>
        <h4 class="text-sm font-semibold text-slate-900">Belum Ada Pelamar</h4>
        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
          Lamaran yang dikirim melalui Career Page akan otomatis terdaftar di sini.
        </p>
      </div>

      <!-- Table View -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 text-xs uppercase tracking-wider font-semibold">
              <th class="py-3 px-4">Kandidat</th>
              <th class="py-3 px-4">Posisi yang Dilamar</th>
              <th class="py-3 px-4">Tanggal Masuk</th>
              <th class="py-3 px-4">Tahapan Seleksi</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-slate-700">
            <tr v-for="app in applications" :key="app.id" class="hover:bg-slate-50/50 transition">
              <td class="py-3.5 px-4">
                <router-link :to="`/hr/applicants/${app.id}`" class="font-semibold text-slate-900 hover:text-blue-600 transition">
                  {{ app.applicant.full_name }}
                </router-link>
                <div class="text-xs text-slate-400 flex items-center gap-2 mt-0.5">
                  <span>{{ app.applicant.email }}</span>
                  <span v-if="app.applicant.phone">&bull; {{ app.applicant.phone }}</span>
                </div>
              </td>
              <td class="py-3.5 px-4 text-xs">
                <div class="font-medium text-slate-900">{{ app.job.title }}</div>
                <div class="text-slate-400">{{ app.job.department || 'Umum' }}</div>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-500">
                {{ formatDate(app.applied_at) }}
              </td>
              <td class="py-3.5 px-4">
                <span :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold capitalize border', statusBadgeClass(app.status)]">
                  <span :class="['w-1.5 h-1.5 rounded-full', statusDotClass(app.status)]"></span>
                  {{ app.status }}
                </span>
              </td>
              <td class="py-3.5 px-4 text-right">
                <router-link
                  :to="`/hr/applicants/${app.id}`"
                  class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 transition"
                >
                  <Eye class="w-3.5 h-3.5" />
                  Buka Detail
                </router-link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div v-if="pagination.total > 0" class="border-t border-slate-200 px-4 py-3 flex items-center justify-between text-xs text-slate-500">
        <div>
          Menampilkan <span class="font-medium text-slate-700">{{ pagination.from }}</span> - <span class="font-medium text-slate-700">{{ pagination.to }}</span> dari <span class="font-medium text-slate-700">{{ pagination.total }}</span> pelamar
        </div>
        <div class="flex gap-1">
          <button
            :disabled="pagination.current_page <= 1"
            @click="fetchApplications(pagination.current_page - 1)"
            class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed"
          >
            Sebelumnya
          </button>
          <button
            :disabled="pagination.current_page >= pagination.last_page"
            @click="fetchApplications(pagination.current_page + 1)"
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
import { Search, Users, Eye, Loader2 } from 'lucide-vue-next'
import { applicantService, type ApplicationItem } from '@/services/applicantService'
import { jobService, type JobOpening } from '@/services/jobService'

const applications = ref<ApplicationItem[]>([])
const jobOptions = ref<JobOpening[]>([])
const isLoading = ref(true)

const filters = reactive({
  search: '',
  status: '',
  job_id: '' as string | number,
})

const pagination = reactive({
  current_page: 1,
  last_page: 1,
  total: 0,
  from: 0,
  to: 0,
})

const hasActiveFilters = computed(() => {
  return !!filters.search || !!filters.status || !!filters.job_id
})

function resetFilters() {
  filters.search = ''
  filters.status = ''
  filters.job_id = ''
  fetchApplications(1)
}

let debounceTimer: any = null
function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    fetchApplications(1)
  }, 300)
}

async function fetchApplications(page = 1) {
  isLoading.value = true
  try {
    const data = await applicantService.getApplications({
      page,
      search: filters.search || undefined,
      status: filters.status || undefined,
      job_id: filters.job_id ? Number(filters.job_id) : undefined,
    })
    applications.value = data.data
    pagination.current_page = data.current_page
    pagination.last_page = data.last_page
    pagination.total = data.total
    pagination.from = data.from || 0
    pagination.to = data.to || 0
  } catch (err) {
    console.error('Failed to load applications', err)
  } finally {
    isLoading.value = false
  }
}

async function loadJobOptions() {
  try {
    const data = await jobService.getJobs({ per_page: 50 })
    jobOptions.value = data.data
  } catch (err) {
    console.error('Failed to load job options', err)
  }
}

function formatDate(dateStr: string) {
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
}

function statusBadgeClass(status: string) {
  switch (status) {
    case 'applied':
      return 'bg-slate-100 text-slate-700 border-slate-200'
    case 'screening':
      return 'bg-amber-50 text-amber-700 border-amber-200'
    case 'interview':
      return 'bg-indigo-50 text-indigo-700 border-indigo-200'
    case 'hired':
      return 'bg-emerald-50 text-emerald-700 border-emerald-200'
    case 'rejected':
      return 'bg-rose-50 text-rose-700 border-rose-200'
    default:
      return 'bg-slate-100 text-slate-700 border-slate-200'
  }
}

function statusDotClass(status: string) {
  switch (status) {
    case 'applied':
      return 'bg-slate-400'
    case 'screening':
      return 'bg-amber-500'
    case 'interview':
      return 'bg-indigo-500'
    case 'hired':
      return 'bg-emerald-500'
    case 'rejected':
      return 'bg-rose-500'
    default:
      return 'bg-slate-400'
  }
}

onMounted(() => {
  fetchApplications()
  loadJobOptions()
})
</script>
