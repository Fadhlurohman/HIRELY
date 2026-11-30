import api from './api'
import type { JobOpening } from './jobService'

export interface Applicant {
  id: number
  full_name: string
  email: string
  phone: string | null
  created_at: string
}

export interface Evaluation {
  id: number
  application_id: number
  user_id: number
  note: string
  created_at: string
  user?: {
    id: number
    name: string
    email: string
  }
}

export interface ApplicationStatusHistory {
  id: number
  application_id: number
  user_id: number | null
  old_status: string | null
  new_status: string
  created_at: string
  user?: {
    id: number
    name: string
    email: string
  }
}

export interface ApplicationItem {
  id: number
  job_id: number
  applicant_id: number
  cv_path: string
  cover_message: string | null
  status: 'applied' | 'screening' | 'interview' | 'hired' | 'rejected'
  applied_at: string
  created_at: string
  applicant: Applicant
  job: JobOpening
  evaluations?: Evaluation[]
  statusHistories?: ApplicationStatusHistory[]
}

export interface ApplicationFilters {
  search?: string
  job_id?: number
  status?: string
  page?: number
  per_page?: number
}

export const applicantService = {
  async getApplications(filters: ApplicationFilters = {}) {
    const response = await api.get('/applications', { params: filters })
    return response.data.data
  },

  async getApplication(id: number): Promise<ApplicationItem> {
    const response = await api.get(`/applications/${id}`)
    return response.data.data
  },

  async downloadCv(applicationId: number) {
    const response = await api.get(`/applications/${applicationId}/cv`, {
      responseType: 'blob',
    })
    return response.data
  },
}
