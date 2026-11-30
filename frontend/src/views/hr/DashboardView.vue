<template>
  <div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Rekrutmen</h2>
        <p class="text-sm text-slate-500 mt-1">Ringkasan kondisi rekrutmen aktual berdasarkan data sistem.</p>
      </div>
      <div class="flex items-center gap-2">
        <router-link
          to="/hr/jobs/create"
          class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition shadow-xs"
        >
          <Plus class="w-4 h-4" />
          Buat Lowongan
        </router-link>
      </div>
    </div>

    <!-- Error State -->
    <div v-if="errorMessage" class="rounded-xl border border-rose-200 bg-rose-50 p-4 flex items-center justify-between text-xs text-rose-800">
      <span>{{ errorMessage }}</span>
      <button @click="loadDashboard" class="font-semibold underline hover:text-rose-950">Coba Lagi</button>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
      <div
        v-for="card in metricCards"
        :key="card.label"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs flex items-center justify-between"
      >
        <div>
          <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ card.label }}</p>
          <div v-if="isLoadingSummary" class="h-7 w-12 bg-slate-100 animate-pulse rounded mt-1.5"></div>
          <p v-else class="text-2xl font-bold text-slate-900 mt-1">{{ card.value }}</p>
          <p class="text-[11px] text-slate-400 mt-1">{{ card.subtext }}</p>
        </div>
        <div :class="['w-10 h-10 rounded-lg flex items-center justify-center shrink-0', card.colorClass]">
          <component :is="card.icon" class="w-5 h-5" />
        </div>
      </div>
    </div>

    <!-- Chart & Recent Applications Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Application Trends Chart (2 Cols) -->
      <div class="lg:col-span-2 rounded-xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
          <div>
            <h3 class="text-sm font-semibold text-slate-900">Tren Lamaran Masuk</h3>
            <p class="text-xs text-slate-400 mt-0.5">
              Total {{ trends?.total_in_period ?? 0 }} lamaran dalam {{ selectedDays }} hari terakhir
            </p>
          </div>
          <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-50 self-start">
            <button
              v-for="period in periodOptions"
              :key="period"
              @click="changePeriod(period)"
              :class="[
                'px-2.5 py-1 text-xs font-medium rounded-md transition',
                selectedDays === period
                  ? 'bg-white text-slate-900 shadow-xs'
                  : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              {{ period }} Hari
            </button>
          </div>
        </div>

        <div class="flex-1 min-h-[260px] relative">
          <div v-if="isLoadingTrends" class="absolute inset-0 flex items-center justify-center text-xs text-slate-400">
            <Loader2 class="w-5 h-5 animate-spin text-blue-600 mr-2" />
            Memuat grafik tren...
          </div>
          <div
            v-else-if="!trends || trends.total_in_period === 0"
            class="h-64 flex flex-col items-center justify-center border border-dashed border-slate-200 rounded-lg text-center p-6"
          >
            <BarChart3 class="w-8 h-8 text-slate-300 mb-2" />
            <p class="text-xs font-semibold text-slate-600">Belum ada lamaran pada periode ini</p>
            <p class="text-[11px] text-slate-400 mt-1">Grafik akan terisi otomatis saat pelamar mengirimkan lamaran.</p>
          </div>
          <Line v-else :data="chartData" :options="chartOptions" />
        </div>
      </div>

      <!-- Recent Applications List (1 Col) -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-sm font-semibold text-slate-900">Lamaran Terbaru</h3>
          <router-link to="/hr/applicants" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
            Lihat Semua &rarr;
          </router-link>
        </div>

        <div v-if="isLoadingRecent" class="flex-1 flex items-center justify-center py-12 text-xs text-slate-400">
          <Loader2 class="w-5 h-5 animate-spin text-blue-600 mr-2" />
          Memuat...
        </div>

        <div
          v-else-if="recentApplications.length === 0"
          class="flex-1 flex flex-col items-center justify-center border border-dashed border-slate-200 rounded-lg text-center p-6"
        >
          <Users class="w-7 h-7 text-slate-300 mb-2" />
          <p class="text-xs font-semibold text-slate-600">Belum ada lamaran masuk</p>
          <p class="text-[11px] text-slate-400 mt-1">Pelamar yang baru mendaftar akan muncul di sini.</p>
        </div>

        <div v-else class="divide-y divide-slate-100">
          <router-link
            v-for="app in recentApplications"
            :key="app.id"
            :to="`/hr/applicants/${app.id}`"
            class="py-3 flex items-center justify-between gap-3 hover:bg-slate-50/75 -mx-2 px-2 rounded-lg transition"
          >
            <div class="min-w-0">
              <p class="text-xs font-semibold text-slate-900 truncate">{{ app.applicant.full_name }}</p>
              <p class="text-[11px] text-slate-500 truncate">{{ app.job.title }}</p>
              <p class="text-[10px] text-slate-400 mt-0.5">{{ formatDate(app.applied_at) }}</p>
            </div>
            <span :class="['shrink-0 px-2 py-0.5 rounded text-[10px] font-semibold capitalize border', statusBadgeClass(app.status)]">
              {{ app.status }}
            </span>
          </router-link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import {
  Briefcase,
  Users,
  Inbox,
  Clock,
  Award,
  Plus,
  Loader2,
  BarChart3,
} from 'lucide-vue-next'
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Filler,
  type ChartOptions,
} from 'chart.js'
import { Line } from 'vue-chartjs'
import { dashboardService, type DashboardSummary, type ApplicationTrends } from '@/services/dashboardService'
import type { ApplicationItem } from '@/services/applicantService'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler)

