<?php
// get_submissions.php

require_once 'config.php'; // Untuk AVAILABLE_CLASSES

header('Content-Type: application/json');

// Base direktori uploads
$uploadBaseDir = __DIR__ . '/uploads';

$submissionsData = [];
$errors = [];

if (!is_dir($uploadBaseDir) || !is_readable($uploadBaseDir)) {
    echo json_encode(['status' => 'error', 'message' => 'Direktori uploads tidak ditemukan atau tidak dapat dibaca.', 'data' => []]);
    exit;
}

// Ambil daftar kelas dari config.php agar urutannya konsisten dan warnanya bisa diakses
$availableClassesConfig = AVAILABLE_CLASSES;

foreach ($availableClassesConfig as $className => $classColor) {
    $classDir = $uploadBaseDir . '/' . $className;
    $classSubmissions = [
        'className' => $className,
        'classColor' => $classColor, // Sertakan warna kelas
        'folders' => []
    ];

    if (is_dir($classDir) && is_readable($classDir)) {
        $sessionFoldersRaw = scandir($classDir);
        $sessionFolders = [];
        if ($sessionFoldersRaw !== false) {
            $sessionFolders = array_filter($sessionFoldersRaw, function ($item) use ($classDir) {
                return is_dir($classDir . '/' . $item) && $item !== '.' && $item !== '..';
            });
        }


        // Urutkan folder sesi berdasarkan timestamp (bagian terakhir dari nama folder) descending
        usort($sessionFolders, function ($a, $b) {
            // Ekstrak timestamp: username_hostname_YYYY-MM-DD_HH-MM-SS
            // Ambil dua bagian terakhir setelah '_'
            $partsA = explode('_', $a);
            $partsB = explode('_', $b);

            // Timestamp ada di dua elemen terakhir
            $timestampAStr = count($partsA) >= 2 ? $partsA[count($partsA)-2] . '_' . $partsA[count($partsA)-1] : "0000-00-00_00-00-00";
            $timestampBStr = count($partsB) >= 2 ? $partsB[count($partsB)-2] . '_' . $partsB[count($partsB)-1] : "0000-00-00_00-00-00";
            
            return strcmp($timestampBStr, $timestampAStr); // $b vs $a untuk descending
        });

        foreach ($sessionFolders as $sessionFolder) {
            $sessionPath = $classDir . '/' . $sessionFolder;
            $folderData = [
                'folderName' => $sessionFolder,
                'files' => [],
                'metadata' => [ // Default metadata jika metadata.json tidak ada
                    'username'    => 'N/A',
                    'upload_time' => 'N/A',
                    'hostname'    => 'N/A',
                ]
            ];

            // Coba baca metadata.json
            $metadataFile = $sessionPath . '/metadata.json';
            if (file_exists($metadataFile) && is_readable($metadataFile)) {
                $metadataContent = file_get_contents($metadataFile);
                if ($metadataContent !== false) {
                    $decodedMetadata = json_decode($metadataContent, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decodedMetadata)) {
                        $folderData['metadata']['username'] = $decodedMetadata['username'] ?? $folderData['metadata']['username'];
                        $folderData['metadata']['upload_time'] = $decodedMetadata['upload_time'] ?? $folderData['metadata']['upload_time'];
                        $folderData['metadata']['hostname'] = $decodedMetadata['hostname'] ?? $folderData['metadata']['hostname'];
                    }
                }
            } else {
                // Jika metadata.json tidak ada, coba ekstrak dari nama folder
                // Format: NIM_Nama_KelasPC_Hostname_Tanggal_Waktu
                // Contoh: 202331280_AriPutra_AP2DPC18_LAPTOP-XYZ_2024-07-31_15-30-00
                $parts = explode('_', $sessionFolder);
                $numParts = count($parts);
                if ($numParts >= 3) { // Minimal username_hostname_timestamp
                    // Timestamp (tanggal dan waktu)
                    $timeStr = $parts[$numParts - 1]; // HH-MM-SS
                    $dateStr = $parts[$numParts - 2]; // YYYY-MM-DD
                    $folderData['metadata']['upload_time'] = $dateStr . ' ' . str_replace('-', ':', $timeStr);

                    // Hostname
                    $folderData['metadata']['hostname'] = $parts[$numParts - 3];

                    // Username (semua bagian sebelum hostname dan timestamp)
                    $usernameParts = array_slice($parts, 0, $numParts - 3);
                    $folderData['metadata']['username'] = implode('_', $usernameParts);
                } else {
                     // Jika format tidak dikenali, fallback ke nama folder
                    $folderData['metadata']['username'] = $sessionFolder;
                }
            }


            $filesInSessionRaw = scandir($sessionPath);
            $filesInSession = [];
            if ($filesInSessionRaw !== false) {
                $filesInSession = array_filter($filesInSessionRaw, function ($item) use ($sessionPath) {
                    return is_file($sessionPath . '/' . $item) && $item !== 'metadata.json' && $item !== '.' && $item !== '..';
                });
            }
            
            sort($filesInSession); // Urutkan file berdasarkan nama
            foreach ($filesInSession as $file) {
                $folderData['files'][] = $file;
            }

            if (!empty($folderData['files'])) { // Hanya tambahkan jika ada file (selain metadata.json)
                $classSubmissions['folders'][] = $folderData;
            }
        }
    }
    // Hanya tambahkan kelas jika ada folder di dalamnya
    if (!empty($classSubmissions['folders'])) {
        $submissionsData[] = $classSubmissions;
    }
}

if (empty($submissionsData) && empty($errors)) {
    echo json_encode(['status' => 'info', 'message' => 'Belum ada file yang diupload.', 'data' => []]);
} elseif (!empty($errors)) {
    echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan saat mengambil data.', 'errors' => $errors, 'data' => $submissionsData]);
} else {
    echo json_encode(['status' => 'success', 'data' => $submissionsData]);
}

?>