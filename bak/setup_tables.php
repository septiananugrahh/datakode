<?php

declare(strict_types=1);
require __DIR__.'/config.php';

try {
    $db = db();
    $sql = file_get_contents(__DIR__.'/video_library_schema.sql');

    // Remove USE datakode; line
    $sql = preg_replace('/USE\s+datakode;/i', '', $sql);

    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        if (empty($stmt) || strpos($stmt, '--') === 0) {
            continue;
        }
        echo 'Executing: '.substr($stmt, 0, 50)."...\n";
        $db->exec($stmt);
    }

    echo "\nSUCCESS: All tables created.\n";

    // Verify
    $tables = $db->query("SHOW TABLES LIKE 'disks'")->fetchAll();
    echo 'Tables: '.count($tables)."\n";

} catch (Throwable $e) {
    echo 'ERROR: '.$e->getMessage()."\n";
    exit(1);
}
