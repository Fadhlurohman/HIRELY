<template>
  <div class="min-h-screen flex flex-col bg-slate-50 text-slate-900 font-sans">
    <!-- Public Header -->
    <header class="sticky top-0 z-40 w-full border-b border-slate-200 bg-white/90 backdrop-blur-md">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <img src="/logo.png" alt="HIRELY Logo" class="w-8 h-8 object-contain rounded-lg" />
          <span class="text-xl font-bold tracking-tight text-slate-900">HIRELY</span>
          <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium ml-1">Karier</span>
        </div>
        <nav class="flex items-center gap-4">
          <router-link
            to="/"
            class="text-sm font-medium text-slate-600 hover:text-slate-900 transition-colors"
          >
            Lowongan
          </router-link>
          <router-link
            to="/hr/dashboard"
            class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 transition-colors"
          >
            Portal HR
          </router-link>
        </nav>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <router-view />
    </main>

    <!-- Public Footer -->
    <footer class="border-t border-slate-200 bg-white py-6">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
        <p>&copy; 2026 HIRELY ATS — Applicant Tracking System</p>
        <p class="text-slate-400">Dirancang untuk proses rekrutmen terpusat & profesional</p>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
// Public Layout
</script>
