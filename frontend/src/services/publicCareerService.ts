import api from './api'
import type { JobOpening } from './jobService'

export interface PublicJobFilters {
  search?: string
  location?: string
  employment_type?: string
  department?: string
  page?: number
}

export interface ApplicationPayload {
  full_name: string
  email: string
  phone: string
  cover_message?: string
  cv: File
  consent: boolean
}

export const publicCareerService = {
  async getPublicJobs(filters: PublicJobFilters = {}) {
    const response = await api.get('/public/jobs', { params: filters })
    return response.data.data
  },

  async getPublicJob(id: number): Promise<JobOpening> {
    const response = await api.get(`/public/jobs/${id}`)
    return response.data.data
  },

  async submitApplication(jobId: number, payload: ApplicationPayload) {
    const formData = new FormData()
    formData.append('full_name', payload.full_name)
    formData.append('email', payload.email)
    formData.append('phone', payload.phone)
    if (payload.cover_message) {
      formData.append('cover_message', payload.cover_message)
    }
    formData.append('cv', payload.cv)
    formData.append('consent', payload.consent ? '1' : '0')

    const response = await api.post(`/public/jobs/${jobId}/applications`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    })
    return response.data
  },
}
