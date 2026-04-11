<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SAQ LAB - Quiz Builder</title>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<!-- SheetJS for Excel export/import -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<!-- SortableJS for drag-and-drop reordering -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<!-- Alpine.js for reactive UI -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>

<style>
  :root {
    --purple-primary: #7c3aed;
    --purple-light: #ede9fe;
    --purple-dark: #5b21b6;
  }

  * { box-sizing: border-box; }

  body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }

  /* Scrollbar */
  ::-webkit-scrollbar { width: 6px; height: 6px; }
  ::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
  ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
  ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  .dark ::-webkit-scrollbar-track { background: #1e293b; }
  .dark ::-webkit-scrollbar-thumb { background: #475569; }

  /* Question card */
  .question-card {
    transition: all 0.2s ease;
    border-left: 4px solid transparent;
  }
  .question-card:hover { border-left-color: #7c3aed; }
  .question-card.active { border-left-color: #7c3aed; box-shadow: 0 0 0 2px rgba(124,58,237,0.15); }

  /* Drag handle */
  .drag-handle { cursor: grab; }
  .drag-handle:active { cursor: grabbing; }
  .sortable-ghost { opacity: 0.4; background: #ede9fe; }
  .sortable-drag { box-shadow: 0 20px 40px rgba(0,0,0,0.15); }

  /* Question type badge */
  .type-badge {
    font-size: 0.65rem;
    padding: 2px 8px;
    border-radius: 9999px;
    font-weight: 600;
    letter-spacing: 0.05em;
    text-transform: uppercase;
  }

  /* Animated gradient header */
  .quiz-header-gradient {
    background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 50%, #0ea5e9 100%);
    background-size: 200% 200%;
    animation: gradientShift 6s ease infinite;
  }
  @keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }

  /* Option input */
  .option-row { transition: all 0.15s ease; }
  .option-row:hover .option-delete { opacity: 1; }
  .option-delete { opacity: 0; transition: opacity 0.15s; }

  /* Correct answer highlight */
  .correct-option { background: #f0fdf4; border-color: #22c55e !important; }
  .dark .correct-option { background: rgba(34,197,94,0.1); }

  /* Tab active */
  .tab-btn.active {
    background: white;
    color: #7c3aed;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  }
  .dark .tab-btn.active {
    background: #1e293b;
    color: #a78bfa;
  }

  /* Preview mode */
  .preview-option {
    transition: all 0.15s ease;
    cursor: pointer;
  }
  .preview-option:hover { transform: translateX(4px); }
  .preview-option.selected { background: #ede9fe; border-color: #7c3aed; }
  .dark .preview-option.selected { background: rgba(124,58,237,0.2); }

  /* Floating action button */
  .fab {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    z-index: 50;
    box-shadow: 0 8px 25px rgba(124,58,237,0.4);
    transition: all 0.2s ease;
  }
  .fab:hover { transform: scale(1.08); box-shadow: 0 12px 30px rgba(124,58,237,0.5); }

  /* Modal backdrop */
  .modal-backdrop {
    backdrop-filter: blur(4px);
    background: rgba(0,0,0,0.5);
  }

  /* Pulse animation for required */
  @keyframes pulse-ring {
    0% { box-shadow: 0 0 0 0 rgba(239,68,68,0.4); }
    70% { box-shadow: 0 0 0 6px rgba(239,68,68,0); }
    100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); }
  }

  /* Score circle */
  .score-circle {
    width: 120px; height: 120px;
    border-radius: 50%;
    background: conic-gradient(#7c3aed var(--pct, 0%), #e5e7eb var(--pct, 0%));
    display: flex; align-items: center; justify-content: center;
    position: relative;
  }
  .score-circle::before {
    content: '';
    position: absolute;
    width: 90px; height: 90px;
    border-radius: 50%;
    background: white;
  }
  .dark .score-circle::before { background: #1e293b; }

  /* Transition */
  [x-cloak] { display: none !important; }

  .slide-down { animation: slideDown 0.2s ease; }
  @keyframes slideDown {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
  }

  /* Rich text area */
  .rich-input {
    min-height: 44px;
    resize: vertical;
  }

  /* Import drop zone */
  .import-drop.drag-over {
    border-color: #7c3aed;
    background: #ede9fe;
  }
  .dark .import-drop.drag-over { background: rgba(124,58,237,0.1); }
</style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen" x-data="quizApp()" x-cloak>

<!-- ===== NAVIGATION ===== -->
<nav class="bg-white dark:bg-gray-900 shadow-sm border-b border-gray-200 dark:border-gray-700 sticky top-0 z-40">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16">
      <div class="flex items-center space-x-6">
        <a href="/" class="flex-shrink-0">
          <img class="h-10 w-auto object-contain hover:scale-105 transition-transform duration-200"
               src="./lab-saql.webp" alt="SAQ Lab" loading="eager" width="140" height="40"
               onerror="this.style.display='none'">
        </a>
        <div class="hidden sm:flex sm:space-x-6">
          <a href="/" class="border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            Upload
          </a>
          <a href="quiz.php" class="border-purple-500 text-purple-700 dark:text-purple-300 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
            </svg>
            Quiz
          </a>
        </div>
      </div>
      <div class="flex items-center gap-3">
        <!-- View mode tabs -->
        <div class="hidden sm:flex bg-gray-100 dark:bg-gray-800 rounded-lg p-1 gap-1">
          <button @click="viewMode='builder'" :class="viewMode==='builder' ? 'active' : ''"
                  class="tab-btn px-3 py-1.5 rounded-md text-xs font-medium text-gray-600 dark:text-gray-400 transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
            Builder
          </button>
          <button @click="viewMode='preview'" :class="viewMode==='preview' ? 'active' : ''"
                  class="tab-btn px-3 py-1.5 rounded-md text-xs font-medium text-gray-600 dark:text-gray-400 transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
            Preview
          </button>
        </div>
        <!-- Theme toggle -->
        <button @click="toggleTheme()" class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full transition-all duration-200 border bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 dark:hover:bg-gray-700">
          <svg x-show="!isDark" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" /></svg>
          <svg x-show="isDark" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
          <span x-text="isDark ? 'Mode Terang' : 'Mode Gelap'"></span>
        </button>
      </div>
    </div>
  </div>
</nav>

<!-- ===== BUILDER MODE ===== -->
<div x-show="viewMode === 'builder'" class="max-w-4xl mx-auto px-4 py-8 pb-32">

  <!-- Quiz Header Card -->
  <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden mb-6">
    <div class="quiz-header-gradient p-6 text-white">
      <div class="flex items-start justify-between">
        <div class="flex-1">
          <input x-model="quiz.title"
                 placeholder="Judul Quiz Anda..."
                 class="w-full bg-transparent text-2xl font-bold placeholder-white/60 border-b border-white/30 focus:border-white focus:outline-none pb-1 mb-2 text-white"
                 style="caret-color: white;">
          <textarea x-model="quiz.description"
                    placeholder="Deskripsi quiz (opsional)..."
                    rows="2"
                    class="w-full bg-transparent text-sm placeholder-white/50 border-b border-white/20 focus:border-white/50 focus:outline-none resize-none text-white/90"
                    style="caret-color: white;"></textarea>
        </div>
        <div class="ml-4 flex-shrink-0">
          <div class="bg-white/20 rounded-xl p-3 text-center min-w-16">
            <div class="text-2xl font-bold" x-text="questions.length"></div>
            <div class="text-xs text-white/80">Soal</div>
          </div>
        </div>
      </div>
    </div>
    <!-- Quiz Settings Bar -->
    <div class="px-6 py-3 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-100 dark:border-gray-700 flex flex-wrap gap-4 items-center">
      <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 cursor-pointer">
        <input type="checkbox" x-model="quiz.showScore" class="rounded text-purple-600">
        Tampilkan skor
      </label>
      <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 cursor-pointer">
        <input type="checkbox" x-model="quiz.shuffleQuestions" class="rounded text-purple-600">
        Acak soal
      </label>
      <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 cursor-pointer">
        <input type="checkbox" x-model="quiz.shuffleOptions" class="rounded text-purple-600">
        Acak pilihan
      </label>
      <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <span>Waktu:</span>
        <input type="number" x-model.number="quiz.timeLimit" min="0" placeholder="0"
               class="w-16 px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 focus:outline-none">
        <span class="text-xs">menit (0 = tanpa batas)</span>
      </div>
    </div>
  </div>

  <!-- Action Bar -->
  <div class="flex flex-wrap gap-2 mb-6 justify-between items-center">
    <div class="flex flex-wrap gap-2">
      <!-- Add question dropdown -->
      <div class="relative" x-data="{open: false}">
        <button @click="open=!open" class="flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg shadow-sm transition-all duration-200">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
          Tambah Soal
          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
        </button>
        <div x-show="open" @click.away="open=false" x-transition
             class="absolute top-full left-0 mt-1 w-56 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-200 dark:border-gray-700 z-50 overflow-hidden slide-down">
          <template x-for="type in questionTypes" :key="type.id">
            <button @click="addQuestion(type.id); open=false"
                    class="w-full flex items-center gap-3 px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-purple-50 dark:hover:bg-purple-900/20 transition-colors">
              <span x-html="type.icon" class="flex-shrink-0"></span>
              <div class="text-left">
                <div class="font-medium" x-text="type.label"></div>
                <div class="text-xs text-gray-500 dark:text-gray-500" x-text="type.desc"></div>
              </div>
            </button>
          </template>
        </div>
      </div>

      <!-- Import button -->
      <button @click="showImportModal=true"
              class="flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 transition-all duration-200">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
        Import Excel
      </button>
    </div>

    <div class="flex gap-2">
      <!-- Export button -->
      <button @click="exportToExcel()"
              class="flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 transition-all duration-200">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
        Export Excel
      </button>
      <!-- Save JSON -->
      <button @click="saveQuiz()"
              class="flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition-all duration-200">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" /></svg>
        Simpan
      </button>
    </div>
  </div>

  <!-- Questions List -->
  <div id="questions-sortable" class="space-y-4">
    <template x-for="(q, qIndex) in questions" :key="q.id">
      <div class="question-card bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
           :class="activeQuestion === q.id ? 'active' : ''"
           :data-id="q.id">

        <!-- Card Header -->
        <div class="flex items-center gap-3 px-5 py-3 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700 cursor-pointer"
             @click="toggleQuestion(q.id)">
          <div class="drag-handle text-gray-400 dark:text-gray-500 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
          </div>
          <span class="text-sm font-semibold text-gray-500 dark:text-gray-400 min-w-6" x-text="'Q' + (qIndex + 1)"></span>
          <span class="flex-1 text-sm font-medium text-gray-800 dark:text-gray-200 truncate" x-text="q.text || 'Pertanyaan baru...'"></span>
          <span class="type-badge" :class="getTypeBadgeClass(q.type)" x-text="getTypeLabel(q.type)"></span>
          <div class="flex items-center gap-1 ml-2" @click.stop>
            <button @click="duplicateQuestion(qIndex)" title="Duplikat"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
            </button>
            <button @click="deleteQuestion(qIndex)" title="Hapus"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
            </button>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400 transition-transform duration-200" :class="activeQuestion === q.id ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
          </div>
        </div>

        <!-- Card Body (collapsible) -->
        <div x-show="activeQuestion === q.id" x-transition class="p-5 space-y-4">

          <!-- Question text -->
          <div>
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Pertanyaan</label>
            <textarea x-model="q.text" rows="2"
                      placeholder="Tulis pertanyaan di sini..."
                      class="rich-input w-full px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none transition-all"></textarea>
          </div>

          <!-- Question type selector -->
          <div class="flex flex-wrap gap-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-full mb-0">Tipe Soal</label>
            <template x-for="type in questionTypes" :key="type.id">
              <button @click="changeQuestionType(q, type.id)"
                      :class="q.type === type.id ? 'bg-purple-100 dark:bg-purple-900/30 border-purple-400 text-purple-700 dark:text-purple-300' : 'bg-gray-50 dark:bg-gray-700 border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:border-purple-300'"
                      class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium border rounded-lg transition-all">
                <span x-html="type.icon"></span>
                <span x-text="type.label"></span>
              </button>
            </template>
          </div>

          <!-- ===== MULTIPLE CHOICE ===== -->
          <div x-show="q.type === 'multiple_choice' || q.type === 'checkbox'" class="space-y-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              Pilihan Jawaban
              <span x-show="q.type === 'checkbox'" class="ml-1 text-purple-500">(bisa lebih dari satu)</span>
            </label>
            <template x-for="(opt, oIndex) in q.options" :key="oIndex">
              <div class="option-row flex items-center gap-2 p-2 rounded-lg border transition-all"
                   :class="isCorrectOption(q, oIndex) ? 'correct-option border-green-300 dark:border-green-700' : 'border-gray-200 dark:border-gray-700'">
                <!-- Correct toggle -->
                <button @click="toggleCorrect(q, oIndex)"
                        :class="isCorrectOption(q, oIndex) ? 'text-green-500' : 'text-gray-300 hover:text-green-400'"
                        class="flex-shrink-0 transition-colors" :title="isCorrectOption(q, oIndex) ? 'Jawaban benar' : 'Tandai sebagai benar'">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" :fill="isCorrectOption(q, oIndex) ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </button>
                <!-- Option label -->
                <span class="text-xs font-bold text-gray-400 dark:text-gray-500 w-5" x-text="String.fromCharCode(65 + oIndex)"></span>
                <!-- Option text -->
                <input type="text" x-model="opt.text" :placeholder="'Pilihan ' + String.fromCharCode(65 + oIndex)"
                       class="flex-1 text-sm bg-transparent border-none outline-none text-gray-800 dark:text-gray-200 placeholder-gray-400">
                <!-- Delete option -->
                <button @click="removeOption(q, oIndex)" x-show="q.options.length > 2"
                        class="option-delete p-1 rounded text-gray-400 hover:text-red-500 transition-colors flex-shrink-0">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
              </div>
            </template>
            <button @click="addOption(q)"
                    class="flex items-center gap-2 text-sm text-purple-600 dark:text-purple-400 hover:text-purple-700 font-medium mt-1 transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
              Tambah pilihan
            </button>
          </div>

          <!-- ===== TRUE/FALSE ===== -->
          <div x-show="q.type === 'true_false'" class="space-y-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Jawaban Benar</label>
            <div class="flex gap-3">
              <button @click="q.correctAnswer = 'true'"
                      :class="q.correctAnswer === 'true' ? 'bg-green-100 dark:bg-green-900/30 border-green-400 text-green-700 dark:text-green-300' : 'bg-gray-50 dark:bg-gray-700 border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400'"
                      class="flex-1 py-3 text-sm font-semibold border-2 rounded-xl transition-all hover:border-green-300">
                ✓ Benar (True)
              </button>
              <button @click="q.correctAnswer = 'false'"
                      :class="q.correctAnswer === 'false' ? 'bg-red-100 dark:bg-red-900/30 border-red-400 text-red-700 dark:text-red-300' : 'bg-gray-50 dark:bg-gray-700 border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400'"
                      class="flex-1 py-3 text-sm font-semibold border-2 rounded-xl transition-all hover:border-red-300">
                ✗ Salah (False)
              </button>
            </div>
          </div>

          <!-- ===== SHORT ANSWER / ESSAY ===== -->
          <div x-show="q.type === 'short_answer' || q.type === 'essay'" class="space-y-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kunci Jawaban (opsional)</label>
            <template x-if="q.type === 'short_answer'">
              <input type="text" x-model="q.correctAnswer" placeholder="Masukkan jawaban yang diterima..."
                     class="w-full px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none">
            </template>
            <template x-if="q.type === 'essay'">
              <textarea x-model="q.correctAnswer" rows="3" placeholder="Contoh jawaban ideal (untuk referensi penilaian)..."
                        class="w-full px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none resize-none"></textarea>
            </template>
          </div>

          <!-- ===== RATING ===== -->
          <div x-show="q.type === 'rating'" class="space-y-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Skala Rating</label>
            <div class="flex items-center gap-4">
              <div class="flex items-center gap-2">
                <span class="text-sm text-gray-600 dark:text-gray-400">Min:</span>
                <input type="number" x-model.number="q.ratingMin" min="0" max="5"
                       class="w-16 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
              </div>
              <div class="flex items-center gap-2">
                <span class="text-sm text-gray-600 dark:text-gray-400">Max:</span>
                <input type="number" x-model.number="q.ratingMax" min="2" max="10"
                       class="w-16 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
              </div>
            </div>
            <div class="flex gap-1 mt-2">
              <template x-for="i in (q.ratingMax - q.ratingMin + 1)" :key="i">
                <div class="flex-1 h-8 bg-purple-100 dark:bg-purple-900/30 rounded flex items-center justify-center text-xs font-bold text-purple-600 dark:text-purple-400"
                     x-text="q.ratingMin + i - 1"></div>
              </template>
            </div>
          </div>

          <!-- ===== DROPDOWN ===== -->
          <div x-show="q.type === 'dropdown'" class="space-y-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pilihan Dropdown</label>
            <template x-for="(opt, oIndex) in q.options" :key="oIndex">
              <div class="flex items-center gap-2">
                <button @click="q.correctAnswer = oIndex"
                        :class="q.correctAnswer === oIndex ? 'text-green-500' : 'text-gray-300 hover:text-green-400'"
                        class="flex-shrink-0 transition-colors">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" :fill="q.correctAnswer === oIndex ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </button>
                <input type="text" x-model="opt.text" :placeholder="'Opsi ' + (oIndex + 1)"
                       class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
                <button @click="removeOption(q, oIndex)" x-show="q.options.length > 2"
                        class="p-1.5 rounded text-gray-400 hover:text-red-500 transition-colors">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
              </div>
            </template>
            <button @click="addOption(q)" class="flex items-center gap-2 text-sm text-purple-600 dark:text-purple-400 hover:text-purple-700 font-medium mt-1">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
              Tambah opsi
            </button>
          </div>

          <!-- ===== DATE / TIME ===== -->
          <div x-show="q.type === 'date' || q.type === 'time'" class="space-y-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Jawaban Benar (opsional)</label>
            <input :type="q.type" x-model="q.correctAnswer"
                   class="px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
          </div>

          <!-- ===== FILL IN THE BLANK ===== -->
          <div x-show="q.type === 'fill_blank'" class="space-y-2">
            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Jawaban yang Diterima</label>
            <p class="text-xs text-gray-500 dark:text-gray-400">Pisahkan dengan koma untuk beberapa jawaban yang diterima</p>
            <input type="text" x-model="q.correctAnswer" placeholder="jawaban1, jawaban2, ..."
                   class="w-full px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
          </div>

          <!-- Footer settings -->
          <div class="flex flex-wrap items-center gap-4 pt-3 border-t border-gray-100 dark:border-gray-700">
            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 cursor-pointer">
              <input type="checkbox" x-model="q.required" class="rounded text-purple-600">
              Wajib diisi
            </label>
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" /></svg>
              <span>Poin:</span>
              <input type="number" x-model.number="q.points" min="0" max="100"
                     class="w-16 px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
            </div>
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" /></svg>
              <input type="text" x-model="q.hint" placeholder="Petunjuk (opsional)..."
                     class="px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none w-48">
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>

  <!-- Empty state -->
  <div x-show="questions.length === 0" class="text-center py-20">
    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-purple-100 dark:bg-purple-900/30 mb-4">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
    </div>
    <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-2">Belum ada soal</h3>
    <p class="text-sm text-gray-500 dark:text-gray-500 mb-6">Klik "Tambah Soal" untuk mulai membuat quiz</p>
    <button @click="addQuestion('multiple_choice')"
            class="inline-flex items-center gap-2 px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-xl shadow-sm transition-all">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
      Tambah Soal Pertama
    </button>
  </div>
</div>

<!-- ===== PREVIEW MODE ===== -->
<div x-show="viewMode === 'preview'" class="max-w-2xl mx-auto px-4 py-8">

  <!-- Quiz cover -->
  <div class="quiz-header-gradient rounded-2xl p-8 text-white mb-6 text-center shadow-lg">
    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-white/20 mb-4">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
    </div>
    <h1 class="text-2xl font-bold mb-2" x-text="quiz.title || 'Quiz Tanpa Judul'"></h1>
    <p class="text-white/80 text-sm mb-4" x-text="quiz.description || ''"></p>
    <div class="flex justify-center gap-6 text-sm">
      <div class="flex items-center gap-1.5 bg-white/20 rounded-lg px-3 py-1.5">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <span x-text="questions.length + ' Soal'"></span>
      </div>
      <div x-show="quiz.timeLimit > 0" class="flex items-center gap-1.5 bg-white/20 rounded-lg px-3 py-1.5">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <span x-text="quiz.timeLimit + ' Menit'"></span>
      </div>
      <div class="flex items-center gap-1.5 bg-white/20 rounded-lg px-3 py-1.5">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" /></svg>
        <span x-text="getTotalPoints() + ' Poin'"></span>
      </div>
    </div>
  </div>

  <!-- Preview questions -->
  <div x-show="!previewSubmitted" class="space-y-4">
    <template x-for="(q, qIndex) in questions" :key="q.id">
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <div class="flex items-start gap-3 mb-4">
          <span class="flex-shrink-0 w-7 h-7 rounded-full bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 text-xs font-bold flex items-center justify-center" x-text="qIndex + 1"></span>
          <div class="flex-1">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-200" x-text="q.text || 'Pertanyaan...'"></p>
            <p x-show="q.hint" class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic" x-text="'Petunjuk: ' + q.hint"></p>
          </div>
          <span x-show="q.required" class="text-red-500 text-sm font-bold">*</span>
        </div>

        <!-- Multiple choice preview -->
        <div x-show="q.type === 'multiple_choice'" class="space-y-2">
          <template x-for="(opt, oIndex) in q.options" :key="oIndex">
            <label class="preview-option flex items-center gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer"
                   :class="previewAnswers[q.id] === oIndex ? 'selected' : ''">
              <input type="radio" :name="'q_' + q.id" :value="oIndex" x-model.number="previewAnswers[q.id]" class="text-purple-600">
              <span class="text-sm text-gray-700 dark:text-gray-300" x-text="opt.text || 'Pilihan ' + String.fromCharCode(65 + oIndex)"></span>
            </label>
          </template>
        </div>

        <!-- Checkbox preview -->
        <div x-show="q.type === 'checkbox'" class="space-y-2">
          <template x-for="(opt, oIndex) in q.options" :key="oIndex">
            <label class="preview-option flex items-center gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer"
                   :class="isChecked(q.id, oIndex) ? 'selected' : ''">
              <input type="checkbox" :value="oIndex" @change="toggleCheckbox(q.id, oIndex)" :checked="isChecked(q.id, oIndex)" class="rounded text-purple-600">
              <span class="text-sm text-gray-700 dark:text-gray-300" x-text="opt.text || 'Pilihan ' + String.fromCharCode(65 + oIndex)"></span>
            </label>
          </template>
        </div>

        <!-- True/False preview -->
        <div x-show="q.type === 'true_false'" class="flex gap-3">
          <label class="preview-option flex-1 flex items-center justify-center gap-2 p-3 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer"
                 :class="previewAnswers[q.id] === 'true' ? 'selected' : ''">
            <input type="radio" :name="'q_' + q.id" value="true" x-model="previewAnswers[q.id]" class="text-green-600">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">✓ Benar</span>
          </label>
          <label class="preview-option flex-1 flex items-center justify-center gap-2 p-3 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer"
                 :class="previewAnswers[q.id] === 'false' ? 'selected' : ''">
            <input type="radio" :name="'q_' + q.id" value="false" x-model="previewAnswers[q.id]" class="text-red-600">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">✗ Salah</span>
          </label>
        </div>

        <!-- Short answer preview -->
        <div x-show="q.type === 'short_answer'">
          <input type="text" x-model="previewAnswers[q.id]" placeholder="Ketik jawaban Anda..."
                 class="w-full px-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
        </div>

        <!-- Essay preview -->
        <div x-show="q.type === 'essay'">
          <textarea x-model="previewAnswers[q.id]" rows="4" placeholder="Tulis jawaban Anda..."
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none resize-none"></textarea>
        </div>

        <!-- Rating preview -->
        <div x-show="q.type === 'rating'" class="flex gap-2 flex-wrap">
          <template x-for="i in (q.ratingMax - q.ratingMin + 1)" :key="i">
            <button @click="previewAnswers[q.id] = q.ratingMin + i - 1"
                    :class="previewAnswers[q.id] === (q.ratingMin + i - 1) ? 'bg-purple-600 text-white border-purple-600' : 'bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-400 border-gray-200 dark:border-gray-600 hover:border-purple-400'"
                    class="w-10 h-10 rounded-full border-2 text-sm font-bold transition-all"
                    x-text="q.ratingMin + i - 1"></button>
          </template>
        </div>

        <!-- Dropdown preview -->
        <div x-show="q.type === 'dropdown'">
          <select x-model.number="previewAnswers[q.id]"
                  class="w-full px-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
            <option value="">-- Pilih jawaban --</option>
            <template x-for="(opt, oIndex) in q.options" :key="oIndex">
              <option :value="oIndex" x-text="opt.text || 'Opsi ' + (oIndex + 1)"></option>
            </template>
          </select>
        </div>

        <!-- Date preview -->
        <div x-show="q.type === 'date'">
          <input type="date" x-model="previewAnswers[q.id]"
                 class="px-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
        </div>

        <!-- Time preview -->
        <div x-show="q.type === 'time'">
          <input type="time" x-model="previewAnswers[q.id]"
                 class="px-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
        </div>

        <!-- Fill blank preview -->
        <div x-show="q.type === 'fill_blank'">
          <input type="text" x-model="previewAnswers[q.id]" placeholder="Isi jawaban..."
                 class="w-full px-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-purple-500 outline-none">
        </div>

        <!-- Points badge -->
        <div x-show="q.points > 0" class="mt-3 flex justify-end">
          <span class="text-xs text-purple-600 dark:text-purple-400 font-medium bg-purple-50 dark:bg-purple-900/20 px-2 py-0.5 rounded-full" x-text="q.points + ' poin'"></span>
        </div>
      </div>
    </template>

    <!-- Submit button -->
    <button x-show="questions.length > 0" @click="submitPreview()"
            class="w-full py-3.5 bg-purple-600 hover:bg-purple-700 text-white font-semibold rounded-xl shadow-sm transition-all duration-200 flex items-center justify-center gap-2">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
      Kirim Jawaban
    </button>
  </div>

  <!-- Results screen -->
  <div x-show="previewSubmitted" class="space-y-4">
    <!-- Score card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-8 text-center">
      <div class="score-circle mx-auto mb-4" :style="'--pct: ' + getScorePercent() + '%'">
        <div class="relative z-10 text-center">
          <div class="text-2xl font-bold text-purple-700 dark:text-purple-300" x-text="getScore() + '/' + getTotalPoints()"></div>
          <div class="text-xs text-gray-500">poin</div>
        </div>
      </div>
      <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-1">
        <span x-text="getScorePercent() >= 80 ? '🎉 Luar Biasa!' : getScorePercent() >= 60 ? '👍 Bagus!' : '📚 Perlu Belajar Lagi'"></span>
      </h2>
      <p class="text-gray-500 dark:text-gray-400 text-sm" x-text="'Skor Anda: ' + Math.round(getScorePercent()) + '%'"></p>
      <button @click="resetPreview()" class="mt-4 px-6 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-xl transition-all">
        Coba Lagi
      </button>
    </div>

    <!-- Answer review -->
    <template x-for="(q, qIndex) in questions" :key="q.id">
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border overflow-hidden"
           :class="isAnswerCorrect(q) ? 'border-green-300 dark:border-green-700' : 'border-red-300 dark:border-red-700'">
        <div class="flex items-center gap-2 px-5 py-3 border-b"
             :class="isAnswerCorrect(q) ? 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800' : 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800'">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" :class="isAnswerCorrect(q) ? 'text-green-500' : 'text-red-500'" fill="currentColor" viewBox="0 0 20 20">
            <template x-if="isAnswerCorrect(q)"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></template>
            <template x-if="!isAnswerCorrect(q)"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" /></template>
          </svg>
          <span class="text-sm font-semibold" :class="isAnswerCorrect(q) ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-300'" x-text="'Soal ' + (qIndex + 1) + ': ' + (isAnswerCorrect(q) ? 'Benar' : 'Salah')"></span>
          <span class="ml-auto text-xs font-medium" :class="isAnswerCorrect(q) ? 'text-green-600' : 'text-red-600'" x-text="isAnswerCorrect(q) ? '+' + q.points + ' poin' : '0 poin'"></span>
        </div>
        <div class="p-5">
          <p class="text-sm font-medium text-gray-800 dark:text-gray-200 mb-2" x-text="q.text"></p>
          <p class="text-xs text-gray-500 dark:text-gray-400">Jawaban Anda: <span class="font-medium text-gray-700 dark:text-gray-300" x-text="getAnswerDisplay(q)"></span></p>
          <p x-show="!isAnswerCorrect(q) && q.type !== 'essay'" class="text-xs text-green-600 dark:text-green-400 mt-1">Jawaban benar: <span class="font-medium" x-text="getCorrectDisplay(q)"></span></p>
        </div>
      </div>
    </template>
  </div>
</div>

<!-- ===== IMPORT MODAL ===== -->
<div x-show="showImportModal" class="fixed inset-0 z-50 flex items-center justify-center modal-backdrop" @click.self="showImportModal=false">
  <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden" x-transition>
    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
      <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
        Import Quiz dari Excel
      </h3>
      <button @click="showImportModal=false" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
      </button>
    </div>
    <div class="p-6 space-y-4">
      <!-- Format info -->
      <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4">
        <h4 class="text-sm font-semibold text-blue-800 dark:text-blue-300 mb-2 flex items-center gap-1.5">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
          Format Excel yang Diperlukan
        </h4>
        <div class="text-xs text-blue-700 dark:text-blue-300 space-y-1">
          <p>Kolom yang diperlukan (baris pertama = header):</p>
          <div class="font-mono bg-blue-100 dark:bg-blue-900/40 rounded-lg p-2 mt-1 overflow-x-auto whitespace-nowrap">
            type | text | optionA | optionB | optionC | optionD | correct | points | required | hint
          </div>
          <p class="mt-2">Tipe yang valid: <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">multiple_choice</code>, <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">checkbox</code>, <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">true_false</code>, <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">short_answer</code>, <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">essay</code>, <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">rating</code>, <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">dropdown</code>, <code class="bg-blue-100 dark:bg-blue-900/40 px-1 rounded">fill_blank</code></p>
        </div>
      </div>

      <!-- Download template -->
      <button @click="downloadTemplate()"
              class="w-full flex items-center justify-center gap-2 py-2.5 border-2 border-dashed border-green-300 dark:border-green-700 text-green-700 dark:text-green-400 rounded-xl hover:bg-green-50 dark:hover:bg-green-900/20 text-sm font-medium transition-all">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
        Download Template Excel
      </button>

      <!-- Drop zone -->
      <div class="import-drop border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl p-8 text-center cursor-pointer hover:border-purple-400 transition-all"
           @dragover.prevent="$el.classList.add('drag-over')"
           @dragleave="$el.classList.remove('drag-over')"
           @drop.prevent="handleImportDrop($event); $el.classList.remove('drag-over')"
           @click="$refs.importFile.click()">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Drag & drop file Excel di sini</p>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">atau klik untuk memilih file (.xlsx, .xls)</p>
        <input type="file" x-ref="importFile" accept=".xlsx,.xls" class="hidden" @change="handleImportFile($event)">
      </div>

      <!-- Import status -->
      <div x-show="importStatus" x-text="importStatus"
           :class="importError ? 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 border-red-200 dark:border-red-800' : 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-300 border-green-200 dark:border-green-800'"
           class="text-sm p-3 rounded-xl border"></div>
    </div>
  </div>
</div>

<!-- ===== TOAST CONTAINER ===== -->
<div id="quiz-toast-container" class="fixed bottom-4 right-4 z-50 flex flex-col gap-2"></div>

<!-- ===== FLOATING SAVE INDICATOR ===== -->
<div x-show="questions.length > 0 && viewMode === 'builder'" class="fab">
  <button @click="viewMode='preview'"
          class="flex items-center gap-2 px-5 py-3 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-full shadow-lg transition-all">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
    Preview Quiz
  </button>
</div>

<script>
function quizApp() {
  return {
    viewMode: 'builder',
    isDark: false,
    activeQuestion: null,
    showImportModal: false,
    importStatus: '',
    importError: false,
    previewAnswers: {},
    previewSubmitted: false,

    quiz: {
      title: '',
      description: '',
      showScore: true,
      shuffleQuestions: false,
      shuffleOptions: false,
      timeLimit: 0,
    },

    questions: [],

    questionTypes: [
      { id: 'multiple_choice', label: 'Pilihan Ganda', desc: 'Satu jawaban benar', icon: '<svg class="h-4 w-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="currentColor"/></svg>' },
      { id: 'checkbox', label: 'Kotak Centang', desc: 'Beberapa jawaban benar', icon: '<svg class="h-4 w-4 text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' },
      { id: 'true_false', label: 'Benar/Salah', desc: 'Pilihan dua opsi', icon: '<svg class="h-4 w-4 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>' },
      { id: 'short_answer', label: 'Jawaban Singkat', desc: 'Teks pendek', icon: '<svg class="h-4 w-4 text-yellow-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h12"/></svg>' },
      { id: 'essay', label: 'Esai', desc: 'Jawaban panjang', icon: '<svg class="h-4 w-4 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h12"/></svg>' },
      { id: 'rating', label: 'Rating', desc: 'Skala numerik', icon: '<svg class="h-4 w-4 text-amber-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>' },
      { id: 'dropdown', label: 'Dropdown', desc: 'Pilih dari daftar', icon: '<svg class="h-4 w-4 text-teal-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4M8 15l4 4 4-4"/></svg>' },
      { id: 'fill_blank', label: 'Isi Kosong', desc: 'Lengkapi kalimat', icon: '<svg class="h-4 w-4 text-pink-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>' },
      { id: 'date', label: 'Tanggal', desc: 'Pilih tanggal', icon: '<svg class="h-4 w-4 text-cyan-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>' },
      { id: 'time', label: 'Waktu', desc: 'Pilih waktu', icon: '<svg class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' },
    ],

    init() {
      // Theme
      this.isDark = localStorage.getItem('darkMode') === 'enabled';
      if (this.isDark) document.documentElement.classList.add('dark');

      // Load saved quiz
      const saved = localStorage.getItem('quiz_builder_data');
      if (saved) {
        try {
          const data = JSON.parse(saved);
          this.quiz = data.quiz || this.quiz;
          this.questions = data.questions || [];
        } catch(e) {}
      }

      // Init sortable after DOM ready
      this.$nextTick(() => {
        this.initSortable();
      });
    },

    initSortable() {
      const el = document.getElementById('questions-sortable');
      if (el && typeof Sortable !== 'undefined') {
        Sortable.create(el, {
          handle: '.drag-handle',
          animation: 150,
          ghostClass: 'sortable-ghost',
          dragClass: 'sortable-drag',
          onEnd: (evt) => {
            const moved = this.questions.splice(evt.oldIndex, 1)[0];
            this.questions.splice(evt.newIndex, 0, moved);
          }
        });
      }
    },

    toggleTheme() {
      this.isDark = !this.isDark;
      document.documentElement.classList.toggle('dark', this.isDark);
      localStorage.setItem('darkMode', this.isDark ? 'enabled' : 'disabled');
    },

    generateId() {
      return 'q_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    },

    addQuestion(type) {
      const q = this.createQuestion(type);
      this.questions.push(q);
      this.activeQuestion = q.id;
      this.$nextTick(() => {
        const el = document.querySelector(`[data-id="${q.id}"]`);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
      this.showToast('Soal baru ditambahkan', 'success');
    },

    createQuestion(type) {
      const base = {
        id: this.generateId(),
        type,
        text: '',
        required: false,
        points: 1,
        hint: '',
        correctAnswer: null,
      };

      if (['multiple_choice', 'checkbox', 'dropdown'].includes(type)) {
        base.options = [
          { text: '' }, { text: '' }, { text: '' }, { text: '' }
        ];
        if (type === 'checkbox') base.correctAnswers = [];
        if (type === 'dropdown') base.correctAnswer = null;
      }

      if (type === 'true_false') base.correctAnswer = null;
      if (type === 'rating') { base.ratingMin = 1; base.ratingMax = 5; }

      return base;
    },

    changeQuestionType(q, newType) {
      const oldType = q.type;
      q.type = newType;

      if (['multiple_choice', 'checkbox', 'dropdown'].includes(newType)) {
        if (!q.options || q.options.length === 0) {
          q.options = [{ text: '' }, { text: '' }, { text: '' }, { text: '' }];
        }
        if (newType === 'checkbox' && !q.correctAnswers) q.correctAnswers = [];
        if (newType !== 'checkbox') delete q.correctAnswers;
      }

      if (newType === 'rating') {
        if (!q.ratingMin) q.ratingMin = 1;
        if (!q.ratingMax) q.ratingMax = 5;
      }

      q.correctAnswer = null;
    },

    toggleQuestion(id) {
      this.activeQuestion = this.activeQuestion === id ? null : id;
    },

    duplicateQuestion(index) {
      const original = this.questions[index];
      const copy = JSON.parse(JSON.stringify(original));
      copy.id = this.generateId();
      copy.text = copy.text + ' (Salinan)';
      this.questions.splice(index + 1, 0, copy);
      this.activeQuestion = copy.id;
      this.showToast('Soal berhasil diduplikat', 'info');
    },

    deleteQuestion(index) {
      const q = this.questions[index];
      if (this.activeQuestion === q.id) this.activeQuestion = null;
      this.questions.splice(index, 1);
      this.showToast('Soal dihapus', 'warning');
    },

    addOption(q) {
      if (!q.options) q.options = [];
      if (q.options.length < 10) {
        q.options.push({ text: '' });
      } else {
        this.showToast('Maksimal 10 pilihan', 'warning');
      }
    },

    removeOption(q, index) {
      q.options.splice(index, 1);
      if (q.type === 'multiple_choice' && q.correctAnswer >= q.options.length) {
        q.correctAnswer = null;
      }
    },

    isCorrectOption(q, index) {
      if (q.type === 'checkbox') return q.correctAnswers && q.correctAnswers.includes(index);
      return q.correctAnswer === index;
    },

    toggleCorrect(q, index) {
      if (q.type === 'checkbox') {
        if (!q.correctAnswers) q.correctAnswers = [];
        const i = q.correctAnswers.indexOf(index);
        if (i === -1) q.correctAnswers.push(index);
        else q.correctAnswers.splice(i, 1);
      } else {
        q.correctAnswer = q.correctAnswer === index ? null : index;
      }
    },

    getTypeLabel(type) {
      const map = {
        multiple_choice: 'Pilihan Ganda',
        checkbox: 'Checkbox',
        true_false: 'Benar/Salah',
        short_answer: 'Jawaban Singkat',
        essay: 'Esai',
        rating: 'Rating',
        dropdown: 'Dropdown',
        fill_blank: 'Isi Kosong',
        date: 'Tanggal',
        time: 'Waktu',
      };
      return map[type] || type;
    },

    getTypeBadgeClass(type) {
      const map = {
        multiple_choice: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
        checkbox: 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300',
        true_false: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
        short_answer: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
        essay: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300',
        rating: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
        dropdown: 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-300',
        fill_blank: 'bg-pink-100 text-pink-700 dark:bg-pink-900/30 dark:text-pink-300',
        date: 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/30 dark:text-cyan-300',
        time: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300',
      };
      return map[type] || 'bg-gray-100 text-gray-700';
    },

    getTotalPoints() {
      return this.questions.reduce((sum, q) => sum + (q.points || 0), 0);
    },

    saveQuiz() {
      const data = { quiz: this.quiz, questions: this.questions };
      localStorage.setItem('quiz_builder_data', JSON.stringify(data));
      this.showToast('Quiz berhasil disimpan!', 'success');
    },

    // ===== EXPORT TO EXCEL =====
    exportToExcel() {
      if (this.questions.length === 0) {
        this.showToast('Tidak ada soal untuk diekspor', 'warning');
        return;
      }

      const rows = [
        ['type', 'text', 'optionA', 'optionB', 'optionC', 'optionD', 'optionE', 'correct', 'points', 'required', 'hint', 'ratingMin', 'ratingMax']
      ];

      this.questions.forEach(q => {
        const opts = q.options || [];
        let correct = '';

        if (q.type === 'multiple_choice' || q.type === 'dropdown') {
          correct = q.correctAnswer !== null ? String.fromCharCode(65 + q.correctAnswer) : '';
        } else if (q.type === 'checkbox') {
          correct = (q.correctAnswers || []).map(i => String.fromCharCode(65 + i)).join(',');
        } else if (q.type === 'true_false') {
          correct = q.correctAnswer || '';
        } else {
          correct = q.correctAnswer || '';
        }

        rows.push([
          q.type,
          q.text || '',
          opts[0] ? opts[0].text : '',
          opts[1] ? opts[1].text : '',
          opts[2] ? opts[2].text : '',
          opts[3] ? opts[3].text : '',
          opts[4] ? opts[4].text : '',
          correct,
          q.points || 1,
          q.required ? 'yes' : 'no',
          q.hint || '',
          q.ratingMin || '',
          q.ratingMax || '',
        ]);
      });

      // Quiz info sheet
      const infoRows = [
        ['title', this.quiz.title || ''],
        ['description', this.quiz.description || ''],
        ['timeLimit', this.quiz.timeLimit || 0],
        ['showScore', this.quiz.showScore ? 'yes' : 'no'],
        ['shuffleQuestions', this.quiz.shuffleQuestions ? 'yes' : 'no'],
        ['shuffleOptions', this.quiz.shuffleOptions ? 'yes' : 'no'],
      ];

      const wb = XLSX.utils.book_new();
      const wsQuestions = XLSX.utils.aoa_to_sheet(rows);
      const wsInfo = XLSX.utils.aoa_to_sheet(infoRows);

      // Style header row
      wsQuestions['!cols'] = [
        {wch:16},{wch:40},{wch:20},{wch:20},{wch:20},{wch:20},{wch:20},{wch:12},{wch:8},{wch:10},{wch:20},{wch:10},{wch:10}
      ];

      XLSX.utils.book_append_sheet(wb, wsQuestions, 'Questions');
      XLSX.utils.book_append_sheet(wb, wsInfo, 'Quiz Info');

      const filename = (this.quiz.title || 'quiz') + '_' + new Date().toISOString().slice(0,10) + '.xlsx';
      XLSX.writeFile(wb, filename);
      this.showToast('Quiz berhasil diekspor ke Excel!', 'success');
    },

    // ===== DOWNLOAD TEMPLATE =====
    downloadTemplate() {
      const rows = [
        ['type', 'text', 'optionA', 'optionB', 'optionC', 'optionD', 'optionE', 'correct', 'points', 'required', 'hint', 'ratingMin', 'ratingMax'],
        ['multiple_choice', 'Ibu kota Indonesia adalah?', 'Jakarta', 'Surabaya', 'Bandung', 'Medan', '', 'A', 1, 'yes', '', '', ''],
        ['checkbox', 'Pilih bilangan prima:', '2', '3', '4', '5', '6', 'A,B,D', 2, 'no', '', '', ''],
        ['true_false', 'Matahari terbit dari timur', '', '', '', '', '', 'true', 1, 'yes', '', '', ''],
        ['short_answer', 'Sebutkan rumus luas lingkaran', '', '', '', '', '', 'πr²', 1, 'no', 'Gunakan simbol π', '', ''],
        ['essay', 'Jelaskan pengertian demokrasi', '', '', '', '', '', '', 2, 'no', '', '', ''],
        ['rating', 'Seberapa puas Anda dengan layanan ini?', '', '', '', '', '', '', 1, 'no', '', 1, 5],
        ['dropdown', 'Pilih warna bendera Indonesia:', 'Merah-Putih', 'Merah-Biru', 'Putih-Hijau', '', '', 'A', 1, 'yes', '', '', ''],
        ['fill_blank', 'Pancasila terdiri dari ___ sila', '', '', '', '', '', '5, lima', 1, 'yes', '', '', ''],
      ];

      const wb = XLSX.utils.book_new();
      const ws = XLSX.utils.aoa_to_sheet(rows);
      ws['!cols'] = [
        {wch:16},{wch:40},{wch:20},{wch:20},{wch:20},{wch:20},{wch:20},{wch:12},{wch:8},{wch:10},{wch:20},{wch:10},{wch:10}
      ];
      XLSX.utils.book_append_sheet(wb, ws, 'Questions');
      XLSX.writeFile(wb, 'template_quiz.xlsx');
      this.showToast('Template berhasil diunduh', 'success');
    },

    // ===== IMPORT FROM EXCEL =====
    handleImportDrop(e) {
      const file = e.dataTransfer.files[0];
      if (file) this.processImportFile(file);
    },

    handleImportFile(e) {
      const file = e.target.files[0];
      if (file) this.processImportFile(file);
    },

    processImportFile(file) {
      if (!file.name.match(/\.(xlsx|xls)$/i)) {
        this.importStatus = 'Error: File harus berformat .xlsx atau .xls';
        this.importError = true;
        return;
      }

      const reader = new FileReader();
      reader.onload = (e) => {
        try {
          const data = new Uint8Array(e.target.result);
          const wb = XLSX.read(data, { type: 'array' });

          // Read quiz info if exists
          if (wb.SheetNames.includes('Quiz Info')) {
            const wsInfo = wb.Sheets['Quiz Info'];
            const infoData = XLSX.utils.sheet_to_json(wsInfo, { header: 1 });
            infoData.forEach(row => {
              if (row[0] === 'title') this.quiz.title = row[1] || '';
              if (row[0] === 'description') this.quiz.description = row[1] || '';
              if (row[0] === 'timeLimit') this.quiz.timeLimit = parseInt(row[1]) || 0;
              if (row[0] === 'showScore') this.quiz.showScore = row[1] === 'yes';
              if (row[0] === 'shuffleQuestions') this.quiz.shuffleQuestions = row[1] === 'yes';
              if (row[0] === 'shuffleOptions') this.quiz.shuffleOptions = row[1] === 'yes';
            });
          }

          // Read questions
          const wsName = wb.SheetNames.includes('Questions') ? 'Questions' : wb.SheetNames[0];
          const ws = wb.Sheets[wsName];
          const jsonData = XLSX.utils.sheet_to_json(ws, { header: 1 });

          if (jsonData.length < 2) {
            this.importStatus = 'Error: File kosong atau format tidak valid';
            this.importError = true;
            return;
          }

          const headers = jsonData[0].map(h => String(h).toLowerCase().trim());
          const getCol = (name) => headers.indexOf(name);

          const imported = [];
          const validTypes = ['multiple_choice','checkbox','true_false','short_answer','essay','rating','dropdown','fill_blank','date','time'];

          for (let i = 1; i < jsonData.length; i++) {
            const row = jsonData[i];
            if (!row || row.length === 0) continue;

            const type = String(row[getCol('type')] || '').trim().toLowerCase();
            if (!validTypes.includes(type)) continue;

            const text = String(row[getCol('text')] || '').trim();
            if (!text) continue;

            const q = this.createQuestion(type);
            q.text = text;
            q.points = parseInt(row[getCol('points')]) || 1;
            q.required = String(row[getCol('required')] || '').toLowerCase() === 'yes';
            q.hint = String(row[getCol('hint')] || '').trim();

            const optCols = ['optiona','optionb','optionc','optiond','optione'];
            if (['multiple_choice','checkbox','dropdown'].includes(type)) {
              q.options = optCols
                .map(col => ({ text: String(row[getCol(col)] || '').trim() }))
                .filter(o => o.text);
              if (q.options.length < 2) q.options = [{ text: '' }, { text: '' }];

              const correct = String(row[getCol('correct')] || '').trim().toUpperCase();
              if (type === 'checkbox') {
                q.correctAnswers = correct.split(',').map(c => c.trim().charCodeAt(0) - 65).filter(n => n >= 0 && n < q.options.length);
              } else {
                const idx = correct.charCodeAt(0) - 65;
                q.correctAnswer = (idx >= 0 && idx < q.options.length) ? idx : null;
              }
            } else if (type === 'rating') {
              q.ratingMin = parseInt(row[getCol('ratingmin')]) || 1;
              q.ratingMax = parseInt(row[getCol('ratingmax')]) || 5;
            } else {
              q.correctAnswer = String(row[getCol('correct')] || '').trim();
            }

            imported.push(q);
          }

          if (imported.length === 0) {
            this.importStatus = 'Error: Tidak ada soal valid yang ditemukan';
            this.importError = true;
            return;
          }

          this.questions = [...this.questions, ...imported];
          this.importStatus = `✓ Berhasil mengimpor ${imported.length} soal!`;
          this.importError = false;
          this.showToast(`${imported.length} soal berhasil diimpor!`, 'success');

          setTimeout(() => {
            this.showImportModal = false;
            this.importStatus = '';
          }, 2000);

        } catch(err) {
          this.importStatus = 'Error: Gagal membaca file - ' + err.message;
          this.importError = true;
        }
      };
      reader.readAsArrayBuffer(file);
    },

    // ===== PREVIEW LOGIC =====
    isChecked(qId, optIndex) {
      const arr = this.previewAnswers[qId];
      return Array.isArray(arr) && arr.includes(optIndex);
    },

    toggleCheckbox(qId, optIndex) {
      if (!Array.isArray(this.previewAnswers[qId])) {
        this.previewAnswers[qId] = [];
      }
      const arr = this.previewAnswers[qId];
      const i = arr.indexOf(optIndex);
      if (i === -1) arr.push(optIndex);
      else arr.splice(i, 1);
    },

    submitPreview() {
      // Check required
      for (const q of this.questions) {
        if (q.required) {
          const ans = this.previewAnswers[q.id];
          if (ans === undefined || ans === null || ans === '' || (Array.isArray(ans) && ans.length === 0)) {
            this.showToast(`Soal "${q.text.substring(0,30)}..." wajib diisi`, 'error');
            return;
          }
        }
      }
      this.previewSubmitted = true;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    resetPreview() {
      this.previewAnswers = {};
      this.previewSubmitted = false;
    },

    isAnswerCorrect(q) {
      const ans = this.previewAnswers[q.id];
      if (q.type === 'multiple_choice' || q.type === 'dropdown') {
        return ans === q.correctAnswer;
      }
      if (q.type === 'checkbox') {
        const correct = (q.correctAnswers || []).sort().join(',');
        const given = Array.isArray(ans) ? [...ans].sort().join(',') : '';
        return correct === given;
      }
      if (q.type === 'true_false') {
        return String(ans) === String(q.correctAnswer);
      }
      if (q.type === 'short_answer' || q.type === 'fill_blank') {
        if (!q.correctAnswer) return false;
        const accepted = q.correctAnswer.split(',').map(s => s.trim().toLowerCase());
        return accepted.includes(String(ans || '').trim().toLowerCase());
      }
      if (q.type === 'rating' || q.type === 'date' || q.type === 'time') {
        return q.correctAnswer ? String(ans) === String(q.correctAnswer) : false;
      }
      return false; // essay - manual grading
    },

    getScore() {
      return this.questions.reduce((sum, q) => {
        return sum + (this.isAnswerCorrect(q) ? (q.points || 0) : 0);
      }, 0);
    },

    getScorePercent() {
      const total = this.getTotalPoints();
      if (total === 0) return 0;
      return (this.getScore() / total) * 100;
    },

    getAnswerDisplay(q) {
      const ans = this.previewAnswers[q.id];
      if (ans === undefined || ans === null || ans === '') return '(tidak dijawab)';
      if (q.type === 'multiple_choice' || q.type === 'dropdown') {
        return q.options && q.options[ans] ? q.options[ans].text : ans;
      }
      if (q.type === 'checkbox') {
        if (!Array.isArray(ans) || ans.length === 0) return '(tidak dijawab)';
        return ans.map(i => q.options && q.options[i] ? q.options[i].text : i).join(', ');
      }
      if (q.type === 'true_false') return ans === 'true' ? 'Benar' : 'Salah';
      return String(ans);
    },

    getCorrectDisplay(q) {
      if (q.type === 'multiple_choice' || q.type === 'dropdown') {
        return q.correctAnswer !== null && q.options && q.options[q.correctAnswer] ? q.options[q.correctAnswer].text : '-';
      }
      if (q.type === 'checkbox') {
        return (q.correctAnswers || []).map(i => q.options && q.options[i] ? q.options[i].text : i).join(', ');
      }
      if (q.type === 'true_false') return q.correctAnswer === 'true' ? 'Benar' : 'Salah';
      return q.correctAnswer || '-';
    },

    // ===== TOAST =====
    showToast(message, type = 'info') {
      const container = document.getElementById('quiz-toast-container');
      if (!container) return;

      const colors = {
        success: 'bg-green-100 dark:bg-green-800/80 border-green-300 text-green-800 dark:text-green-100',
        error: 'bg-red-100 dark:bg-red-800/80 border-red-300 text-red-800 dark:text-red-100',
        warning: 'bg-yellow-100 dark:bg-yellow-800/80 border-yellow-300 text-yellow-800 dark:text-yellow-100',
        info: 'bg-blue-100 dark:bg-blue-800/80 border-blue-300 text-blue-800 dark:text-blue-100',
      };

      const icons = {
        success: '✓',
        error: '✕',
        warning: '⚠',
        info: 'ℹ',
      };

      const toast = document.createElement('div');
      toast.className = `flex items-center gap-3 px-4 py-3 rounded-xl border shadow-lg text-sm font-medium max-w-xs transform transition-all duration-300 translate-x-full opacity-0 ${colors[type] || colors.info}`;
      toast.innerHTML = `<span class="font-bold">${icons[type] || 'ℹ'}</span><span>${message}</span>`;
      container.appendChild(toast);

      requestAnimationFrame(() => {
        toast.classList.remove('translate-x-full', 'opacity-0');
      });

      setTimeout(() => {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
      }, 3500);
    },
  };
}
</script>
</body>
</html>
