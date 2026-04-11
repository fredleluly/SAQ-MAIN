<?php
/**
* Configuration settings for the file upload system
*/

// Mark this file as included 
define('INCLUDED_FROM_CONFIG', true);

// File format validation settings
// Set to false to allow all file types without format restriction
define('ENABLE_FORMAT_VALIDATION', false);

// Daftar kelas yang tersedia untuk pemilihan
define('AVAILABLE_CLASSES', [
    'AlgoritmaStrukturData_A'   => '#10b981', // Emerald Green - Segar & tidak terlalu neon
    'AlgoritmaStrukturData_B'   => '#3b82f6', // Bright Blue - Biru solid untuk UI
    'AlgoritmaStrukturData_C'   => '#8b5cf6', // Violet - Ungu modern
    'DesainGrafis_C'            => '#ef4444', // Red - Merah terang tapi tidak menyakiti mata
    'APSI_A'                    => '#f97316', // Orange - Jingga cerah
    'APSI_B'                    => '#ec4899', // Pink - Pink yang lebih solid, kontras lebih baik dari #ffa7a6
    'APSI_C'                    => '#14b8a6', // Teal - Tosca gelap yang elegan
    'Statistik_E'               => '#6366f1', // Indigo - Transisi antara biru dan ungu
    'PemgrogramanSQL_B'         => '#ea580c', // Dark Orange - Cukup beda dengan APSI_A
    'PemgrogramanSQL_C'         => '#be123c', // Rose / Dark Red - Merah gelap berkarakter
    'PemgrogramanSQL_D'         => '#64748b', // Slate Gray - Abu-abu kebiruan, lebih hidup dari abu-abu standar
    'PemgrogramanSQL_E'         => '#84cc16', // Lime Green - Hijau kekuningan yang cerah
    'PemrogramanWebLanjut_A'    => '#0ea5e9', // Sky Blue - Biru muda yang bersih
    'PemrogramanWebLanjut_B'    => '#06b6d4', // Cyan - Biru kehijauan muda untuk membedakan kelas
    'VisualisasiDataAnalisis_C' => '#d946ef', // Fuchsia - Ungu kemerahan agar tidak bentrok dengan kelas lain
]);

// Other potential configuration options
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 10MB
define('TOTAL_MAX_SIZE', 50 * 1024 * 1024); // 50MB
define('DEBUG_MODE', true); 