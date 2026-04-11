<?php
// Check if this file is being included or accessed directly
if (!defined('INCLUDED_FROM_CONFIG')) {
    // We're accessed directly, so process the upload
    require_once 'config.php';
    
    header('Content-Type: application/json');
    // Increase maximum execution time if needed for large uploads
    set_time_limit(300);
    // Show all errors during development
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
    
    // Initialize and run
    $handler = new FileUploadHandler();
    $handler->handleUpload();
}

class FileUploadHandler {
    private $uploadDir;
    private $maxFileSize;
    private $allowedTypes;
    private $uploadSessionDir;
    private $debug;
    private $enableFormatValidation;
    private $availableClasses;

    public function __construct() {
        $this->uploadDir = __DIR__ . '/uploads';
        $this->maxFileSize = MAX_FILE_SIZE;
        $this->allowedTypes = ['cpp', 'py', 'js'];
        $this->debug = DEBUG_MODE;
        $this->enableFormatValidation = ENABLE_FORMAT_VALIDATION;
        $this->availableClasses = array_keys(AVAILABLE_CLASSES);
        
        // Ensure base upload directory exists
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
        
        // Log start of the request
        $this->logDebug('New upload request started');
        $this->logDebug('Format validation: ' . ($this->enableFormatValidation ? 'Enabled' : 'Disabled'));
    }

    public function handleUpload() {
        try {
            $this->validateRequest();
            
            $username = $this->sanitizeInput($_POST['username'] ?? 'anonymous');
            $classname = $this->sanitizeInput($_POST['classname'] ?? '');
            $timestamp = date('Y-m-d_H-i-s');
            $hostname = gethostbyaddr($_SERVER['REMOTE_ADDR']);
            
            $this->logDebug("Processing upload for user: $username, class: $classname, host: $hostname");
            
            // Create class directory if it doesn't exist
            $classDir = $this->uploadDir . '/' . $classname;
            if (!file_exists($classDir)) {
                mkdir($classDir, 0755, true);
                $this->logDebug("Created class directory: $classDir");
            }
            
            // Create session directory inside the class directory
            $this->uploadSessionDir = sprintf(
                '%s/%s/%s_%s_%s',
                $this->uploadDir,
                $classname,
                $username,
                $this->sanitizeInput($hostname),
                $timestamp
            );
            
            if (!mkdir($this->uploadSessionDir, 0755, true)) {
                throw new Exception('Failed to create upload directory');
            }
            
            $this->logDebug("Created upload directory: {$this->uploadSessionDir}");

            $uploadedFiles = [];
            $errors = [];

            // Check if files were actually received
            if (empty($_FILES) || !isset($_FILES['fileUpload'])) {
                throw new Exception('No files were received by the server');
            }
            
            $this->logDebug("Received " . count($_FILES['fileUpload']['name']) . " files");

            // Handle multiple files
            foreach ($_FILES['fileUpload']['tmp_name'] as $key => $tmpName) {
                try {
                    $originalName = $_FILES['fileUpload']['name'][$key];
                    $fileSize = $_FILES['fileUpload']['size'][$key];
                    $error = $_FILES['fileUpload']['error'][$key];
                    
                    $this->logDebug("Processing file: $originalName, size: $fileSize bytes, error code: $error");

                    if ($error !== UPLOAD_ERR_OK) {
                        $errorMessage = $this->getUploadErrorMessage($error);
                        throw new Exception("Upload error for file '{$originalName}': {$errorMessage}");
                    }
                    
                    if (empty($tmpName) || !file_exists($tmpName)) {
                        throw new Exception("Missing temporary file for '{$originalName}'");
                    }

                    $this->validateSingleFile([
                        'name' => $originalName,
                        'size' => $fileSize,
                        'tmp_name' => $tmpName
                    ]);

                    $newFilename = $this->generateUniqueFilename($originalName, $username);
                    $destination = $this->uploadSessionDir . '/' . $newFilename;
                    
                    $this->logDebug("Moving file from $tmpName to $destination");

                    if (move_uploaded_file($tmpName, $destination)) {
                        $uploadedFiles[] = $newFilename;
                        $this->logDebug("Successfully moved file to $destination");
                    } else {
                        $moveError = error_get_last();
                        throw new Exception("Failed to move file: $originalName. Error: " . ($moveError ? $moveError['message'] : 'Unknown error'));
                    }
                } catch (Exception $e) {
                    $this->logDebug("Error processing file: " . $e->getMessage());
                    $errors[] = $e->getMessage();
                }
            }

            // Create metadata file
            $this->saveMetadata($username, $classname, $uploadedFiles);

            if (count($errors) > 0) {
                $this->logDebug("Encountered " . count($errors) . " errors during upload");
                
                if (count($uploadedFiles) === 0) {
                    // If no files were uploaded successfully, remove the empty directory
                    rmdir($this->uploadSessionDir);
                    $this->logDebug("No successful uploads, removing directory");
                    return $this->sendResponse(
                        false,
                        'All files failed to upload',
                        null,
                        ['errors' => $errors]
                    );
                }
                
                return $this->sendResponse(
                    false,
                    'Some files failed to upload',
                    $this->uploadSessionDir,
                    ['errors' => $errors, 'files' => $uploadedFiles]
                );
            }
            
            $this->logDebug("Upload completed successfully with " . count($uploadedFiles) . " files");

            return $this->sendResponse(
                true,
                'All files uploaded successfully',
                $this->uploadSessionDir,
                ['files' => $uploadedFiles]
            );

        } catch (Exception $e) {
            $this->logDebug("Critical error: " . $e->getMessage());
            
            // Clean up partial uploads if there was an error
            if (isset($this->uploadSessionDir) && file_exists($this->uploadSessionDir)) {
                $this->removeDirectory($this->uploadSessionDir);
                $this->logDebug("Removed directory due to error");
            }
            return $this->sendResponse(false, $e->getMessage());
        }
    }

