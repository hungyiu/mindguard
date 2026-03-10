<?php
/**
 * Audio Helper Functions
 * Handles audio file validation, storage, and database operations
 */

// Audio upload configuration
define('AUDIO_UPLOAD_DIR', __DIR__ . '/../uploads/audio/');
define('MAX_AUDIO_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['wav']);
define('ALLOWED_MIME_TYPES', ['audio/wav', 'audio/x-wav', 'audio/wave']);

/**
 * Validate uploaded audio file
 * 
 * @param array $file $_FILES['audio_file']
 * @return array ['valid' => bool, 'error' => string]
 */
function validateAudioFile($file) {
    // Check file size
    if ($file['size'] > MAX_AUDIO_SIZE) {
        return [
            'valid' => false,
            'error' => 'File too large. Maximum size: ' . (MAX_AUDIO_SIZE / 1024 / 1024) . 'MB'
        ];
    }
    
    if ($file['size'] == 0) {
        return [
            'valid' => false,
            'error' => 'File is empty'
        ];
    }
    
    // Check file extension
    $filename = basename($file['name']);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return [
            'valid' => false,
            'error' => 'Invalid file type. Only WAV files allowed.'
        ];
    }
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_MIME_TYPES)) {
        return [
            'valid' => false,
            'error' => 'Invalid MIME type. Expected audio/wav, got: ' . $mimeType
        ];
    }
    
    return ['valid' => true];
}

/**
 * Save audio file to uploads directory
 * Organizes files by year/month: uploads/audio/2026/01/child_1_xxx.wav
 * 
 * @param array $file $_FILES['audio_file']
 * @param int $childId Child ID
 * @return array ['success' => bool, 'filename' => string, 'duration_ms' => int, 'error' => string]
 */
function saveAudioFile($file, $childId) {
    try {
        // Generate directory structure: YYYY/MM/
        $year = date('Y');
        $month = date('m');
        $targetDir = AUDIO_UPLOAD_DIR . $year . '/' . $month . '/';
        
        // Create directory if not exists
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true)) {
                return [
                    'success' => false,
                    'error' => 'Failed to create upload directory'
                ];
            }
        }
        
        // Extract original filename (keep Android's naming)
        $originalName = basename($file['name']);
        $filename = $year . '/' . $month . '/' . $originalName;
        $targetPath = $targetDir . $originalName;
        
        // Check if file already exists (duplicate upload)
        if (file_exists($targetPath)) {
            // Add timestamp suffix to make it unique
            $timestamp = time();
            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $basename = pathinfo($originalName, PATHINFO_FILENAME);
            $newName = $basename . '_' . $timestamp . '.' . $ext;
            $filename = $year . '/' . $month . '/' . $newName;
            $targetPath = $targetDir . $newName;
        }
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return [
                'success' => false,
                'error' => 'Failed to move uploaded file'
            ];
        }
        
        // Calculate audio duration from file size
        // WAV format: 44100 Hz, 16-bit, mono = 88,200 bytes/second
        $fileSize = filesize($targetPath);
        $dataSize = $fileSize - 44; // Subtract WAV header (44 bytes)
        $durationMs = ($dataSize / 88200) * 1000;
        
        return [
            'success' => true,
            'filename' => $filename,
            'duration_ms' => round($durationMs),
            'file_size' => $fileSize
        ];
        
    } catch (Exception $e) {
        error_log('saveAudioFile error: ' . $e->getMessage());
        return [
            'success' => false,
            'error' => 'File save error: ' . $e->getMessage()
        ];
    }
}

/**
 * Insert sound event into database
 * 
 * @param int $childId
 * @param string $detectedAt Timestamp (YYYY-MM-DD HH:MM:SS)
 * @param float $volumeDb Decibel level
 * @param string $audioFile Relative path (YYYY/MM/filename.wav)
 * @param int $durationMs Duration in milliseconds
 * @return int|false Event ID on success, false on failure
 */
function insertSoundEvent($childId, $detectedAt, $volumeDb, $audioFile, $durationMs) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO sound_events (
                child_id, 
                detected_at, 
                volume_db, 
                audio_file, 
                duration_ms
            ) VALUES (?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $childId,
            $detectedAt,
            $volumeDb,
            $audioFile,
            $durationMs
        ]);
        
        if ($result) {
            return $pdo->lastInsertId();
        }
        
        return false;
        
    } catch (PDOException $e) {
        error_log('insertSoundEvent error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get full file path from relative filename
 * 
 * @param string $filename Relative path (YYYY/MM/filename.wav)
 * @return string Full absolute path
 */
function getAudioFilePath($filename) {
    return AUDIO_UPLOAD_DIR . $filename;
}

/**
 * Get web-accessible URL for audio file
 * 
 * @param string $filename Relative path (YYYY/MM/filename.wav)
 * @return string URL
 */
function getAudioFileUrl($filename) {
    // Assuming your web root is accessible at /uploads/audio/
    return '/uploads/audio/' . $filename;
}

/**
 * Delete audio file
 * 
 * @param string $filename Relative path
 * @return bool Success
 */
function deleteAudioFile($filename) {
    $fullPath = getAudioFilePath($filename);
    
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    
    return false;
}

/**
 * Get sound event by ID
 * 
 * @param int $eventId
 * @return array|false Event data or false
 */
function getSoundEvent($eventId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                se.*,
                c.child_name,
                c.medical_record_no
            FROM sound_events se
            JOIN children c ON se.child_id = c.id
            WHERE se.id = ?
        ");
        
        $stmt->execute([$eventId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log('getSoundEvent error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get sound events for a specific child
 * 
 * @param int $childId
 * @param int $limit Number of results
 * @param int $offset Pagination offset
 * @return array|false Array of events or false
 */
function getChildSoundEvents($childId, $limit = 50, $offset = 0) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT *
            FROM sound_events
            WHERE child_id = ?
            ORDER BY detected_at DESC
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute([$childId, $limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log('getChildSoundEvents error: ' . $e->getMessage());
        return false;
    }
}
?>
