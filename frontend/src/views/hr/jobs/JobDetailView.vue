<template>
  <div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <router-link to="/hr/jobs" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
          &larr; Kembali ke Daftar Lowongan
        </router-link>
        <div class="flex items-center gap-3 mt-1">
          <h2 class="text-2xl font-bold tracking-tight text-slate-900">{{ job?.title || 'Detail Lowongan' }}</h2>
          <span v-if="job" :class="['px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize', statusBadgeClass(job.status)]">
            {{ job.status }}
          </span>
        </div>
      </div>

      <div v-if="job" class="flex items-center gap-2">
        <router-link
          :to="`/hr/jobs/${job.id}/edit`"
          class="px-3.5 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition shadow-xs"
        >
          Ubah Lowongan
        </router-link>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="p-16 text-center text-slate-500 text-sm">
      <Loader2 class="w-6 h-6 animate-spin mx-auto text-blue-600 mb-2" />
      Memuat detail lowongan...
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="p-8 text-center bg-white rounded-xl border border-slate-200">
      <p class="text-sm font-semibold text-rose-600">{{ error }}</p>
      <router-link to="/hr/jobs" class="mt-4 inline-block text-xs font-medium text-slate-600 underline">
        Kembali ke daftar
      </router-link>
    </div>

    <!-- Main Content -->
    <div v-else-if="job" class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <!-- Left 2 Cols: Job Details -->
      <div class="md:col-span-2 space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
          <h3 class="text-sm font-semibold text-slate-900 uppercase tracking-wider">Deskripsi Pekerjaan</h3>
          <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ job.description }}</p>

          <div v-if="job.responsibilities" class="pt-4 border-t border-slate-100">
            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2">Tanggung Jawab</h4>
            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ job.responsibilities }}</p>
          </div>

          <div v-if="job.qualifications" class="pt-4 border-t border-slate-100">
            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2">Kualifikasi</h4>
            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ job.qualifications }}</p>
          </div>
        </div>
      </div>

      <!-- Right 1 Col: Metadata & Quick Actions -->
      <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
          <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Informasi Lowongan</h3>
          
          <div class="space-y-3 text-xs">
            <div>
              <p class="text-slate-400">Departemen</p>
              <p class="font-medium text-slate-800">{{ job.department || '-' }}</p>
            </div>
            <div>
              <p class="text-slate-400">Lokasi Kerja</p>
              <p class="font-medium text-slate-800">{{ job.location || '-' }}</p>
            </div>
            <div>
              <p class="text-slate-400">Tipe Pekerjaan</p>
              <p class="font-medium text-slate-800">{{ job.employment_type || '-' }}</p>
            </div>
            <div>
              <p class="text-slate-400">Batas Akhir Lamaran</p>
              <p class="font-medium text-slate-800">{{ formatDate(job.deadline) }}</p>
            </div>
            <div>
              <p class="text-slate-400">Total Pelamar Terdaftar</p>
              <p class="font-bold text-blue-600 text-sm mt-0.5">{{ job.applications_count || 0 }} Kandidat</p>
            </div>
            <div>
              <p class="text-slate-400">Dibuat Oleh</p>
              <p class="font-medium text-slate-800">{{ job.creator?.name || 'Administrator' }}</p>
            </div>
          </div>
        </div>

        <!-- Quick Status Control -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
          <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Ubah Status Lowongan</h3>
          <div class="space-y-2">
            <button
              v-if="job.status !== 'published'"
              @click="changeStatus('published')"
              class="w-full py-2 px-3 text-xs font-semibold rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition"
            >
              Publikasikan ke Karier
            </button>
            <button
              v-if="job.status !== 'draft'"
              @click="changeStatus('draft')"
              class="w-full py-2 px-3 text-xs font-semibold rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition"
            >
              Simpan sebagai Draft
            </button>
            <button
              v-if="job.status !== 'closed'"
              @click="changeStatus('closed')"
              class="w-full py-2 px-3 text-xs font-semibold rounded-lg bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition"
            >
              Tutup Lowongan (Closed)
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { Loader2 } from 'lucide-vue-next'
import { jobService, type JobOpening } from '@/services/jobService'

const route = useRoute()
const jobId = Number(route.params.id)

const job = ref<JobOpening | null>(null)
const isLoading = ref(true)
const error = ref('')

async function fetchJob() {
  isLoading.value = true
  error.value = ''
  try {
    job.value = await jobService.getJob(jobId)
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Gagal memuat detail lowongan.'
  } finally {
    isLoading.value = false
  }
}

async function changeStatus(newStatus: 'draft' | 'published' | 'closed') {
  if (!job.value) return
  try {
    await jobService.updateStatus(job.value.id, newStatus)
    job.value.status = newStatus
  } catch (err: any) {
    alert(err.response?.data?.message || 'Gagal memperbarui status.')
  }
}

function formatDate(dateStr: string | null) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

function statusBadgeClass(status: string) {
  switch (status) {
    case 'published':
      return 'bg-emerald-50 text-emerald-700 border border-emerald-200'
    case 'closed':
      return 'bg-rose-50 text-rose-700 border border-rose-200'
    default:
      return 'bg-slate-100 text-slate-600 border border-slate-200'
  }
}

onMounted(() => {
  fetchJob()
})
</script>
