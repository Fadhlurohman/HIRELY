import api from './api'

export interface JobOpening {
  id: number
  title: string
  department: string | null
  location: string | null
  employment_type: string | null
  description: string
  responsibilities: string | null
  qualifications: string | null
  deadline: string | null
  status: 'draft' | 'published' | 'closed'
  created_by: number | null
  created_at: string
  updated_at: string
  applications_count?: number
  creator?: {
    id: number
    name: string
    email: string
  }
}

export interface JobFilters {
  search?: string
  status?: string
  department?: string
  page?: number
  per_page?: number
}

export const jobService = {
  async getJobs(filters: JobFilters = {}) {
    const response = await api.get('/jobs', { params: filters })
    return response.data.data
  },

  async getJob(id: number) {
    const response = await api.get(`/jobs/${id}`)
    return response.data.data
  },

  async createJob(data: Partial<JobOpening>) {
    const response = await api.post('/jobs', data)
    return response.data.data
  },

  async updateJob(id: number, data: Partial<JobOpening>) {
    const response = await api.put(`/jobs/${id}`, data)
    return response.data.data
  },

  async updateStatus(id: number, status: 'draft' | 'published' | 'closed') {
    const response = await api.patch(`/jobs/${id}/status`, { status })
    return response.data.data
  },

  async deleteJob(id: number) {
    const response = await api.delete(`/jobs/${id}`)
    return response.data
  },
}
