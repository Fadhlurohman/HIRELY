import api from './api'
import type { ApplicationItem } from './applicantService'

export interface DashboardSummary {
  jobs: {
    active: number
    draft: number
    closed: number
    total: number
  }
  applications: {
    total: number
    applied: number
    in_progress: number
    hired: number
    rejected: number
  }
}

export interface ApplicationTrends {
  days: number
  labels: string[]
  values: number[]
  total_in_period: number
}

export const dashboardService = {
  async getSummary(): Promise<DashboardSummary> {
    const response = await api.get('/dashboard/summary')
    return response.data.data
  },

  async getTrends(days: 7 | 14 | 30 = 14): Promise<ApplicationTrends> {
    const response = await api.get('/dashboard/application-trends', { params: { days } })
    return response.data.data
  },

  async getRecentApplications(limit = 5): Promise<ApplicationItem[]> {
    const response = await api.get('/dashboard/recent-applications', { params: { limit } })
    return response.data.data
  },
}
