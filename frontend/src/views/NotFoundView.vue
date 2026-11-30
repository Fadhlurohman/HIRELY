<template>
  <div class="min-h-[60vh] flex flex-col items-center justify-center text-center p-6">
    <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mb-4 font-bold text-xl">
      404
    </div>
    <h2 class="text-xl font-bold text-slate-900">Halaman Tidak Ditemukan</h2>
    <p class="text-sm text-slate-500 mt-1 max-w-sm">Halaman yang Anda tuju mungkin telah dipindahkan atau tidak tersedia.</p>
    <router-link
      to="/"
      class="mt-6 inline-flex items-center px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition"
    >
      Kembali ke Beranda
    </router-link>
  </div>
</template>
