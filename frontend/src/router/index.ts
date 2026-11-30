import { createRouter, createWebHistory } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import DashboardLayout from '@/layouts/DashboardLayout.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      component: PublicLayout,
      children: [
        {
          path: '',
          name: 'public.careers',
          component: () => import('@/views/public/CareerLandingView.vue'),
        },
        {
          path: 'jobs/:id',
          name: 'public.jobs.detail',
          component: () => import('@/views/public/PublicJobDetailView.vue'),
        },
      ],
    },
    {
      path: '/hr',
      component: DashboardLayout,
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          redirect: '/hr/dashboard',
        },
        {
          path: 'dashboard',
          name: 'hr.dashboard',
          component: () => import('@/views/hr/DashboardView.vue'),
        },
        {
          path: 'jobs',
          name: 'hr.jobs',
          component: () => import('@/views/hr/jobs/JobListView.vue'),
        },
        {
          path: 'jobs/create',
          name: 'hr.jobs.create',
          component: () => import('@/views/hr/jobs/JobFormView.vue'),
        },
        {
          path: 'jobs/:id',
          name: 'hr.jobs.detail',
          component: () => import('@/views/hr/jobs/JobDetailView.vue'),
        },
        {
          path: 'jobs/:id/edit',
          name: 'hr.jobs.edit',
          component: () => import('@/views/hr/jobs/JobFormView.vue'),
        },
        {
          path: 'applicants',
          name: 'hr.applicants',
          component: () => import('@/views/hr/applicants/ApplicantListView.vue'),
        },
        {
          path: 'applicants/:id',
          name: 'hr.applicants.detail',
          component: () => import('@/views/hr/applicants/ApplicantDetailView.vue'),
        },
        {
          path: 'pipeline',
          name: 'hr.pipeline',
          component: () => import('@/views/hr/pipeline/PipelineView.vue'),
        },
      ],
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/auth/LoginView.vue'),
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue'),
    },
  ],
})

// Navigation Guard untuk otentikasi HR
router.beforeEach((to, _from, next) => {
  const token = localStorage.getItem('hirely_hr_token')
  if (to.meta.requiresAuth && !token) {
    next({ name: 'login', query: { redirect: to.fullPath } })
  } else if (to.name === 'login' && token) {
    next({ name: 'hr.dashboard' })
  } else {
    next()
  }
})

export default router
