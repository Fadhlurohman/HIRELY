<template>
  <div class="max-w-4xl mx-auto space-y-8">
    <!-- Breadcrumb -->
    <div>
      <router-link to="/" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition inline-flex items-center gap-1">
        &larr; Kembali ke Semua Lowongan
      </router-link>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="p-16 text-center text-sm text-slate-500">
      <Loader2 class="w-7 h-7 animate-spin mx-auto text-blue-600 mb-3" />
      Memuat detail lowongan...
    </div>

    <!-- Error / Closed State -->
    <div v-else-if="error" class="rounded-xl border border-slate-200 bg-white p-12 text-center space-y-3">
      <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto">
        <AlertCircle class="w-6 h-6" />
      </div>
      <h3 class="text-base font-semibold text-slate-900">Lowongan Tidak Tersedia</h3>
      <p class="text-xs text-slate-500 max-w-sm mx-auto">{{ error }}</p>
      <router-link to="/" class="mt-4 inline-block text-xs font-semibold px-4 py-2 bg-slate-900 text-white rounded-lg">
        Lihat Posisi Lainnya
      </router-link>
    </div>

    <!-- Job Content -->
    <div v-else-if="job" class="space-y-8">
      <!-- Header Banner -->
      <div class="rounded-2xl border border-slate-200 bg-white p-8 sm:p-10 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="space-y-3">
          <div class="flex items-center gap-2">
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-100">
              {{ job.department || 'Umum' }}
            </span>
            <span class="text-xs font-medium text-slate-500">
              {{ job.employment_type || 'Full-time' }}
            </span>
          </div>
          <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
            {{ job.title }}
          </h1>
          <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500">
            <span class="flex items-center gap-1">
              <MapPin class="w-4 h-4 text-slate-400" />
              {{ job.location || 'Semua Lokasi' }}
            </span>
            <span class="flex items-center gap-1">
              <Calendar class="w-4 h-4 text-slate-400" />
              Batas Lamaran: {{ formatDate(job.deadline) }}
            </span>
          </div>
        </div>

        <div>
          <button
            @click="scrollToApplyForm"
            class="w-full md:w-auto px-6 py-3 rounded-xl bg-blue-600 text-white font-semibold text-sm hover:bg-blue-700 transition shadow-xs"
          >
            Lamar Posisi Ini
          </button>
        </div>
      </div>

      <!-- Description & Requirements Grid -->
      <div class="rounded-2xl border border-slate-200 bg-white p-8 sm:p-10 shadow-xs space-y-8">
        <div>
          <h2 class="text-base font-bold text-slate-900 uppercase tracking-wider mb-3">Deskripsi Pekerjaan</h2>
          <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ job.description }}</p>
        </div>

        <div v-if="job.responsibilities" class="pt-6 border-t border-slate-100">
          <h2 class="text-base font-bold text-slate-900 uppercase tracking-wider mb-3">Tanggung Jawab</h2>
          <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ job.responsibilities }}</p>
        </div>

        <div v-if="job.qualifications" class="pt-6 border-t border-slate-100">
          <h2 class="text-base font-bold text-slate-900 uppercase tracking-wider mb-3">Kualifikasi yang Dicari</h2>
          <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ job.qualifications }}</p>
        </div>
      </div>

      <!-- Application Form Anchor -->
      <div id="apply-form-section" class="rounded-2xl border border-slate-200 bg-white p-8 sm:p-10 shadow-xs space-y-6">
        <div>
          <h2 class="text-xl font-bold tracking-tight text-slate-900">Formulir Lamaran Pekerjaan</h2>
          <p class="text-xs text-slate-500 mt-1">Lengkapi informasi dan unggah CV Anda dalam format PDF (maks. 5MB).</p>
        </div>

        <!-- Success Confirmation State (Master Plan 3.2 & 9) -->
        <div v-if="submissionSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 p-6 sm:p-8 text-center space-y-3">
          <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
            <CheckCircle class="w-7 h-7" />
          </div>
          <h3 class="text-lg font-bold text-emerald-900">Lamaran Anda Berhasil Dikirim!</h3>
          <p class="text-xs text-emerald-700 max-w-md mx-auto leading-relaxed">
            Terima kasih telah melamar untuk posisi <strong>{{ job.title }}</strong>. Tim HR kami akan meninjau kualifikasi dan menghubungi Anda melalui email jika Anda terpilih ke tahap selanjutnya.
          </p>
          <div class="pt-3">
            <router-link to="/" class="inline-block px-4 py-2 text-xs font-semibold bg-emerald-700 text-white rounded-lg hover:bg-emerald-800 transition">
              Lihat Lowongan Lainnya
            </router-link>
          </div>
        </div>

        <!-- Form Submission Error -->
        <div v-else-if="submitError" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
          {{ submitError }}
        </div>

        <!-- Active Form -->
        <form v-if="!submissionSuccess" @submit.prevent="handleSubmitApplication" class="space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                Nama Lengkap <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="applyForm.full_name"
                type="text"
                required
                placeholder="e.g. Dimas Pratama"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                Alamat Email <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="applyForm.email"
                type="email"
                required
                placeholder="nama@email.com"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                Nomor Telepon / WhatsApp <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="applyForm.phone"
                type="tel"
                required
                placeholder="08123456789"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>

            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                Pesan Singkat untuk HR (Opsional)
              </label>
              <textarea
                v-model="applyForm.cover_message"
                rows="3"
                placeholder="Tuliskan ringkasan pengalaman atau pengantar singkat Anda..."
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              ></textarea>
            </div>

            <!-- CV Upload File Input (PDF Only & Size Preview) -->
            <div class="sm:col-span-2 space-y-2">
              <label class="block text-xs font-semibold text-slate-700">
                Unggah CV (Wajib PDF, Maks. 5MB) <span class="text-rose-500">*</span>
              </label>
              <div class="relative border-2 border-dashed border-slate-200 hover:border-blue-400 rounded-xl p-6 text-center transition cursor-pointer bg-slate-50/50">
                <input
                  type="file"
                  accept="application/pdf"
                  required
                  @change="handleFileChange"
                  class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                />
                <div class="flex flex-col items-center justify-center space-y-2 pointer-events-none">
                  <UploadCloud class="w-8 h-8 text-blue-500" />
                  <div v-if="selectedFile">
                    <p class="text-sm font-semibold text-slate-900">{{ selectedFile.name }}</p>
                    <p class="text-xs text-slate-400">{{ formatFileSize(selectedFile.size) }}</p>
                  </div>
                  <div v-else>
                    <p class="text-xs font-medium text-slate-700">Klik atau geser file PDF ke sini</p>
                    <p class="text-[11px] text-slate-400">Hanya format .PDF hingga ukuran 5MB</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Privacy Consent Checkbox (Master Plan 3.2 & 8) -->
            <div class="sm:col-span-2 flex items-start gap-2.5 pt-2">
              <input
                id="consent"
                v-model="applyForm.consent"
                type="checkbox"
                required
                class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
              />
              <label for="consent" class="text-xs text-slate-600 cursor-pointer leading-relaxed">
                Saya menyetujui pemrosesan data pribadi dan dokumen CV saya untuk keperluan evaluasi seleksi kerja di HIRELY.
              </label>
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
            <button
              type="submit"
              :disabled="isSubmitting || !selectedFile || !applyForm.consent"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 text-xs font-semibold rounded-xl bg-blue-600 text-white hover:bg-blue-700 transition disabled:opacity-40 disabled:cursor-not-allowed shadow-xs"
            >
              <Loader2 v-if="isSubmitting" class="w-4 h-4 animate-spin" />
              <span>{{ isSubmitting ? 'Mengirimkan Lamaran...' : 'Kirim Lamaran Sekarang' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { MapPin, Calendar, AlertCircle, CheckCircle, UploadCloud, Loader2 } from 'lucide-vue-next'
import { publicCareerService } from '@/services/publicCareerService'
import type { JobOpening } from '@/services/jobService'

const route = useRoute()
const jobId = Number(route.params.id)

const job = ref<JobOpening | null>(null)
const isLoading = ref(true)
const error = ref('')

const isSubmitting = ref(false)
const submissionSuccess = ref(false)
const submitError = ref('')
const selectedFile = ref<File | null>(null)

const applyForm = reactive({
  full_name: '',
  email: '',
  phone: '',
  cover_message: '',
  consent: false,
})

async function fetchJobDetail() {
  isLoading.value = true
  error.value = ''
  try {
    job.value = await publicCareerService.getPublicJob(jobId)
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Lowongan pekerjaan tidak ditemukan atau sudah tidak aktif.'
  } finally {
    isLoading.value = false
  }
}

function handleFileChange(event: Event) {
  submitError.value = ''
  const target = event.target as HTMLInputElement
  if (target.files && target.files[0]) {
    const file = target.files[0]
    if (file.type !== 'application/pdf') {
      submitError.value = 'Format file tidak valid. Harap unggah berkas CV dalam format PDF (.pdf).'
      target.value = ''
      selectedFile.value = null
      return
    }
    if (file.size > 5 * 1024 * 1024) {
      submitError.value = 'Ukuran file melebihi batas maksimal 5MB. Silakan kompres PDF Anda terlebih dahulu.'
      target.value = ''
      selectedFile.value = null
      return
    }
    selectedFile.value = file
  }
}

function formatFileSize(bytes: number) {
  if (bytes < 1024) return bytes + ' B'
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB'
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB'
}

function scrollToApplyForm() {
  const el = document.getElementById('apply-form-section')
  if (el) {
    el.scrollIntoView({ behavior: 'smooth' })
  }
}

async function handleSubmitApplication() {
  if (!selectedFile.value) {
    submitError.value = 'Silakan pilih file CV PDF Anda.'
    return
  }
  isSubmitting.value = true
  submitError.value = ''
  try {
    await publicCareerService.submitApplication(jobId, {
      full_name: applyForm.full_name,
      email: applyForm.email,
      phone: applyForm.phone,
      cover_message: applyForm.cover_message,
      cv: selectedFile.value,
      consent: applyForm.consent,
    })
    submissionSuccess.value = true
  } catch (err: any) {
    submitError.value = err.response?.data?.message || 'Gagal mengirim lamaran. Silakan coba kembali.'
  } finally {
    isSubmitting.value = false
  }
}

function formatDate(dateStr: string | null) {
  if (!dateStr) return 'Terbuka'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

onMounted(() => {
  fetchJobDetail()
})
</script>
