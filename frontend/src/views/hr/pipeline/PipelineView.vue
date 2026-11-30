<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Recruitment Pipeline</h2>
        <p class="text-sm text-slate-500 mt-1">
          Pantau dan pindahkan tahapan seleksi kandidat antar status secara visual.
        </p>
      </div>

      <!-- Total Counter Badge -->
      <div v-if="pipelineData" class="flex items-center gap-2">
        <span class="text-xs px-3 py-1.5 rounded-lg bg-white border border-slate-200 font-semibold text-slate-700 shadow-xs">
          Total: {{ pipelineData.counts.total }} Kandidat
        </span>
      </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col sm:flex-row gap-3 items-center justify-between shadow-xs">
      <div class="relative w-full sm:w-80">
        <input
          v-model="searchQuery"
          @input="debouncedFetch"
          type="text"
          placeholder="Cari nama atau email kandidat..."
          class="w-full px-3.5 py-2 pl-9 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
        />
        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
      </div>

      <div class="flex items-center gap-2 w-full sm:w-auto">
        <select
          v-model="selectedJobId"
          @change="fetchPipeline"
          class="w-full sm:w-auto px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20"
        >
          <option value="">Semua Posisi Lowongan</option>
          <option v-for="job in jobOptions" :key="job.id" :value="job.id">
            {{ job.title }}
          </option>
        </select>

        <button
          v-if="searchQuery || selectedJobId"
          @click="resetFilter"
          class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Notification Toast / Banner -->
    <div v-if="toastMessage" class="p-3 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-center justify-between">
      <span>{{ toastMessage }}</span>
      <button @click="toastMessage = ''" class="font-bold text-xs px-1">&times;</button>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="p-16 text-center text-sm text-slate-500">
      <Loader2 class="w-7 h-7 animate-spin mx-auto text-blue-600 mb-2" />
      Memuat pipeline kandidat...
    </div>

    <!-- Kanban Board 5 Columns (Master Plan 3.7) -->
    <div v-else-if="pipelineData" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 items-start">
      <div
        v-for="col in columns"
        :key="col.key"
        class="bg-slate-100/75 rounded-xl border border-slate-200 p-3 flex flex-col max-h-[calc(100vh-220px)]"
        @dragover.prevent
        @drop="handleDrop($event, col.key)"
      >
        <!-- Column Header -->
        <div class="flex items-center justify-between pb-3 mb-2 border-b border-slate-200">
          <div class="flex items-center gap-2">
            <span :class="['w-2 h-2 rounded-full', col.dotColor]"></span>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">{{ col.label }}</h3>
          </div>
          <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600">
            {{ pipelineData.counts[col.key] }}
          </span>
        </div>

        <!-- Column Cards Container -->
        <div class="space-y-3 overflow-y-auto flex-1 pr-1 min-h-[140px]">
          <!-- Empty Column State -->
          <div
            v-if="pipelineData.stages[col.key].length === 0"
            class="h-28 border border-dashed border-slate-300 rounded-lg flex items-center justify-center text-center p-3 text-slate-400 text-xs"
          >
            Tarik kandidat ke sini
          </div>

          <!-- Candidate Card (Draggable + Menu alternative for touch/keyboard) -->
          <div
            v-for="app in pipelineData.stages[col.key]"
            :key="app.id"
            draggable="true"
            @dragstart="handleDragStart($event, app)"
            class="bg-white rounded-lg border border-slate-200 p-3.5 shadow-xs hover:shadow-sm hover:border-blue-400 transition cursor-grab active:cursor-grabbing space-y-2.5"
          >
            <div class="flex items-start justify-between gap-1">
              <div>
                <router-link
                  :to="`/hr/applicants/${app.id}`"
                  class="text-xs font-bold text-slate-900 hover:text-blue-600 transition line-clamp-1"
                >
                  {{ app.applicant.full_name }}
                </router-link>
                <p class="text-[11px] text-slate-400 truncate">{{ app.applicant.email }}</p>
              </div>

              <!-- Menu Aksi Alternatif Status (Keyboard & Mobile Friendly) -->
              <div class="relative">
                <select
                  :value="app.status"
                  @change="changeCandidateStatus(app, ($event.target as HTMLSelectElement).value as any)"
                  class="text-[10px] font-semibold py-0.5 px-1.5 rounded border border-slate-200 bg-white text-slate-600 focus:outline-none"
                  title="Pindahkan status"
                >
                  <option value="applied">Applied</option>
                  <option value="screening">Screening</option>
                  <option value="interview">Interview</option>
                  <option value="hired">Hired</option>
                  <option value="rejected">Rejected</option>
                </select>
              </div>
            </div>

            <div class="text-[11px] text-slate-600 font-medium truncate">
              {{ app.job.title }}
            </div>

            <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-100">
              <span>{{ formatDate(app.applied_at) }}</span>
              <router-link
                :to="`/hr/applicants/${app.id}`"
                class="font-semibold text-blue-600 hover:text-blue-800"
              >
                Detail &rarr;
              </router-link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { Search, Loader2 } from 'lucide-vue-next'
