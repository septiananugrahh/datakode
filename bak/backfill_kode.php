<?php

declare(strict_types=1);
require __DIR__.'/config.php';
require __DIR__.'/video_helpers.php';

$db = db();
$stmtVideoFind = $db->query('SELECT id, name FROM videos WHERE kode IS NULL');
$stmtUpdate = $db->prepare('UPDATE videos SET kode = ? WHERE id = ?');
$stmtCodeCheck = $db->prepare('SELECT 1 FROM codes WHERE code = ? LIMIT 1');

function resolveKode(string $name, PDO $db, $stmtCodeCheck): ?string
{
    $code = extractVideoCode($name);
    if ($code === null) {
        return null;
    }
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

$updated = 0;
while ($row = $stmtVideoFind->fetch(PDO::FETCH_ASSOC)) {
    $kode = resolveKode($row['name'], $db, $stmtCodeCheck);
    if ($kode) {
        $stmtUpdate->execute([$kode, (int) $row['id']]);
        $updated++;
    }
}

echo "Backfilled $updated videos with kode.\n";

// Show sample
$stmt = $db->query('SELECT id, name, kode FROM videos WHERE kode IS NOT NULL LIMIT 5');
echo "Sample:\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo ' - '.$row['name'].' => '.$row['kode']."\n";
}

$total = (int) $db->query('SELECT COUNT(*) FROM videos WHERE kode IS NOT NULL')->fetchColumn();
echo "Total with kode: $total\n";