    private function validateRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Invalid request method');
        }
        
        $this->logDebug("POST data: " . json_encode($_POST));
        $this->logDebug("FILES structure: " . json_encode(array_keys($_FILES)));
        
        if (empty($_FILES)) {
            throw new Exception('No files were uploaded (empty $_FILES)');
        }

        if (!isset($_FILES['fileUpload']) || !isset($_FILES['fileUpload']['name']) || empty($_FILES['fileUpload']['name'][0])) {
            throw new Exception('No files were selected for upload');
        }
        
        if (!isset($_POST['username']) || trim($_POST['username']) === '') {
            throw new Exception('Username is required');
        }
        
        if (!isset($_POST['classname']) || trim($_POST['classname']) === '') {
            throw new Exception('Kelas is required');
        }
        
        $classname = $this->sanitizeInput($_POST['classname']);
        if (!in_array($classname, $this->availableClasses)) {
            throw new Exception('Kelas tidak valid. Pilih dari daftar kelas yang tersedia.');
        }
    }

    private function validateSingleFile($file) {
        if ($file['size'] <= 0) {
            throw new Exception("File '{$file['name']}' is empty");
        }
        
        if ($file['size'] > $this->maxFileSize) {
            throw new Exception("File '{$file['name']}' exceeds size limit of 10MB");
        }

        // Skip format validation if disabled
        if ($this->enableFormatValidation) {
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $this->allowedTypes)) {
                throw new Exception("Invalid file type for '{$file['name']}'. Allowed types: " . implode(', ', $this->allowedTypes));
            }
        }
    }

    private function saveMetadata($username, $classname, $files) {
        $metadata = [
            'username' => $username,
            'classname' => $classname,
            'upload_time' => date('Y-m-d H:i:s'),
            'hostname' => gethostbyaddr($_SERVER['REMOTE_ADDR']),
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'files' => $files
        ];

        $metadataPath = $this->uploadSessionDir . '/metadata.json';
        file_put_contents(
            $metadataPath,
            json_encode($metadata, JSON_PRETTY_PRINT)
        );
        
        $this->logDebug("Saved metadata to $metadataPath");
    }

    private function generateUniqueFilename($originalName, $username) {
        // Get original filename parts
        $fileInfo = pathinfo($originalName);
        $originalNameWithoutExt = $fileInfo['filename'];
        $extension = $fileInfo['extension'];
        
        // Sanitize components
        $sanitizedUsername = preg_replace('/[^a-zA-Z0-9]/', '_', $username);
        
        // New format: username_originalfilename.extension
        return sprintf(
            '%s_%s.%s',
            $sanitizedUsername,
            $originalNameWithoutExt, // Original filename at the end
            $extension
        );
    }

    private function sanitizeInput($input) {
        return preg_replace('/[^a-zA-Z0-9\s]/', '_', trim($input));
    }
    
    private function getUploadErrorMessage($error) {
        switch ($error) {
            case UPLOAD_ERR_INI_SIZE:
                return 'The uploaded file exceeds the upload_max_filesize directive in php.ini';
            case UPLOAD_ERR_FORM_SIZE:
                return 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form';
            case UPLOAD_ERR_PARTIAL:
                return 'The uploaded file was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing a temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'A PHP extension stopped the file upload';
            default:
                return 'Unknown upload error';
        }
    }
    
    private function removeDirectory($dir) {
        if (!file_exists($dir)) {
            return true;
        }
        
        if (!is_dir($dir)) {
            return unlink($dir);
        }
        
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }
            
            if (!$this->removeDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }
        
        return rmdir($dir);
    }
    
    private function logDebug($message) {
        if ($this->debug) {
            $logFile = __DIR__ . '/upload_log.txt';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] $message\n";
            
            // Append to log file
            file_put_contents($logFile, $logMessage, FILE_APPEND);
        }
    }

    private function sendResponse($success, $message, $directory = null, $extra = []) {
        $response = array_merge([
            'status' => $success ? 'success' : 'error',
            'message' => $message,
            'directory' => $directory,
            'timestamp' => date('Y-m-d H:i:s')
        ], $extra);
        
        $this->logDebug("Sending response: " . json_encode($response));
        
        echo json_encode($response);
        return true;
    }
}

// Error handling
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $message = "PHP Error [$errno]: $errstr in $errfile on line $errline";
    
    // Log the error
    $logFile = __DIR__ . '/upload_error_log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});