import { pipelineService, type PipelineData } from '@/services/pipelineService'
import { jobService, type JobOpening } from '@/services/jobService'
import type { ApplicationItem } from '@/services/applicantService'

const pipelineData = ref<PipelineData | null>(null)
const jobOptions = ref<JobOpening[]>([])
const isLoading = ref(true)
const searchQuery = ref('')
const selectedJobId = ref<string | number>('')
const toastMessage = ref('')

const columns = [
  { key: 'applied' as const, label: 'Applied', dotColor: 'bg-slate-400' },
  { key: 'screening' as const, label: 'Screening', dotColor: 'bg-amber-500' },
  { key: 'interview' as const, label: 'Interview', dotColor: 'bg-indigo-500' },
  { key: 'hired' as const, label: 'Hired', dotColor: 'bg-emerald-500' },
  { key: 'rejected' as const, label: 'Rejected', dotColor: 'bg-rose-500' },
]

let draggedApplication: ApplicationItem | null = null

function handleDragStart(_event: DragEvent, app: ApplicationItem) {
  draggedApplication = app
}

async function handleDrop(_event: DragEvent, targetStatus: 'applied' | 'screening' | 'interview' | 'hired' | 'rejected') {
  if (!draggedApplication) return
  if (draggedApplication.status === targetStatus) return

  const candidate = draggedApplication
  draggedApplication = null

  await changeCandidateStatus(candidate, targetStatus)
}

async function changeCandidateStatus(candidate: ApplicationItem, newStatus: 'applied' | 'screening' | 'interview' | 'hired' | 'rejected') {
  try {
    await pipelineService.updateStatus(candidate.id, newStatus)
    toastMessage.value = `Status ${candidate.applicant.full_name} berhasil dipindahkan ke ${newStatus.toUpperCase()}.`
    fetchPipeline()
  } catch (err: any) {
    alert(err.response?.data?.message || 'Gagal memperbarui status kandidat.')
  }
}

let debounceTimer: any = null
function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    fetchPipeline()
  }, 300)
}

function resetFilter() {
  searchQuery.value = ''
  selectedJobId.value = ''
  fetchPipeline()
}

async function fetchPipeline() {
  isLoading.value = true
  try {
    pipelineData.value = await pipelineService.getPipeline({
      search: searchQuery.value || undefined,
      job_id: selectedJobId.value ? Number(selectedJobId.value) : undefined,
    })
  } catch (err) {
    console.error('Failed to load pipeline', err)
  } finally {
    isLoading.value = false
  }
}

async function loadJobs() {
  try {
    const data = await jobService.getJobs({ per_page: 50 })
    jobOptions.value = data.data
  } catch (err) {
    console.error('Failed to load jobs', err)
  }
}

function formatDate(dateStr: string) {
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
  })
}

onMounted(() => {
  fetchPipeline()
  loadJobs()
})
</script>
