<template>
  <div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <router-link to="/hr/applicants" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition">
          &larr; Kembali ke Daftar Pelamar
        </router-link>
        <div class="flex items-center gap-3 mt-1">
          <h2 class="text-2xl font-bold tracking-tight text-slate-900">
            {{ application?.applicant.full_name || 'Detail Pelamar' }}
          </h2>
          <span v-if="application" :class="['inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-semibold capitalize border', statusBadgeClass(application.status)]">
            <span :class="['w-1.5 h-1.5 rounded-full', statusDotClass(application.status)]"></span>
            {{ application.status }}
          </span>
        </div>
      </div>

      <!-- Action Button: Download CV (Protected) -->
      <div v-if="application">
        <button
          @click="downloadResume"
          :disabled="isDownloading"
          class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition shadow-xs disabled:opacity-50"
        >
          <FileText class="w-4 h-4" />
          <span>{{ isDownloading ? 'Mengunduh CV...' : 'Unduh Berkas CV' }}</span>
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="p-16 text-center text-slate-500 text-sm">
      <Loader2 class="w-7 h-7 animate-spin mx-auto text-blue-600 mb-2" />
      Memuat informasi kandidat...
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="p-8 text-center bg-white rounded-xl border border-slate-200">
      <p class="text-sm font-semibold text-rose-600">{{ error }}</p>
      <router-link to="/hr/applicants" class="mt-4 inline-block text-xs font-medium text-slate-600 underline">
        Kembali ke daftar
      </router-link>
    </div>

    <!-- Main Content -->
    <div v-else-if="application" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Left 2 Cols: Biodata, Cover Message, CV, & Evaluation Notes -->
      <div class="lg:col-span-2 space-y-6">
        <!-- Candidate Profile Card -->
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
          <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Biodata Kandidat</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
              <p class="text-slate-400">Nama Lengkap</p>
              <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ application.applicant.full_name }}</p>
            </div>
            <div>
              <p class="text-slate-400">Email</p>
              <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ application.applicant.email }}</p>
            </div>
            <div>
              <p class="text-slate-400">Nomor Telepon / WhatsApp</p>
              <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ application.applicant.phone || '-' }}</p>
            </div>
            <div>
              <p class="text-slate-400">Tanggal Pengajuan Lamaran</p>
              <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ formatDateTime(application.applied_at) }}</p>
            </div>
          </div>

          <div v-if="application.cover_message" class="pt-4 border-t border-slate-100">
            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2">Pesan Singkat Pelamar</h4>
            <div class="p-3.5 bg-slate-50 rounded-lg text-xs text-slate-700 leading-relaxed border border-slate-100">
              {{ application.cover_message }}
            </div>
          </div>
        </div>

        <!-- CV Preview Box -->
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-3">
          <div class="flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Dokumen CV (PDF)</h3>
            <span class="text-[11px] text-slate-400">Tersimpan secara aman di Storage Privat</span>
          </div>

          <div class="flex items-center justify-between p-4 rounded-xl border border-slate-200 bg-slate-50">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-xs">
                PDF
              </div>
              <div>
                <p class="text-xs font-semibold text-slate-800">CV_{{ application.applicant.full_name }}.pdf</p>
                <p class="text-[11px] text-slate-400">Format PDF &bull; Akses Terproteksi HR</p>
              </div>
            </div>
            <button
              @click="downloadResume"
              :disabled="isDownloading"
              class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition"
            >
              Unduh CV
            </button>
          </div>
        </div>

        <!-- Evaluation Notes Section (Master Plan 3.8 & Phase 6) -->
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Catatan Evaluasi Internal HR</h3>
            <span class="text-[11px] text-slate-400">Hanya dapat dilihat internal HR</span>
          </div>

          <!-- Add Note Form -->
          <form @submit.prevent="handleAddEvaluation" class="space-y-3">
            <textarea
              v-model="newEvaluationNote"
              rows="3"
              required
              placeholder="Tuliskan catatan evaluasi hasil interview, review kualifikasi, atau pertimbangan tim..."
              class="w-full px-3.5 py-2.5 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            ></textarea>
            <div class="flex justify-end">
              <button
                type="submit"
                :disabled="isSavingNote || !newEvaluationNote.trim()"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition disabled:opacity-40"
              >
                <Loader2 v-if="isSavingNote" class="w-3.5 h-3.5 animate-spin" />
                <span>Simpan Catatan</span>
              </button>
            </div>
          </form>

          <!-- List of Evaluation Notes -->
          <div v-if="evaluations.length === 0" class="p-6 text-center border border-dashed border-slate-200 rounded-lg text-xs text-slate-400">
            Belum ada catatan evaluasi untuk kandidat ini.
          </div>
          <div v-else class="space-y-3 pt-2">
            <div
              v-for="ev in evaluations"
              :key="ev.id"
              class="p-4 rounded-lg border border-slate-100 bg-slate-50/75 space-y-2 relative group"
            >
              <div class="flex items-center justify-between text-xs">
                <span class="font-bold text-slate-800">{{ ev.user?.name || 'HR Recruiter' }}</span>
                <div class="flex items-center gap-2">
                  <span class="text-[11px] text-slate-400">{{ formatDateTime(ev.created_at) }}</span>
                  <button
                    @click="deleteEvaluationNote(ev.id)"
                    class="text-slate-300 hover:text-rose-600 transition"
                    title="Hapus Catatan"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
              <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ ev.note }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Right 1 Col: Job Info, Change Status, & Timeline History -->
      <div class="space-y-6">
        <!-- Target Job Card -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
          <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Posisi yang Dilamar</h3>
          <div class="space-y-1.5 text-xs">
            <p class="font-bold text-slate-900 text-sm">{{ application.job.title }}</p>
            <p class="text-slate-500">{{ application.job.department || 'Umum' }} &bull; {{ application.job.location || 'Semua Lokasi' }}</p>
            <p class="text-slate-400">Tipe: {{ application.job.employment_type || 'Full-time' }}</p>
          </div>
          <div class="pt-2 border-t border-slate-100">
            <router-link :to="`/hr/jobs/${application.job.id}`" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
              Lihat Detail Lowongan &rarr;
            </router-link>
          </div>
        </div>

        <!-- Quick Status Stage Switcher (Master Plan 3.7) -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
          <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Pindahkan Tahapan Seleksi</h3>
          <div class="space-y-2">
            <button
              v-for="st in availableStatuses"
              :key="st.key"
              @click="handleStatusTransition(st.key)"
              :disabled="application.status === st.key"
              :class="[
                'w-full py-2 px-3 text-xs font-semibold rounded-lg border transition text-left flex items-center justify-between',
                application.status === st.key
                  ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-default'
                  : 'bg-white hover:bg-slate-50 text-slate-800 border-slate-200 hover:border-blue-400'
              ]"
            >
              <span>{{ st.label }}</span>
              <span v-if="application.status === st.key" class="text-[10px] font-bold uppercase text-slate-400">(Saat Ini)</span>
            </button>
          </div>
        </div>

        <!-- Status History Log (Master Plan 3.9) -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
          <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Riwayat Perubahan Status</h3>

          <div v-if="!application.statusHistories || application.statusHistories.length === 0" class="text-xs text-slate-400">
            Belum ada riwayat perubahan status.
          </div>

          <div v-else class="space-y-3">
            <div
              v-for="log in application.statusHistories"
              :key="log.id"
              class="flex items-start gap-2.5 text-xs"
            >
              <div class="w-2 h-2 rounded-full bg-blue-500 mt-1.5"></div>
              <div class="flex-1">
                <p class="font-semibold text-slate-800 capitalize">
                  {{ log.old_status ? `${log.old_status} → ${log.new_status}` : `Status Awal: ${log.new_status}` }}
                </p>
                <p class="text-[11px] text-slate-400">
                  {{ log.user ? log.user.name : 'Sistem / Pelamar' }} &bull; {{ formatDateTime(log.created_at) }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { FileText, Loader2, Trash2 } from 'lucide-vue-next'
import { applicantService, type ApplicationItem, type Evaluation } from '@/services/applicantService'
import { pipelineService } from '@/services/pipelineService'

const route = useRoute()
const applicationId = Number(route.params.id)

const application = ref<ApplicationItem | null>(null)
const evaluations = ref<Evaluation[]>([])
const newEvaluationNote = ref('')
const isLoading = ref(true)
const isDownloading = ref(false)
const isSavingNote = ref(false)
const error = ref('')

const availableStatuses = [
  { key: 'applied' as const, label: 'Applied (Lamaran Masuk)' },
  { key: 'screening' as const, label: 'Screening (Pemeriksaan CV)' },
  { key: 'interview' as const, label: 'Interview (Wawancara)' },
  { key: 'hired' as const, label: 'Hired (Diterima)' },
  { key: 'rejected' as const, label: 'Rejected (Ditolak)' },
]

async function fetchApplication() {
  isLoading.value = true
  error.value = ''
  try {
    application.value = await applicantService.getApplication(applicationId)
    evaluations.value = await pipelineService.getEvaluations(applicationId)
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Gagal memuat data lamaran kandidat.'
  } finally {
    isLoading.value = false
  }
}

async function handleStatusTransition(targetStatus: 'applied' | 'screening' | 'interview' | 'hired' | 'rejected') {
  if (!application.value) return
  try {
    await pipelineService.updateStatus(application.value.id, targetStatus)
    fetchApplication()
  } catch (err: any) {
    alert(err.response?.data?.message || 'Gagal mengubah status kandidat.')
  }
}

async function handleAddEvaluation() {
  if (!newEvaluationNote.value.trim() || !application.value) return
  isSavingNote.value = true
  try {
    const saved = await pipelineService.addEvaluation(application.value.id, newEvaluationNote.value.trim())
    evaluations.value.unshift(saved)
    newEvaluationNote.value = ''
  } catch (err: any) {
    alert(err.response?.data?.message || 'Gagal menambahkan catatan evaluasi.')
  } finally {
    isSavingNote.value = false
  }
}

async function deleteEvaluationNote(evaluationId: number) {
  if (!confirm('Hapus catatan evaluasi ini?')) return
  try {
    await pipelineService.deleteEvaluation(evaluationId)
    evaluations.value = evaluations.value.filter((e) => e.id !== evaluationId)
  } catch (err: any) {
    alert(err.response?.data?.message || 'Gagal menghapus catatan.')
  }
}

async function downloadResume() {
  if (!application.value) return
  isDownloading.value = true
  try {
    const blob = await applicantService.downloadCv(application.value.id)
    const url = window.URL.createObjectURL(new Blob([blob], { type: 'application/pdf' }))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `CV_${application.value.applicant.full_name}.pdf`)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  } catch (err: any) {
    alert('Gagal mengunduh file CV: ' + (err.response?.data?.message || err.message))
  } finally {
    isDownloading.value = false
  }
}

function formatDateTime(dateStr: string) {
  return new Date(dateStr).toLocaleString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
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
  fetchApplication()
})
</script>
