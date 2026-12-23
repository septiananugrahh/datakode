<?php

// import_core.php - Core import logic, included by videos.php during transaction
declare(strict_types=1);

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

// Get or create disk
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

// Create scan record
$stmt = $db->prepare('INSERT INTO video_scans (disk_id, scan_date, total_files, errors, source_directory) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([
    $diskDbId,
    $scanDate,
    $totalFiles,
    json_encode($errors, JSON_UNESCAPED_UNICODE),
    $sourceDir,
]);
$scanDbId = (int) $db->lastInsertId();

// Process files
$stats = [
    'processed' => 0,
    'videos_new' => 0,
    'videos_existing' => 0,
    'locations_new' => 0,
    'locations_updated' => 0,
    'skipped' => 0,
];

$stmtVideoFind = $db->prepare('SELECT id FROM videos WHERE fingerprint = ?');
$stmtVideoInsert = $db->prepare('INSERT INTO videos (fingerprint, name, normalized_name, extension, size, duration, kode) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmtLocFind = $db->prepare('SELECT id FROM video_locations WHERE video_id = ? AND disk_id = ? AND path_hash = ?');
$stmtLocInsert = $db->prepare('INSERT INTO video_locations (video_id, disk_id, path, path_hash, modified, source_directory, first_seen_scan_id, last_seen_scan_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$stmtLocUpdate = $db->prepare('UPDATE video_locations SET modified = ?, source_directory = ?, last_seen_scan_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
$stmtCodeCheck = $db->prepare('SELECT 1 FROM codes WHERE code = ? LIMIT 1');

function resolveKode(string $name, PDO $db, $stmtCodeCheck): ?string
{
    $code = extractVideoCode($name);
    if ($code === null) {
        return null;
    }
    // Extract candidate prefixes from code parts separated by '-'
    // ABF-376 -> ABF, DLDSS-440 -> DLDSS, FC2-PPV-123 -> FC2-PPV, START-01 -> START
    $parts = explode('-', $code);
    for ($i = count($parts); $i >= 1; $i--) {
        $prefix = strtoupper(implode('-', array_slice($parts, 0, $i)));
        $stmtCodeCheck->execute([$prefix]);
        if ($stmtCodeCheck->fetch()) {
            return $prefix;
        }
    }

    return null;
}

foreach ($data['files'] as $fileData) {
    $stats['processed']++;

    $name = (string) ($fileData['name'] ?? '');
    $size = (int) ($fileData['size'] ?? 0);
    $duration = (float) ($fileData['duration'] ?? 0);
    $ext = (string) ($fileData['extension'] ?? '');
    $path = (string) ($fileData['path'] ?? '');
    $modifiedRaw = $fileData['modified'] ?? null;
    $modified = $modifiedRaw !== null ? date('Y-m-d H:i:s', strtotime($modifiedRaw)) : date('Y-m-d H:i:s');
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
        $kode = resolveKode($name, $db, $stmtCodeCheck);
        $stmtVideoInsert->execute([$fingerprint, $name, $normalizedName, $ext, $size, $duration, $kode]);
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

$notice = sprintf(
    'Import selesai. %d video diproses (%d baru, %d existing). %d lokasi baru, %d diperbarui. %d skipped.',
    $stats['processed'],
    $stats['videos_new'],
    $stats['videos_existing'],
    $stats['locations_new'],
    $stats['locations_updated'],
    $stats['skipped']
);
