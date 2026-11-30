<template>
  <div class="space-y-8">
    <!-- Hero Section -->
    <div class="rounded-2xl border border-slate-200 bg-white p-8 sm:p-12 shadow-xs relative overflow-hidden">
      <div class="max-w-3xl space-y-4">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-100">
          HIRELY Careers
        </span>
        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-tight">
          Temukan peran terbaik Anda dan berkembang bersama kami
        </h1>
        <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
          Kami mengundang talenta berdedikasi untuk membangun solusi teknologi rekrutmen masa depan. Temukan posisi yang selaras dengan aspirasi Anda di bawah ini.
        </p>
      </div>
    </div>

    <!-- Job Filter & Search -->
    <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col md:flex-row gap-3 items-center justify-between shadow-xs">
      <div class="relative w-full md:w-96">
        <input
          v-model="filters.search"
          @input="debouncedFetch"
          type="text"
          placeholder="Cari posisi pekerjaan atau keahlian..."
          class="w-full px-3.5 py-2.5 pl-9 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
        />
        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-3.5" />
      </div>

      <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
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

        <select
          v-model="filters.employment_type"
          @change="fetchJobs(1)"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20"
        >
          <option value="">Tipe Pekerjaan</option>
          <option value="Full-time">Full-time</option>
          <option value="Part-time">Part-time</option>
          <option value="Contract">Contract</option>
          <option value="Internship">Internship</option>
        </select>

        <button
          v-if="hasActiveFilters"
          @click="resetFilters"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Job Cards Grid -->
    <div>
      <div v-if="isLoading" class="p-16 text-center text-sm text-slate-500">
        <Loader2 class="w-7 h-7 animate-spin mx-auto text-blue-600 mb-3" />
        Memuat lowongan tersedia...
      </div>

      <div v-else-if="jobs.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-white p-12 text-center">
        <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
          <Briefcase class="w-6 h-6" />
        </div>
        <h3 class="text-base font-semibold text-slate-900">Belum Ada Lowongan yang Sesuai</h3>
        <p class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">
          Tidak ada lowongan yang sesuai dengan kriteria filter pencarian Anda saat ini.
        </p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div
          v-for="job in jobs"
          :key="job.id"
          class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between hover:border-blue-400 hover:shadow-sm transition group"
        >
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                {{ job.department || 'Umum' }}
              </span>
              <span class="text-xs text-slate-400">
                {{ job.employment_type || 'Full-time' }}
              </span>
            </div>

            <h3 class="text-lg font-bold text-slate-900 group-hover:text-blue-600 transition">
              <router-link :to="`/jobs/${job.id}`">
                {{ job.title }}
              </router-link>
            </h3>

            <p class="text-xs text-slate-500 flex items-center gap-1.5">
              <MapPin class="w-3.5 h-3.5 text-slate-400" />
              <span>{{ job.location || 'Semua Lokasi' }}</span>
            </p>

            <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed">
              {{ job.description }}
            </p>
          </div>

          <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-400">
              Batas: {{ formatDate(job.deadline) }}
            </span>
            <router-link
              :to="`/jobs/${job.id}`"
              class="font-semibold text-blue-600 hover:text-blue-800 transition flex items-center gap-1"
            >
              Lihat Peran &rarr;
            </router-link>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { Search, Briefcase, MapPin, Loader2 } from 'lucide-vue-next'
import { publicCareerService } from '@/services/publicCareerService'
import type { JobOpening } from '@/services/jobService'

const jobs = ref<JobOpening[]>([])
const isLoading = ref(true)

const filters = reactive({
  search: '',
  department: '',
  employment_type: '',
})

const hasActiveFilters = computed(() => {
  return !!filters.search || !!filters.department || !!filters.employment_type
})

function resetFilters() {
  filters.search = ''
  filters.department = ''
  filters.employment_type = ''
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
    const data = await publicCareerService.getPublicJobs({
      page,
      search: filters.search || undefined,
      department: filters.department || undefined,
      employment_type: filters.employment_type || undefined,
    })
    jobs.value = data.data
  } catch (err) {
    console.error('Failed to load public jobs', err)
  } finally {
    isLoading.value = false
  }
}

function formatDate(dateStr: string | null) {
  if (!dateStr) return 'Terbuka'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
}

onMounted(() => {
  fetchJobs()
})
</script>