const summary = ref<DashboardSummary | null>(null)
const trends = ref<ApplicationTrends | null>(null)
const recentApplications = ref<ApplicationItem[]>([])

const isLoadingSummary = ref(true)
const isLoadingTrends = ref(true)
const isLoadingRecent = ref(true)
const errorMessage = ref('')

const periodOptions: Array<7 | 14 | 30> = [7, 14, 30]
const selectedDays = ref<7 | 14 | 30>(14)

const metricCards = computed(() => [
  {
    label: 'Lowongan Aktif',
    value: summary.value?.jobs.active ?? 0,
    subtext: `${summary.value?.jobs.draft ?? 0} draft · ${summary.value?.jobs.closed ?? 0} closed`,
    icon: Briefcase,
    colorClass: 'bg-blue-50 text-blue-600',
  },
  {
    label: 'Total Lamaran',
    value: summary.value?.applications.total ?? 0,
    subtext: 'Seluruh posisi',
    icon: Users,
    colorClass: 'bg-slate-100 text-slate-700',
  },
  {
    label: 'Belum Ditinjau',
    value: summary.value?.applications.applied ?? 0,
    subtext: 'Status Applied',
    icon: Inbox,
    colorClass: 'bg-amber-50 text-amber-600',
  },
  {
    label: 'Dalam Seleksi',
    value: summary.value?.applications.in_progress ?? 0,
    subtext: 'Screening & Interview',
    icon: Clock,
    colorClass: 'bg-indigo-50 text-indigo-600',
  },
  {
    label: 'Diterima',
    value: summary.value?.applications.hired ?? 0,
    subtext: 'Status Hired',
    icon: Award,
    colorClass: 'bg-emerald-50 text-emerald-600',
  },
])

const chartData = computed(() => ({
  labels: trends.value?.labels ?? [],
  datasets: [
    {
      label: 'Lamaran Masuk',
      data: trends.value?.values ?? [],
      borderColor: '#2563eb',
      backgroundColor: 'rgba(37, 99, 235, 0.08)',
      borderWidth: 2,
      pointRadius: 3,
      pointBackgroundColor: '#2563eb',
      tension: 0.3,
      fill: true,
    },
  ],
}))

const chartOptions: ChartOptions<'line'> = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      display: false,
    },
    tooltip: {
      backgroundColor: '#0f172a',
      padding: 10,
      titleFont: { size: 11 },
      bodyFont: { size: 12 },
    },
  },
  scales: {
    x: {
      grid: { display: false },
      ticks: { color: '#64748b', font: { size: 11 } },
    },
    y: {
      beginAtZero: true,
      ticks: {
        stepSize: 1,
        precision: 0,
        color: '#64748b',
        font: { size: 11 },
      },
      grid: { color: '#f1f5f9' },
    },
  },
}

async function fetchSummary() {
  isLoadingSummary.value = true
  try {
    summary.value = await dashboardService.getSummary()
  } catch (err: any) {
    errorMessage.value = 'Gagal memuat ringkasan statistik: ' + (err.response?.data?.message || err.message)
  } finally {
    isLoadingSummary.value = false
  }
}

async function fetchTrends() {
  isLoadingTrends.value = true
  try {
    trends.value = await dashboardService.getTrends(selectedDays.value)
  } catch (err: any) {
    errorMessage.value = 'Gagal memuat grafik tren: ' + (err.response?.data?.message || err.message)
  } finally {
    isLoadingTrends.value = false
  }
}

async function fetchRecent() {
  isLoadingRecent.value = true
  try {
    recentApplications.value = await dashboardService.getRecentApplications(5)
  } catch (err: any) {
    errorMessage.value = 'Gagal memuat lamaran terbaru: ' + (err.response?.data?.message || err.message)
  } finally {
    isLoadingRecent.value = false
  }
}

function changePeriod(days: 7 | 14 | 30) {
  selectedDays.value = days
  fetchTrends()
}

function loadDashboard() {
  errorMessage.value = ''
  fetchSummary()
  fetchTrends()
  fetchRecent()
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

onMounted(() => {
  loadDashboard()
})
</script>
