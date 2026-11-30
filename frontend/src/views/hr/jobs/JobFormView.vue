<template>
  <div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
      <div>
        <router-link to="/hr/jobs" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
          &larr; Kembali ke Daftar Lowongan
        </router-link>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">
          {{ isEditMode ? 'Ubah Lowongan' : 'Buat Lowongan Baru' }}
        </h2>
      </div>
    </div>

    <!-- Error Alert -->
    <div v-if="errorMessage" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
      {{ errorMessage }}
    </div>

    <!-- Form Container -->
    <form @submit.prevent="handleSubmit" class="space-y-6">
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
        <h3 class="text-sm font-semibold text-slate-900 uppercase tracking-wider">Informasi Posisi</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              Judul Lowongan <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.title"
              type="text"
              required
              placeholder="e.g. Senior Frontend Developer"
              class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Departemen</label>
            <input
              v-model="form.department"
              type="text"
              placeholder="e.g. Engineering"
              class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Kerja</label>
            <input
              v-model="form.location"
              type="text"
              placeholder="e.g. Jakarta (Hybrid)"
              class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Pekerjaan</label>
            <select
              v-model="form.employment_type"
              class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            >
              <option value="Full-time">Full-time</option>
              <option value="Part-time">Part-time</option>
              <option value="Contract">Contract</option>
              <option value="Internship">Internship</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Lamaran (Deadline)</label>
            <input
              v-model="form.deadline"
              type="date"
              class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Publikasi</label>
            <select
              v-model="form.status"
              class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            >
              <option value="draft">Draft (Belum tampil ke publik)</option>
              <option value="published">Published (Tampil di halaman karier)</option>
              <option value="closed">Closed (Ditutup)</option>
            </select>
          </div>
        </div>
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
        <h3 class="text-sm font-semibold text-slate-900 uppercase tracking-wider">Detail Pekerjaan</h3>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            Deskripsi Pekerjaan <span class="text-rose-500">*</span>
          </label>
          <textarea
            v-model="form.description"
            rows="4"
            required
            placeholder="Jelaskan gambaran umum peran ini..."
            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          ></textarea>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggung Jawab</label>
          <textarea
            v-model="form.responsibilities"
            rows="4"
            placeholder="- Bertanggung jawab atas pengembangan fitur...&#10;- Berkolaborasi dengan tim terkait..."
            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          ></textarea>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Kualifikasi</label>
          <textarea
            v-model="form.qualifications"
            rows="4"
            placeholder="- Minimal 2 tahun pengalaman...&#10;- Menguasai teknologi terkait..."
            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          ></textarea>
        </div>
      </div>

      <div class="flex items-center justify-end gap-3">
        <router-link
          to="/hr/jobs"
          class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition"
        >
          Batal
        </router-link>
        <button
          type="submit"
          :disabled="isSubmitting"
          class="inline-flex items-center gap-2 px-5 py-2 text-xs font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition disabled:opacity-50"
        >
          <Loader2 v-if="isSubmitting" class="w-4 h-4 animate-spin" />
          <span>{{ isEditMode ? 'Simpan Perubahan' : 'Terbitkan Lowongan' }}</span>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Loader2 } from 'lucide-vue-next'
import { jobService } from '@/services/jobService'

const route = useRoute()
const router = useRouter()

const isEditMode = computed(() => !!route.params.id)
const jobId = computed(() => Number(route.params.id))

const isSubmitting = ref(false)
const errorMessage = ref('')

const form = reactive({
  title: '',
  department: '',
  location: '',
  employment_type: 'Full-time',
  description: '',
  responsibilities: '',
  qualifications: '',
  deadline: '',
  status: 'draft' as 'draft' | 'published' | 'closed',
})

async function fetchJobDetail() {
  if (!isEditMode.value) return
  try {
    const job = await jobService.getJob(jobId.value)
    form.title = job.title
    form.department = job.department || ''
    form.location = job.location || ''
    form.employment_type = job.employment_type || 'Full-time'
    form.description = job.description || ''
    form.responsibilities = job.responsibilities || ''
    form.qualifications = job.qualifications || ''
    form.deadline = job.deadline ? job.deadline.split('T')[0] : ''
    form.status = job.status
  } catch (err: any) {
    errorMessage.value = 'Gagal mengambil data lowongan: ' + (err.response?.data?.message || err.message)
  }
}

async function handleSubmit() {
  isSubmitting.value = true
  errorMessage.value = ''
  try {
    if (isEditMode.value) {
      await jobService.updateJob(jobId.value, form)
    } else {
      await jobService.createJob(form)
    }
    router.push('/hr/jobs')
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Gagal menyimpan data lowongan.'
  } finally {
    isSubmitting.value = false
  }
}

onMounted(() => {
  fetchJobDetail()
})
</script>
