<?php
// get_materials.php

header('Content-Type: application/json');

$materialsDir = __DIR__ . '/materi'; // Direktori materi
$materialsPublicPath = 'materi'; // Path relatif untuk URL
$materialsData = [];

function formatBytes($bytes, $precision = 2) {
    if ($bytes == 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

if (!is_dir($materialsDir) || !is_readable($materialsDir)) {
    echo json_encode(['status' => 'error', 'message' => 'Direktori materi tidak ditemukan atau tidak dapat dibaca.', 'data' => []]);
    exit;
}

$items = scandir($materialsDir);
if ($items === false) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal membaca isi direktori materi.', 'data' => []]);
    exit;
}

foreach ($items as $item) {
    if ($item === '.' || $item === '..') {
        continue;
    }
    $filePath = $materialsDir . '/' . $item;
    if (is_file($filePath) && is_readable($filePath)) {
        $materialsData[] = [
            'name' => $item,
            'sizeFormatted' => formatBytes(filesize($filePath)),
            // Path untuk href harus di-encode untuk karakter khusus di nama file
            'path' => $materialsPublicPath . '/' . rawurlencode($item)
        ];
    }
}

// Urutkan berdasarkan nama file, case-insensitive
usort($materialsData, function($a, $b) {
    return strcasecmp($a['name'], $b['name']);
});

if (empty($materialsData)) {
    echo json_encode(['status' => 'info', 'message' => 'Belum ada materi yang tersedia.', 'data' => []]);
} else {
    echo json_encode(['status' => 'success', 'data' => $materialsData]);
}
?>