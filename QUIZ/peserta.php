<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SAQ LAB — Quiz Terbuka untuk Peserta</title>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/quiz.css">
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>
<style>
  [x-cloak] { display: none !important; }
  .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .quiz-open-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
  .quiz-open-card:hover { transform: translateY(-4px); box-shadow: 0 16px 40px rgba(16, 185, 129, 0.12); }
  /* Hero: inline gradient so contrast never depends on Tailwind gradient utilities */
  .peserta-hero {
    background: linear-gradient(135deg, #047857 0%, #0d9488 42%, #0e7490 100%);
    color: #ffffff;
  }
  .peserta-hero h1,
  .peserta-hero .peserta-hero-title {
    color: #ffffff;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
  }
  .peserta-hero .peserta-hero-kicker {
    color: #d1fae5;
    font-weight: 600;
  }
  .peserta-hero .peserta-hero-body {
    color: #ecfdf5;
    line-height: 1.6;
  }
  .peserta-hero .peserta-hero-body strong {
    color: #ffffff;
    font-weight: 700;
  }
  .peserta-hero-stat {
    background: #ffffff;
    color: #065f46;
    border: 1px solid rgba(255,255,255,0.5);
    box-shadow: 0 4px 14px rgba(0,0,0,0.12);
  }
  .peserta-hero-stat .stat-num { color: #047857; }
  .peserta-hero-stat .stat-label { color: #047857; opacity: 0.85; font-weight: 600; }
  .dark .peserta-hero {
    background: linear-gradient(135deg, #064e3b 0%, #115e59 45%, #164e63 100%);
  }

  /* Card top strip + CTA: never rely on Tailwind bg-gradient-* (same failure mode as hero had) */
  .peserta-card-strip {
    height: 6px;
    background: linear-gradient(90deg, #10b981 0%, #14b8a6 50%, #06b6d4 100%);
  }

  a.peserta-cta,
  a.peserta-cta:visited {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    border-radius: 0.75rem;
    background-color: #059669;
    background-image: linear-gradient(90deg, #059669 0%, #0d9488 100%);
    color: #ffffff !important;
    font-size: 0.875rem;
    font-weight: 700;
    line-height: 1.25;
    box-shadow: 0 4px 14px rgba(5, 150, 105, 0.35);
    border: none;
    text-decoration: none;
    transition: filter 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
  }
  a.peserta-cta:hover {
    filter: brightness(1.07);
    box-shadow: 0 6px 18px rgba(5, 150, 105, 0.45);
  }
  a.peserta-cta:active {
    transform: scale(0.98);
  }
  a.peserta-cta svg {
    flex-shrink: 0;
    color: #ffffff;
    stroke: #ffffff;
  }
</style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen" x-data="pesertaPage()" x-cloak>

<?php include 'partials/nav_peserta.php'; ?>

<!-- Hero (CSS .peserta-hero = guaranteed contrast) -->
<div class="peserta-hero relative overflow-hidden">
  <div class="absolute inset-0 opacity-25 pointer-events-none" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'0.2\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
  <div class="relative max-w-5xl mx-auto px-4 py-12 sm:py-14">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6">
      <div>
        <p class="peserta-hero-kicker text-sm uppercase tracking-wider mb-2">Area peserta</p>
        <h1 class="peserta-hero-title text-3xl sm:text-4xl font-extrabold tracking-tight mb-2">Quiz yang sedang dibuka</h1>
        <p class="peserta-hero-body text-sm sm:text-base max-w-xl">
          Pilih salah satu quiz di bawah untuk mulai mengerjakan. Hanya quiz yang statusnya <strong>dibuka oleh dosen</strong> yang muncul di halaman ini.
        </p>
      </div>
      <div class="peserta-hero-stat flex items-center gap-3 rounded-2xl px-6 py-4 shrink-0">
        <div class="text-center">
          <div class="stat-num text-3xl font-black tabular-nums" x-text="quizzes.length"></div>
          <div class="stat-label text-xs uppercase tracking-wide mt-0.5">quiz aktif</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="max-w-5xl mx-auto px-4 py-8 pb-16">

  <!-- Search -->
  <div class="relative mb-8">
    <input type="search" x-model="search" placeholder="Cari judul atau deskripsi quiz..."
           class="w-full pl-12 pr-4 py-3.5 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-600 dark:placeholder-gray-400 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none shadow-sm text-sm">
  </div>

  <!-- Loading -->
  <div x-show="loading" class="flex flex-col items-center justify-center py-20">
    <svg class="animate-spin h-10 w-10 text-emerald-500 mb-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
    <p class="text-sm text-gray-500 dark:text-gray-400">Memuat daftar quiz...</p>
  </div>

  <!-- Empty -->
  <div x-show="!loading && filtered.length === 0" class="text-center py-16 px-4">
    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gray-100 dark:bg-gray-800 mb-4">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
    </div>
    <h2 class="text-lg font-bold text-gray-800 dark:text-white mb-2" x-text="search ? 'Tidak ada hasil' : 'Belum ada quiz yang dibuka'"></h2>
    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-md mx-auto mb-6" x-text="search ? 'Coba kata kunci lain.' : 'Silakan tunggu informasi dari dosen, atau pastikan Anda membuka halaman yang benar.'"></p>
    <a href="../" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-white text-sm font-semibold hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
      Kembali ke beranda
    </a>
  </div>

  <!-- Grid -->
  <div x-show="!loading && filtered.length > 0" class="grid gap-5 sm:grid-cols-2">
    <template x-for="q in filtered" :key="q.id">
      <article class="quiz-open-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden flex flex-col">
        <div class="peserta-card-strip" aria-hidden="true"></div>
        <div class="p-5 sm:p-6 flex-1 flex flex-col">
          <div class="flex items-start justify-between gap-3 mb-3">
            <span class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 px-2.5 py-1 rounded-full">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
              Terbuka
            </span>
          </div>
          <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-2 leading-snug" x-text="q.title"></h2>
          <p class="text-sm text-gray-700 dark:text-gray-300 line-clamp-2 flex-1 mb-5" x-text="q.description || 'Tidak ada deskripsi singkat.'"></p>

          <div class="flex flex-wrap gap-3 text-xs font-medium text-gray-800 dark:text-gray-300 mb-5">
            <span class="inline-flex items-center gap-1.5">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <span x-text="(q.question_count || 0) + ' soal'"></span>
            </span>
            <span x-show="q.time_limit > 0" class="inline-flex items-center gap-1.5">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <span x-text="q.time_limit + ' menit'"></span>
            </span>
            <span class="inline-flex items-center gap-1.5">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              <span x-text="(q.submission_count || 0) + ' peserta'"></span>
            </span>
          </div>

          <a :href="'take.php?id=' + encodeURIComponent(q.id)" class="peserta-cta btn">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Mulai mengerjakan
          </a>
        </div>
      </article>
    </template>
  </div>

  <p class="text-center text-xs text-gray-600 dark:text-gray-400 mt-10">
    Butuh akses dosen? Buka <a href="index.php" class="text-purple-700 dark:text-purple-400 hover:underline font-semibold">Dashboard Quiz</a>
  </p>
</div>

<script>
function pesertaPage() {
  return {
    loading: true,
    quizzes: [],
    search: '',

    get filtered() {
      const q = this.search.trim().toLowerCase();
      if (!q) return this.quizzes;
      return this.quizzes.filter(x =>
        (x.title || '').toLowerCase().includes(q) ||
        (x.description || '').toLowerCase().includes(q)
      );
    },

    async init() {
      const dark = localStorage.getItem('darkMode') === 'enabled';
      if (dark) document.documentElement.classList.add('dark');
      try {
        const res = await fetch('api.php?action=list_open_quizzes');
        const data = await res.json();
        if (data.ok) this.quizzes = data.quizzes || [];
      } catch (e) {
        this.quizzes = [];
      }
      this.loading = false;
    },
  };
}
</script>
</body>
</html>
