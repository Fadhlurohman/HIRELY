import api from './api'
import type { ApplicationItem, Evaluation } from './applicantService'

export interface PipelineData {
  stages: {
    applied: ApplicationItem[]
    screening: ApplicationItem[]
    interview: ApplicationItem[]
    hired: ApplicationItem[]
    rejected: ApplicationItem[]
  }
  counts: {
    applied: number
    screening: number
    interview: number
    hired: number
    rejected: number
    total: number
  }
}

export const pipelineService = {
  async getPipeline(params: { job_id?: number; search?: string } = {}): Promise<PipelineData> {
    const response = await api.get('/pipeline', { params })
    return response.data.data
  },

  async updateStatus(applicationId: number, status: 'applied' | 'screening' | 'interview' | 'hired' | 'rejected') {
    const response = await api.patch(`/applications/${applicationId}/status`, { status })
    return response.data.data
  },

  async getEvaluations(applicationId: number): Promise<Evaluation[]> {
    const response = await api.get(`/applications/${applicationId}/evaluations`)
    return response.data.data
  },

  async addEvaluation(applicationId: number, note: string): Promise<Evaluation> {
    const response = await api.post(`/applications/${applicationId}/evaluations`, { note })
    return response.data.data
  },

  async deleteEvaluation(evaluationId: number) {
    const response = await api.delete(`/evaluations/${evaluationId}`)
    return response.data
  },
}
