<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<nav class="bg-white dark:bg-gray-900 shadow-sm border-b border-gray-200 dark:border-gray-700 sticky top-0 z-40">
  <div class="max-w-5xl mx-auto px-4 sm:px-6">
    <div class="flex justify-between h-14 items-center">
      <div class="flex items-center gap-4 min-w-0">
        <a href="../" class="flex-shrink-0 flex items-center gap-2" title="Beranda SAQ Lab">
          <img src="../lab-saql.webp" alt="SAQ Lab" class="h-8 w-auto object-contain hover:scale-105 transition-transform"
               onerror="this.style.display='none'">
        </a>
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        <a href="peserta.php"
           class="text-sm font-bold truncate <?= $currentPage === 'peserta' ? 'text-green-600 dark:text-green-400' : 'text-gray-600 dark:text-gray-300 hover:text-purple-600 dark:hover:text-purple-400' ?>">
          Quiz terbuka
        </a>
      </div>
      <div class="flex items-center gap-2 flex-shrink-0">
        <a href="../" class="hidden sm:inline text-xs font-medium text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white px-2 py-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800">
          Upload tugas
        </a>
        <button onclick="toggleThemeGlobal()" id="global-theme-btn"
                class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full transition-all duration-200 border bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 dark:hover:bg-gray-700">
          <svg id="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
          <svg id="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
          <span id="theme-label">Mode Gelap</span>
        </button>
      </div>
    </div>
  </div>
</nav>
<script>
(function() {
  const isDark = localStorage.getItem('darkMode') === 'enabled';
  if (isDark) {
    document.documentElement.classList.add('dark');
    document.getElementById('theme-icon-sun')?.classList.remove('hidden');
    document.getElementById('theme-icon-moon')?.classList.add('hidden');
    if (document.getElementById('theme-label')) document.getElementById('theme-label').textContent = 'Mode Terang';
  }
})();
function toggleThemeGlobal() {
  const isDark = document.documentElement.classList.toggle('dark');
  localStorage.setItem('darkMode', isDark ? 'enabled' : 'disabled');
  document.getElementById('theme-icon-sun')?.classList.toggle('hidden', !isDark);
  document.getElementById('theme-icon-moon')?.classList.toggle('hidden', isDark);
  if (document.getElementById('theme-label')) document.getElementById('theme-label').textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
}
</script>
