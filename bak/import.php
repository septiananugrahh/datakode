<?php

declare(strict_types=1);
session_start();
require __DIR__.'/config.php';
require __DIR__.'/video_helpers.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function jsonResponse(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['logged_in'])) {
    jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
}

if (! hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
    jsonResponse(['success' => false, 'error' => 'CSRF token invalid'], 400);
}

if (! isset($_FILES['json_file']) || $_FILES['json_file']['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(['success' => false, 'error' => 'No file uploaded or upload error'], 400);
}

$file = $_FILES['json_file'];
if ($file['size'] > 100 * 1024 * 1024) {
    jsonResponse(['success' => false, 'error' => 'File too large (max 100MB)'], 400);
}

$content = file_get_contents($file['tmp_name']);
if ($content === false) {
    jsonResponse(['success' => false, 'error' => 'Failed to read uploaded file'], 500);
}

$data = json_decode($content, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    jsonResponse(['success' => false, 'error' => 'Invalid JSON: '.json_last_error_msg()], 400);
}

if (! isset($data['files']) || ! is_array($data['files']) || ! isset($data['scan_info'])) {
    jsonResponse(['success' => false, 'error' => 'Missing required fields: files, scan_info'], 400);
}

$db = db();

try {
    $db->beginTransaction();

    // 1. Get or create disk
    $scanInfo = $data['scan_info'];
    $diskUuid = $scanInfo['disk_uuid'] ?? $scanInfo['disk_id'] ?? '';
    $diskId = $scanInfo['disk_id'] ?? '';
    $diskName = $scanInfo['disk_name'] ?? 'Unknown';
    $sourceDir = $scanInfo['source_directory'] ?? '';
    $scanDateStr = $scanInfo['scan_date'] ?? date('c');
    $scanDate = date('Y-m-d H:i:s', strtotime($scanDateStr));
    $totalFiles = (int) ($scanInfo['total_files'] ?? count($data['files']));
    $errors = $scanInfo['errors'] ?? [];

    if ($diskUuid === '' && $diskId === '') {
        throw new RuntimeException('Missing disk_id/disk_uuid in scan_info');
    }

    $diskKey = hash('sha256', $diskUuid !== '' ? $diskUuid : $diskId);

    $stmt = $db->prepare('SELECT id FROM disks WHERE disk_key = ?');
    $stmt->execute([$diskKey]);
    $disk = $stmt->fetch();

    if ($disk) {
        $diskDbId = (int) $disk['id'];
        $stmt = $db->prepare('UPDATE disks SET disk_name = ?, source_directory = ?, last_seen_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$diskName, $sourceDir, $diskDbId]);
    } else {
        $stmt = $db->prepare('INSERT INTO disks (disk_key, disk_id, disk_uuid, disk_name, source_directory) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$diskKey, $diskId, $diskUuid, $diskName, $sourceDir]);
        $diskDbId = (int) $db->lastInsertId();
    }

    // 2. Create scan record
    $stmt = $db->prepare('INSERT INTO video_scans (disk_id, scan_date, total_files, errors, source_directory) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([
        $diskDbId,
        $scanDate,
        $totalFiles,
        json_encode($errors, JSON_UNESCAPED_UNICODE),
        $sourceDir,
    ]);
    $scanDbId = (int) $db->lastInsertId();

    // 3. Process files
    $stats = [
        'processed' => 0,
        'videos_new' => 0,
        'videos_existing' => 0,
        'locations_new' => 0,
        'locations_updated' => 0,
        'skipped' => 0,
        'errors' => 0,
    ];

    $stmtVideoFind = $db->prepare('SELECT id FROM videos WHERE fingerprint = ?');
    $stmtVideoInsert = $db->prepare('INSERT INTO videos (fingerprint, name, normalized_name, extension, size, duration) VALUES (?, ?, ?, ?, ?, ?)');
    $stmtLocFind = $db->prepare('SELECT id FROM video_locations WHERE video_id = ? AND disk_id = ? AND path_hash = ?');
    $stmtLocInsert = $db->prepare('INSERT INTO video_locations (video_id, disk_id, path, path_hash, modified, source_directory, first_seen_scan_id, last_seen_scan_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmtLocUpdate = $db->prepare('UPDATE video_locations SET modified = ?, source_directory = ?, last_seen_scan_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');

    foreach ($data['files'] as $fileData) {
        $stats['processed']++;

        $name = (string) ($fileData['name'] ?? '');
        $size = (int) ($fileData['size'] ?? 0);
        $duration = (float) ($fileData['duration'] ?? 0);
        $ext = (string) ($fileData['extension'] ?? '');
        $path = (string) ($fileData['path'] ?? '');
        $modified = (string) ($fileData['modified'] ?? date('Y-m-d H:i:s'));
        $sourceDirectory = (string) ($fileData['source_directory'] ?? $sourceDir);

        if ($name === '' || $size <= 0) {
            $stats['skipped']++;

            continue;
        }

        $fingerprint = computeFingerprint($name, $size, $duration);
        $normalizedName = normalizeName($name);
        $pathHash = computePathHash($diskKey, $path, $name);

        // Find or create video
        $stmtVideoFind->execute([$fingerprint]);
        $video = $stmtVideoFind->fetch();

        if ($video) {
            $videoDbId = (int) $video['id'];
            $stats['videos_existing']++;
        } else {
            $stmtVideoInsert->execute([$fingerprint, $name, $normalizedName, $ext, $size, $duration]);
            $videoDbId = (int) $db->lastInsertId();
            $stats['videos_new']++;
        }

        // Find or create location
        $stmtLocFind->execute([$videoDbId, $diskDbId, $pathHash]);
        $location = $stmtLocFind->fetch();

        if ($location) {
            $stmtLocUpdate->execute([$modified, $sourceDirectory, $scanDbId, (int) $location['id']]);
            $stats['locations_updated']++;
        } else {
            $stmtLocInsert->execute([$videoDbId, $diskDbId, $path, $pathHash, $modified, $sourceDirectory, $scanDbId, $scanDbId]);
            $stats['locations_new']++;
        }
    }

    $db->commit();

    jsonResponse([
        'success' => true,
        'disk' => [
            'id' => $diskDbId,
            'name' => $diskName,
            'uuid' => $diskUuid,
        ],
        'scan_id' => $scanDbId,
        'stats' => $stats,
    ]);

} catch (Throwable $e) {
    $db->rollBack();
    jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
}
