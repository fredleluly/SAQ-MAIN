<?php
// Get client information
$ipAddress = $_SERVER['REMOTE_ADDR'];
$hostname = gethostbyaddr($ipAddress);
$systemUser = get_current_user();

// Include configuration
require_once 'config.php';
// Now ENABLE_FORMAT_VALIDATION constant is available
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SAQ LAB - Sistem Upload File Canggih</title>
<!-- <link rel="stylesheet" href="./output.css"> -->
<!-- tailwind css cdn -->
 <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">

<style>
:root {
    --color-primary: 59, 130, 246; /* blue-500 */
    --color-primary-dark: 37, 99, 235; /* blue-600 */
    --color-secondary: 107, 114, 128; /* gray-500 */
    --color-success: 34, 197, 94; /* green-500 */
    --color-danger: 239, 68, 68; /* red-500 */
    --color-warning: 245, 158, 11; /* amber-500 */
}

.drag-active {
    border-color: rgb(var(--color-primary));
    background-color: rgba(var(--color-primary), 0.1);
}

.file-item {
    transition: all 0.2s ease;
}

.file-item:hover {
    transform: translateY(-2px);
}

.progress-bar {
    transition: width 0.3s ease;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.animate-pulse-slow {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

#dropArea {
    position: relative;
    z-index: 10;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

.dark ::-webkit-scrollbar-track {
    background: #1f2937;
}

.dark ::-webkit-scrollbar-thumb {
    background: #4b5563;
}

.dark ::-webkit-scrollbar-thumb:hover {
    background: #6b7280;
}

/* Tooltip styles */
.tooltip {
    position: relative;
}

.tooltip:hover .tooltip-text {
    visibility: visible;
    opacity: 1;
}

.tooltip-text {
    visibility: hidden;
    opacity: 0;
    width: auto;
    background-color: rgba(17, 24, 39, 0.9);
    color: #fff;
    text-align: center;
    border-radius: 6px;
    padding: 5px 10px;
    position: absolute;
    z-index: 1;
    bottom: 125%;
    left: 50%;
    transform: translateX(-50%);
    transition: opacity 0.2s;
    white-space: nowrap;
    font-size: 0.75rem;
}

.tooltip-text::after {
    content: "";
    position: absolute;
    top: 100%;
    left: 50%;
    margin-left: -5px;
    border-width: 5px;
    border-style: solid;
    border-color: rgba(17, 24, 39, 0.9) transparent transparent transparent;
}

.dark .tooltip-text {
    background-color: rgba(255, 255, 255, 0.9);
    color: #111827;
}

.dark .tooltip-text::after {
    border-color: rgba(255, 255, 255, 0.9) transparent transparent transparent;
}

/* Pressed effect for buttons */
.btn {
    transition: all 0.2s ease;
}

.btn:active {
    transform: scale(0.97);
}

/* Glass effect (jika diperlukan, bisa dihapus jika tidak) */
.glass {
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}
</style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-blue-50 dark:from-gray-900 dark:to-gray-800 min-h-screen flex flex-col">
<!-- Navigation -->
<nav class="bg-white dark:bg-gray-900 shadow-sm border-b border-gray-200 dark:border-gray-700">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
<div class="flex justify-between h-16">
<div class="flex">
<div class="flex-shrink-0 flex items-center">
<a href="/" class="block relative">
<img 
class="h-10 w-auto sm:h-12 md:h-14 object-contain transition-transform duration-200 ease-in-out hover:scale-105" 
src="./lab-saql.webp" 
alt="SAQ Lab"
loading="eager"
width="180"
height="64"
style="image-rendering: -webkit-optimize-contrast;"
>
</a>
</div>
<div class="hidden sm:ml-6 sm:flex sm:space-x-8">
<a href="#" class="border-blue-500 text-gray-900 dark:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
<path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
</svg>
Upload
</a>
<a href="http://192.168.2.51:7070" target="_blank" class="border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
<path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
</svg>
ScreenTask Dosen
</a>
<a href="paper.php?id=1&view=1" target="_blank" class="border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>
UJIAN 1
</a>
<a href="paper.php?id=2&view=1" target="_blank" class="border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
<path stroke-linecap="round" stroke-linejoin="round" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z" />
</svg>
</a>
<a href="QUIZ/" class="border-transparent text-gray-500 dark:text-gray-400 hover:border-purple-500 hover:text-purple-700 dark:hover:text-purple-300 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium transition-colors duration-200">
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
</svg>
Quiz
</a>
</div>
</div>
<div class="flex items-center">
<button id="themeToggle" class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full transition-all duration-200 border bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 dark:hover:bg-gray-700">
<svg xmlns="http://www.w3.org/2000/svg" id="themeIcon" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
</svg>
<span id="themeText">Mode Gelap</span>
</button>
</div>
</div>
</div>
</nav>

<!-- Main Content: Two Full Columns -->
<main class="flex-grow flex flex-col md:flex-row">
<!-- Kolom Kiri: Upload File -->
<div class="w-full md:w-1/2 lg:w-3/5 bg-gray-50 dark:bg-gray-800 p-4 sm:p-6 md:p-8 overflow-y-auto">
<div class="max-w-2xl mx-auto"> 
<div class="flex items-center justify-between mb-6">
<h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center">
<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-blue-500 dark:text-blue-400" viewBox="0 0 20 20" fill="currentColor">
<path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd" />
</svg>
Upload File Anda
</h1>
<span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-900/20 dark:text-blue-300 dark:border-blue-800/50">
<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
</svg>
Info Penggunaan
</span>
</div>

<!-- Peringatan Upload -->
<div class="mb-6 p-4 bg-yellow-50 dark:bg-yellow-900/20 border-l-4 border-yellow-500 dark:border-yellow-600 rounded-lg">
<div class="flex">
<div class="flex-shrink-0">
<svg class="h-5 w-5 text-yellow-500 dark:text-yellow-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
<path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
</svg>
</div>
<div class="ml-3">
<p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
<strong class="font-bold">PENTING:</strong> 
<span class="font-bold">Pastikan mengupload semua file yang diperlukan sekaligus dalam satu kali upload.</span>
Jangan upload file satu per satu untuk menghindari masalah pada pengumpulan tugas Anda.
</p>
</div>
</div>
</div>

<form id="uploadForm" class="space-y-6" enctype="multipart/form-data">
<div>
<label class="flex justify-between items-center">
<span class="block text-sm font-medium text-gray-700 dark:text-gray-300">NIM_Nama</span>
<span class="text-xs text-gray-500 dark:text-gray-400">Format: 202431170_NamaLengkap</span>
</label>
<div class="mt-1 relative">
<input type="text" id="username" name="username" required placeholder="202431170_Gangsar Anjasmoro"
class="appearance-none block w-full px-3 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white sm:text-sm transition-all duration-200" >
<div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400 dark:text-gray-500" viewBox="0 0 20 20" fill="currentColor">
<path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-6-3a2 2 0 11-4 0 2 2 0 014 0zm-2 4a5 5 0 00-4.546 2.916A5.986 5.986 0 0010 16a5.986 5.986 0 004.546-2.084A5 5 0 0010 11z" clip-rule="evenodd" />
</svg>
</div>
</div>
</div>

<!-- Pemilihan Kelas -->
<div>
<label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pilih Kelas</label>
<div class="flex flex-wrap gap-2 p-2 border border-gray-300 dark:border-gray-600 rounded-md min-h-[42px] max-h-50 overflow-y-auto scrollbar-thin">
<?php 
// Hidden input to store selected class
echo '<input type="hidden" id="classname" name="classname" required>';

// Loop through available classes
foreach (AVAILABLE_CLASSES as $class => $color) {
    $rgba = 'rgba(' . hexToRgb($color) . ', 0.1)';
    $borderColor = 'rgba(' . hexToRgb($color) . ', 0.3)';
    echo '<label class="class-tag inline-flex items-center px-2 py-1 rounded-full text-xs font-medium cursor-pointer" data-class="' . $class . '" style="background-color: ' . $rgba . '; color: ' . $color . '; border: 1px solid ' . $borderColor . ';">
                            <span class="w-1.5 h-1.5 rounded-full mr-1" style="background-color: ' . $color . ';"></span>' . 
    $class . 
    '</label>';
}

// Helper function to convert hex to rgb
function hexToRgb($hex) {
    $hex = str_replace('#', '', $hex);
    if(strlen($hex) == 3) {
        $r = hexdec(substr($hex,0,1).substr($hex,0,1));
        $g = hexdec(substr($hex,1,1).substr($hex,1,1));
        $b = hexdec(substr($hex,2,1).substr($hex,2,1));
    } else {
        $r = hexdec(substr($hex,0,2));
        $g = hexdec(substr($hex,2,2));
        $b = hexdec(substr($hex,4,2));
    }
    return $r . ',' . $g . ',' . $b;
}
?>
</div>
<div id="class-error" class="mt-1 text-xs text-red-500 dark:text-red-400 hidden">Silakan pilih kelas Anda</div>
</div>

<div>
<label class="flex justify-between items-center mb-1">
<span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Pilih File</span>
<?php if (ENABLE_FORMAT_VALIDATION): ?>
    <span class="text-xs px-2 py-0.5 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600">.CPP, .PY, .JS</span>
    <?php else: ?>
        <span class="text-xs px-2 py-0.5 rounded-full bg-green-100 dark:bg-green-800/50 text-green-700 dark:text-green-300 border border-green-200 dark:border-green-700/50">Semua Format</span>
        <?php endif; ?>
        </label>
        <div id="dropArea" class="mt-1 relative cursor-pointer">
        <label for="fileUpload" class="block w-full h-full cursor-pointer">
        <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 dark:border-gray-600 border-dashed rounded-lg transition-colors duration-200 ease-in-out hover:bg-gray-100 dark:hover:bg-gray-700/50 group">
        <div class="space-y-2 text-center">
        <svg class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-500 group-hover:text-blue-500 dark:group-hover:text-blue-400 transition-colors duration-200" stroke="currentColor" fill="none" viewBox="0 0 48 48">
        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <div class="flex text-sm text-gray-600 dark:text-gray-400 justify-center">
        <span class="relative bg-transparent rounded-md font-medium text-blue-600 dark:text-blue-400 hover:text-blue-500 dark:hover:text-blue-300 focus-within:outline-none">
        Pilih file
        </span>
        <p class="pl-1">atau drag dan drop</p>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-500">Maksimal 10MB per file</p>
        </div>
        </div>
        </label>
        <input id="fileUpload" name="fileUpload[]" type="file" class="sr-only" multiple>
        </div>
        </div>
        
        <div id="fileList" class="space-y-3 mt-4 max-h-60 overflow-y-auto pr-1"></div>
        
        <div class="mt-2">
        <div id="uploadProgress" class="hidden overflow-hidden rounded-full bg-gray-200 dark:bg-gray-600">
        <div class="h-2 rounded-full bg-gradient-to-r from-blue-500 to-indigo-500 progress-bar" style="width: 0%"></div>
        </div>
        <div class="text-center text-xs text-gray-500 dark:text-gray-400 mt-1 upload-progress-text hidden">
        Mengupload... <span class="upload-progress-percentage">0%</span>
        </div>
        </div>
        
        <div>
        <button type="submit" id="submitButton" class="btn w-full flex justify-center items-center gap-2 py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:focus:ring-offset-gray-800 transition-all duration-200">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
        </svg>
        Upload File
        </button>
        </div>
        
        <div id="uploadStatus"></div>
        </form>
        </div>
        </div>
        
        <!-- Kolom Kanan: Panduan Upload -->
        <div class="w-full md:w-1/2 lg:w-2/5 bg-white dark:bg-gray-900 p-4 sm:p-6 md:p-8 overflow-y-auto md:border-l border-gray-200 dark:border-gray-700">
        <div class="max-w-7xl mx-auto py-12 px-4 sm:py-2 sm:px-6 lg:px-8">
        <div class="text-center">
        <h1
        class="text-3xl font-extrabold text-gray-900 dark:text-white sm:text-4xl sm:tracking-tight lg:text-5xl">
        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-indigo-500">SAQ</span>
        Upload File
        </h1>
        <p class="mt-4 max-w-xl mx-auto text-lg text-gray-500 dark:text-gray-400">
        Sistem upload file untuk pengumpulan tugas mahasiswa
        </p>
        </div>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-blue-500 dark:text-blue-400" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 100-2zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
        </svg>
        Panduan Upload
        </h2>
        <div class="space-y-6">
        <div class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/30 dark:to-blue-900/20 rounded-xl p-4 border border-blue-200 dark:border-blue-800/50">
        <h3 class="text-sm font-medium text-blue-900 dark:text-blue-300 mb-3 flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        Langkah-langkah
        </h3>
        <ol class="list-decimal list-inside space-y-2 text-sm text-blue-800 dark:text-blue-200">
        <li class="flex items-start">
        <span class="mr-2">1.</span>
        <span>Masukkan NIM_Nama untuk identifikasi <br><span class="text-xs text-blue-700 dark:text-blue-300">(contoh: 202431170_Gangsar Anjasmoro)</span></span>
        </li>
        <li class="flex items-start">
        <span class="mr-2">2.</span>
        <span>Pilih atau drag file yang akan diupload</span>
        </li>
        <li class="flex items-start">
        <span class="mr-2">3.</span>
        <span>Klik tombol Upload dan tunggu konfirmasi</span>
        </li>
        </ol>
        </div>
        
        <div class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/30 dark:to-green-900/20 rounded-xl p-4 border border-green-200 dark:border-green-800/50">
        <h3 class="text-sm font-medium text-green-900 dark:text-green-300 mb-3 flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M2 6a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1H8a3 3 0 00-3 3v1.5a1.5 1.5 0 01-3 0V6z" clip-rule="evenodd" />
        <path d="M6 12a2 2 0 012-2h8a2 2 0 012 2v2a2 2 0 01-2 2H2h2a2 2 0 002-2v-2z" />
        </svg>
        Persyaratan File
        </h3>
        <ul class="space-y-2 text-sm text-green-800 dark:text-green-200">
        <li class="flex items-center">
        <svg class="h-4 w-4 mr-2 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
        </svg>
        Ukuran maksimal: 10MB per file
        </li>
        <li class="flex items-center">
        <svg class="h-4 w-4 mr-2 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
        </svg>
        <?php if (ENABLE_FORMAT_VALIDATION): ?>
            Format yang didukung: CPP, PY, JS
            <?php else: ?>
                Format: Semua jenis file didukung
                <?php endif; ?>
                </li>
                <li class="flex items-center">
                <svg class="h-4 w-4 mr-2 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                Total ukuran: maksimal 50MB
                </li>
                </ul>
                </div>
                
                <div class="bg-gradient-to-r from-yellow-50 to-yellow-100 dark:from-yellow-900/30 dark:to-yellow-900/20 rounded-xl p-4 border border-yellow-200 dark:border-yellow-800/50">
                <h3 class="text-sm font-medium text-yellow-900 dark:text-yellow-300 mb-3 flex items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zm-1 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                </svg>
                Catatan Penting
                </h3>
                <ul class="space-y-2 text-sm text-yellow-800 dark:text-yellow-200">
                <li class="flex items-start">
                <span class="text-xl leading-5 mr-2">⦾</span>
                <span><strong>Pastikan mengupload semua file yang diperlukan sekaligus</strong>, jangan upload satu per satu untuk menghindari masalah pada tugas Anda</span>
                </li>
                <li class="flex items-start">
                <span class="text-xl leading-5 mr-2">⦾</span>
                <span>Jangan upload file yang sama dua kali</span>
                </li>
                <li class="flex items-start">
                <span class="text-xl leading-5 mr-2">⦾</span>
                <span>File akan otomatis diubah namanya dengan pengenal sistem Anda. Pengenal Anda saat ini:<br>
                <span class="font-mono text-xs bg-yellow-200/50 dark:bg-yellow-800/50 py-0.5 px-1.5 rounded-md"><?php echo htmlspecialchars($hostname); ?></span></span>
                </li>
                <li class="flex items-start">
                <span class="text-xl leading-5 mr-2">⦾</span>
                <span>Semua file yang diupload akan dicatat untuk keperluan pelacakan</span>
                </li>
                </ul>
                </div>
                
                <div class="text-center py-2">
                <div class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 border border-gray-200 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-600 transition-all duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Butuh bantuan? Tanyakan asisten</span>
                </div>
                </div>
                </div>
                </div>
                </main>
                
                <!-- Footer -->
                <footer class="bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700 py-4">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="text-center md:text-left mb-4 md:mb-0">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                © <?php echo date('Y'); ?> SAQ Lab - Sistem Upload File Praktikum
                </div>
                </div>
                <!-- <div class="flex justify-center space-x-6">
                <a href="#" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 transition-colors duration-200">
                <span class="sr-only">Email</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                </a>
                <a href="#" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 transition-colors duration-200">
                <span class="sr-only">GitHub</span>
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                <path fill-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" clip-rule="evenodd" />
                </svg>
                </a>
                </div> -->
                </div>
                </div>
                </footer>
                
                <script>
                // JavaScript Anda tidak berubah, jadi saya tidak akan mengulanginya di sini.
                // Pastikan script Anda tetap sama seperti yang Anda berikan sebelumnya.
                document.addEventListener('DOMContentLoaded', function() {
                    // DOM elements
                    const uploadForm = document.getElementById('uploadForm');
                    const fileUpload = document.getElementById('fileUpload');
                    const fileList = document.getElementById('fileList');
                    const uploadStatus = document.getElementById('uploadStatus');
                    const dropArea = document.getElementById('dropArea');
                    const progressBar = document.querySelector('.progress-bar');
                    const uploadProgress = document.getElementById('uploadProgress');
                    const uploadProgressText = document.querySelector('.upload-progress-text');
                    const uploadProgressPercentage = document.querySelector('.upload-progress-percentage');
                    const submitButton = document.getElementById('submitButton');
                    const themeToggle = document.getElementById('themeToggle');
                    const themeIcon = document.getElementById('themeIcon');
                    const themeText = document.getElementById('themeText');
                    const classTags = document.querySelectorAll('.class-tag');
                    const classnameInput = document.getElementById('classname');
                    const classError = document.getElementById('class-error');
                    
                    // Track selected files
                    let selectedFiles = [];
                    
                    // Theme handling (dark/light mode)
                    const isDarkMode = localStorage.getItem('darkMode') === 'enabled';
                    if (isDarkMode) {
                        document.documentElement.classList.add('dark');
                        updateThemeToggle(true);
                    }
                    
                    // Handle class selection
                    classTags.forEach(tag => {
                        tag.addEventListener('click', function() {
                            // Remove active class from all tags
                            classTags.forEach(t => {
                                t.classList.remove('ring-2', 'ring-offset-2');
                                t.style.transform = '';
                            });
                            
                            // Add active class to clicked tag
                            this.classList.add('ring-2', 'ring-offset-2');
                            this.style.transform = 'scale(1.05)';
                            
                            // Set the hidden input value
                            const selectedClass = this.getAttribute('data-class');
                            classnameInput.value = selectedClass;
                            
                            // Hide error if shown
                            classError.classList.add('hidden');
                        });
                    });
                    
                    themeToggle.addEventListener('click', function() {
                        const isDark = document.documentElement.classList.toggle('dark');
                        localStorage.setItem('darkMode', isDark ? 'enabled' : 'disabled');
                        updateThemeToggle(isDark);
                    });
                    
                    function updateThemeToggle(isDark) {
                        if (isDark) {
                            themeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />';
                            themeText.textContent = 'Mode Terang';
                        } else {
                            themeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />';
                            themeText.textContent = 'Mode Gelap';
                        }
                    }
                    
                    // Debug logging for initialization
                    // console.log('DOM elements loaded:', {
                    //     uploadForm: !!uploadForm,
                    //     fileUpload: !!fileUpload,
                    //     dropArea: !!dropArea,
                    //     fileList: !!fileList
                    // });
                    
                    // Handle drag and drop events for the entire document
                    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                        document.addEventListener(eventName, preventDefaults, false);
                    });
                    
                    if (dropArea) { // Pastikan dropArea ada
                        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                            dropArea.addEventListener(eventName, preventDefaults, false);
                        });
                        
                        ['dragenter', 'dragover'].forEach(eventName => {
                            dropArea.addEventListener(eventName, highlight, false);
                        });
                        
                        ['dragleave', 'drop'].forEach(eventName => {
                            dropArea.addEventListener(eventName, unhighlight, false);
                        });
                        
                        dropArea.addEventListener('drop', handleDrop, false);
                    }
                    
                    function preventDefaults(e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                    
                    function highlight() {
                        if (dropArea) {
                            dropArea.classList.add('drag-active');
                            dropArea.querySelector('div:first-child').classList.add('bg-blue-50', 'dark:bg-blue-900/20'); // Target div pembungkus dalam dropArea
                            dropArea.querySelector('svg').classList.add('text-blue-500', 'dark:text-blue-400');
                        }
                    }
                    
                    function unhighlight() {
                        if (dropArea) {
                            dropArea.classList.remove('drag-active');
                            dropArea.querySelector('div:first-child').classList.remove('bg-blue-50', 'dark:bg-blue-900/20');
                            dropArea.querySelector('svg').classList.remove('text-blue-500', 'dark:text-blue-400');
                        }
                    }
                    
                    function handleDrop(e) {
                        // console.log('File drop detected');
                        const dt = e.dataTransfer;
                        const files = dt.files;
                        // console.log('Files dropped:', files.length);
                        
                        if (files.length > 0) {
                            if (dropArea) {
                                const dropEffect = document.createElement('div');
                                dropEffect.className = 'absolute inset-0 bg-blue-500/10 dark:bg-blue-500/20 rounded-lg z-0 animate-ping';
                                dropArea.appendChild(dropEffect);
                                
                                setTimeout(() => {
                                    dropEffect.remove();
                                }, 700);
                            }
                            handleFiles(files);
                        } else {
                            // console.error('No files in drop event');
                            showToast('Tidak ada file yang terdeteksi', 'error');
                        }
                    }
                    
                    if (fileUpload) {
                        fileUpload.addEventListener('change', function() {
                            // console.log('File input change detected, files:', this.files.length);
                            handleFiles(this.files);
                        });
                    }
                    
                    function handleFiles(files) {
                        if (!files || files.length === 0) {
                            // console.error('No files provided to handleFiles');
                            return;
                        }
                        
                        files = [...files]; 
                        // console.log('Processing', files.length, 'files');
                        
                        const existingSize = selectedFiles.reduce((acc, file) => acc + file.size, 0);
                        const newSize = files.reduce((acc, file) => acc + file.size, 0);
                        const totalSize = existingSize + newSize;
                        
                        if (totalSize > 500 * 1024 * 1024) { 
                            showError('Total ukuran file melebihi batas 50MB');
                            showToast('Total ukuran file terlalu besar', 'error');
                            return;
                        }
                        
                        let validFilesAdded = 0;
                        
                        files.forEach(file => {
                            if (file.size > 10 * 1024 * 1024) { 
                                showError(`File ${file.name} melebihi batas 10MB`);
                                showToast(`File ${file.name} terlalu besar`, 'error');
                                return;
                            }
                            
                            <?php if (ENABLE_FORMAT_VALIDATION): ?>
                                const extension = file.name.split('.').pop().toLowerCase();
                                const allowedTypes = ['cpp', 'py', 'js'];
                                
                                if (!allowedTypes.includes(extension)) {
                                    showError(`Tipe file .${extension} tidak diizinkan. Format yang didukung: CPP, PY, JS`);
                                    showToast(`Tipe file tidak didukung: .${extension}`, 'error');
                                    return;
                                }
                                <?php endif; ?>
                                
                                if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                                    selectedFiles.push(file);
                                    validFilesAdded++;
                                } else {
                                    showToast(`File ${file.name} sudah ditambahkan`, 'warning');
                                }
                            });
                            
                            // console.log(`Added ${validFilesAdded} valid files to queue`);
                            if (validFilesAdded > 0) {
                                showToast(`${validFilesAdded} file berhasil ditambahkan`, 'success');
                            }
                            
                            updateFileList();
                        }
                        
                        function updateFileList() {
                            if (!fileList || !submitButton) return;
                            
                            fileList.innerHTML = '';
                            // console.log('Updating file list UI with', selectedFiles.length, 'files');
                            
                            if (selectedFiles.length === 0) {
                                submitButton.disabled = true;
                                submitButton.classList.add('opacity-50', 'cursor-not-allowed');
                                return;
                            }
                            
                            submitButton.disabled = false;
                            submitButton.classList.remove('opacity-50', 'cursor-not-allowed');
                            
                            selectedFiles.forEach((file, index) => {
                                const fileSize = (file.size / 5024 / 1024).toFixed(2);
                                const fileExt = file.name.split('.').pop().toLowerCase();
                                
                                let fileIcon, colorClass;
                                
                                if (fileExt === 'cpp') {
                                    fileIcon = `
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                    </svg>
                `;
                                    colorClass = 'border-blue-200 dark:border-blue-800/50 bg-blue-50 dark:bg-gray-700';
                                } else if (fileExt === 'py') {
                                    fileIcon = `
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-500 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10l-2 1m0 0l-2-1m2 1v2.5M20 7l-2 1m2-1l-2-1m2 1v2.5M14 4l-2-1-2 1M4 7l2-1M4 7l2 1M4 7v2.5M12 21l-2-1m2 1l2-1m-2 1v-2.5M6 18l-2-1v-2.5M18 18l2-1v-2.5" />
                    </svg>
                `;
                                    colorClass = 'border-green-200 dark:border-green-800/50 bg-green-50 dark:bg-gray-700';
                                } else if (fileExt === 'js') {
                                    fileIcon = `
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-500 dark:text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                    </svg>
                `;
                                    colorClass = 'border-yellow-200 dark:border-yellow-800/50 bg-yellow-50 dark:bg-gray-700';
                                } else {
                                    fileIcon = `
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                `;
                                    colorClass = 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700';
                                }
                                
                                const fileItem = document.createElement('div');
                                fileItem.className = `file-item p-3 rounded-lg shadow-sm border ${colorClass} flex items-center justify-between`;
                                fileItem.innerHTML = `
                <div class="flex items-center space-x-3 overflow-hidden">
                    ${fileIcon}
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate">${file.name}</p>
                        <div class="flex items-center">
                            <span class="text-xs text-gray-500 dark:text-gray-400">${fileSize} MB</span>
                            <span class="mx-1.5 text-gray-300 dark:text-gray-500">•</span>
                            <span class="text-xs px-1.5 py-0.5 bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 rounded-full uppercase">${fileExt}</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="remove-file-btn p-1.5 rounded-full text-gray-400 hover:text-red-500 dark:hover:text-red-400 hover:bg-red-100 dark:hover:bg-red-800/30 transition-colors duration-200" data-index="${index}" title="Hapus file">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            `;
                                
                                fileList.appendChild(fileItem);
                            });
                            
                            document.querySelectorAll('.remove-file-btn').forEach(btn => {
                                btn.addEventListener('click', function() {
                                    const index = parseInt(this.dataset.index);
                                    // console.log('Removing file at index', index);
                                    
                                    const fileItem = this.closest('.file-item');
                                    fileItem.style.opacity = '0';
                                    fileItem.style.transform = 'translateX(10px)';
                                    
                                    setTimeout(() => {
                                        const fileName = selectedFiles[index].name;
                                        selectedFiles.splice(index, 1);
                                        updateFileList();
                                        showToast(`File ${fileName} dihapus`, 'info');
                                    }, 200);
                                });
                            });
                        }
                        
                        const loadingSpinner = `
        <div class="flex items-center justify-center">
            <svg class="animate-spin h-5 w-5 mr-3 text-white" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>Mengupload...</span>
        </div>
    `;
                        
                        if (uploadForm) {
                            uploadForm.addEventListener('submit', async function(e) {
                                e.preventDefault();
                                // console.log('Form submission triggered, selected files:', selectedFiles.length);
                                
                                if (selectedFiles.length === 0) {
                                    showError('Silakan pilih minimal satu file untuk upload');
                                    showToast('Tidak ada file yang dipilih', 'error');
                                    return;
                                }
                                
                                const usernameInput = document.getElementById('username');
                                if (!usernameInput) {
                                    showError('Elemen username tidak ditemukan');
                                    return;
                                }
                                const username = usernameInput.value.trim();
                                
                                if (!username) {
                                    showError('Harap masukkan NIM_Nama Anda');
                                    showToast('NIM_Nama diperlukan', 'error');
                                    return;
                                }
                                
                                // Validate class selection
                                if (!classnameInput.value) {
                                    classError.classList.remove('hidden');
                                    showToast('Pilih kelas Anda', 'error');
                                    return;
                                }
                                
                                const formData = new FormData();
                                formData.append('username', username);
                                formData.append('classname', classnameInput.value);
                                
                                selectedFiles.forEach((file, index) => {
                                    // console.log(`Adding file ${index + 1}/${selectedFiles.length} to form: ${file.name} (${(file.size/1024/1024).toFixed(2)}MB)`);
                                    formData.append('fileUpload[]', file);
                                });
                                
                                if (submitButton) {
                                    submitButton.disabled = true;
                                    submitButton.innerHTML = loadingSpinner;
                                    submitButton.classList.add('opacity-90');
                                }
                                
                                resetStatus();
                                
                                if (uploadProgress && uploadProgressText) {
                                    uploadProgress.classList.remove('hidden');
                                    uploadProgressText.classList.remove('hidden');
                                }
                                
                                try {
                                    const xhr = new XMLHttpRequest();
                                    xhr.open('POST', 'upload.php', true);
                                    
                                    xhr.upload.onprogress = function(e) {
                                        if (e.lengthComputable) {
                                            const percentComplete = (e.loaded / e.total) * 100;
                                            if (progressBar && uploadProgressPercentage) {
                                                progressBar.style.width = percentComplete + '%';
                                                uploadProgressPercentage.textContent = `${Math.round(percentComplete)}%`;
                                            }
                                            // console.log(`Upload progress: ${percentComplete.toFixed(1)}%`);
                                        }
                                    };
                                    
                                    xhr.onload = function() {
                                        // console.log('XHR completed with status:', xhr.status);
                                        if (xhr.status === 200) {
                                            try {
                                                const data = JSON.parse(xhr.responseText);
                                                // console.log('Server response:', data);
                                                if (data.status === 'success') {
                                                    showSuccess(data);
                                                    resetForm();
                                                    showToast('Semua file berhasil diupload!', 'success');
                                                } else {
                                                    showError(data.message);
                                                    showToast('Terjadi kesalahan saat upload', 'error');
                                                }
                                            } catch (error) {
                                                // console.error('Error parsing response:', error);
                                                showError('Error memproses respon server');
                                                showToast('Kesalahan respons server', 'error');
                                            }
                                        } else {
                                            showError('Server error: ' + xhr.status);
                                            showToast(`Error server: ${xhr.status}`, 'error');
                                        }
                                        
                                        setTimeout(() => {
                                            if (uploadProgress && uploadProgressText && progressBar && submitButton) {
                                                uploadProgress.classList.add('hidden');
                                                uploadProgressText.classList.add('hidden');
                                                progressBar.style.width = '0%';
                                                submitButton.disabled = false;
                                                submitButton.innerHTML = `
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                Upload File
                            `;
                                                submitButton.classList.remove('opacity-90');
                                            }
                                        }, 1000);
                                    };
                                    
                                    xhr.onerror = function(e) {
                                        // console.error('XHR error:', e);
                                        showError('Kesalahan jaringan. Silakan coba lagi.');
                                        showToast('Kesalahan jaringan', 'error');
                                        
                                        if (uploadProgress && uploadProgressText && submitButton) {
                                            uploadProgress.classList.add('hidden');
                                            uploadProgressText.classList.add('hidden');
                                            submitButton.disabled = false;
                                            submitButton.innerHTML = `
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            Upload File
                        `;
                                            submitButton.classList.remove('opacity-90');
                                        }
                                    };
                                    
                                    xhr.send(formData);
                                    // console.log('XHR request sent');
                                    
                                } catch (error) {
                                    // console.error('Exception during upload:', error);
                                    showError('Kesalahan jaringan. Silakan coba lagi.');
                                    showToast('Kesalahan jaringan', 'error');
                                    
                                    if (uploadProgress && uploadProgressText && submitButton) {
                                        uploadProgress.classList.add('hidden');
                                        uploadProgressText.classList.add('hidden');
                                        submitButton.disabled = false;
                                        submitButton.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        Upload File
                    `;
                                        submitButton.classList.remove('opacity-90');
                                    }
                                }
                            });
                        }
                        
                        function resetStatus() {
                            if (uploadStatus) {
                                uploadStatus.textContent = '';
                                uploadStatus.className = 'mt-4';
                            }
                        }
                        
                        function showSuccess(data) {
                            if (uploadStatus) {
                                uploadStatus.innerHTML = `
                <div class="bg-green-50 dark:bg-green-900/20 border-l-4 border-green-400 dark:border-green-600 p-4 rounded-lg mt-4 animate__animated animate__fadeIn">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-green-400 dark:text-green-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-green-800 dark:text-green-200">${data.message}</p>
                            ${data.files ? `
                                <div class="mt-2 text-xs text-green-700 dark:text-green-300">
                                    <p class="font-semibold mb-1">File yang diupload:</p>
                                    <ul class="list-disc pl-5 space-y-1">
                                        ${data.files.map(file => `<li>${file}</li>`).join('')}
                                    </ul>
                                </div>
                            ` : ''}
                        </div>
                    </div>
            </div>
        `;
                            }
                        }
                        
                        function showError(message) {
                            if (uploadStatus) {
                                uploadStatus.innerHTML = `
                <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-400 dark:border-red-600 p-4 rounded-lg mt-4 animate__animated animate__fadeIn">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400 dark:text-red-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-red-800 dark:text-red-200">${message}</p>
                        </div>
                    </div>
            </div>
        `;
                            }
                            // console.error('Error shown to user:', message);
                        }
                        
                        function showToast(message, type = 'info') {
                            let toastContainer = document.getElementById('toast-container');
                            if (!toastContainer) {
                                toastContainer = document.createElement('div');
                                toastContainer.id = 'toast-container';
                                toastContainer.className = 'fixed bottom-4 right-4 z-50 flex flex-col space-y-2';
                                document.body.appendChild(toastContainer);
                            }
                            
                            const toast = document.createElement('div');
                            let bgColor, textColor, iconSvg;
                            
                            switch(type) {
                                case 'success':
                                    bgColor = 'bg-green-100 dark:bg-green-800/80 border-green-300 dark:border-green-700';
                                    textColor = 'text-green-800 dark:text-green-100';
                                    iconSvg = '<svg class="h-5 w-5 text-green-500 dark:text-green-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>';
                                    break;
                                    case 'error':
                                        bgColor = 'bg-red-100 dark:bg-red-800/80 border-red-300 dark:border-red-700';
                                        textColor = 'text-red-800 dark:text-red-100';
                                        iconSvg = '<svg class="h-5 w-5 text-red-500 dark:text-red-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" /></svg>';
                                        break;
                                        case 'warning':
                                            bgColor = 'bg-yellow-100 dark:bg-yellow-800/80 border-yellow-300 dark:border-yellow-700';
                                            textColor = 'text-yellow-800 dark:text-yellow-100';
                                            iconSvg = '<svg class="h-5 w-5 text-yellow-500 dark:text-yellow-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>';
                                            break;
                                            default: // info
                                            bgColor = 'bg-blue-100 dark:bg-blue-800/80 border-blue-300 dark:border-blue-700';
                                            textColor = 'text-blue-800 dark:text-blue-100';
                                            iconSvg = '<svg class="h-5 w-5 text-blue-500 dark:text-blue-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1zM9 9a1 1 0 000 2h.01a1 1 0 000-2H9z" clip-rule="evenodd" /></svg>';
                                        }
                                        
                                        toast.className = `flex items-center w-full max-w-xs p-4 space-x-3 rtl:space-x-reverse rounded-lg shadow-lg border glass ${bgColor} ${textColor} transform transition-all duration-300 translate-x-full opacity-0`;
                                        toast.innerHTML = `
            <div class="flex-shrink-0">${iconSvg}</div>
            <div class="text-sm font-normal">${message}</div>
            <button type="button" class="ms-auto -mx-1.5 -my-1.5 rounded-lg focus:ring-2 focus:ring-gray-300 p-1.5 hover:bg-gray-100/20 dark:hover:bg-white/20 inline-flex items-center justify-center h-8 w-8" aria-label="Close">
                <span class="sr-only">Close</span>
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                </svg>
            </button>
        `;
                                        
                                        toastContainer.appendChild(toast);
                                        
                                        setTimeout(() => {
                                            toast.classList.remove('translate-x-full', 'opacity-0');
                                        }, 10);
                                        
                                        toast.querySelector('button').addEventListener('click', () => {
                                            removeToast(toast);
                                        });
                                        
                                        setTimeout(() => {
                                            removeToast(toast);
                                        }, 5000);
                                    }
                                    
                                    function removeToast(toast) {
                                        toast.classList.add('translate-x-full', 'opacity-0');
                                        setTimeout(() => {
                                            toast.remove();
                                        }, 300);
                                    }
                                    
                                    function resetForm() {
                                        if (uploadForm) {
                                            uploadForm.reset();
                                            // Reset class selection
                                            classTags.forEach(tag => {
                                                tag.classList.remove('ring-2', 'ring-offset-2');
                                                tag.style.transform = '';
                                            });
                                            classnameInput.value = '';
                                        }
                                        selectedFiles = [];
                                        updateFileList();
                                        // console.log('Form reset, files cleared');
                                    }
                                    
                                    // Initial check for submit button state
                                    updateFileList();
                                });
                                </script>
                                </body>
                                </html>