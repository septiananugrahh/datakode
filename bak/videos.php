<?php
declare(strict_types=1);
session_start();
require __DIR__.'/config.php';
require __DIR__.'/video_helpers.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $url): never
{
    header('Location: '.$url);
    exit;
}

if (empty($_SESSION['logged_in'])) {
    redirect('admin.php');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$notice = '';
$db = db();

// Create tables if not exist
try {
    $sql = file_get_contents(__DIR__.'/video_library_schema.sql');
    if ($sql) {
        $db->exec($sql);
        $notice = 'Tabel Video Library berhasil dibuat.';
    }
} catch (PDOException $e) {
    // Table likely already exist
}

// Process import via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    if (! hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $error = 'CSRF token invalid.';
    } elseif (! isset($_FILES['json_file']) || $_FILES['json_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'File upload error.';
    } elseif ($_FILES['json_file']['size'] > 100 * 1024 * 1024) {
        $error = 'File terlalu besar (maks 100MB).';
    } else {
        try {
            $content = file_get_contents($_FILES['json_file']['tmp_name']);
            if ($content === false) {
                throw new Exception('Gagal membaca file.');
            }
            $data = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON tidak valid: '.json_last_error_msg());
            }
            if (! isset($data['files']) || ! is_array($data['files']) || ! isset($data['scan_info'])) {
                throw new Exception('Format JSON tidak valid (missing files/scan_info).');
            }
            $db->beginTransaction();
            require __DIR__.'/import_core.php';
            $db->commit();
            $notice = 'Import selesai.';
        } catch (Throwable $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Stats
$stats = [
    'total_videos' => (int) $db->query('SELECT COUNT(*) FROM videos')->fetchColumn(),
    'total_locations' => (int) $db->query('SELECT COUNT(*) FROM video_locations')->fetchColumn(),
    'total_disks' => (int) $db->query('SELECT COUNT(*) FROM disks')->fetchColumn(),
    'total_scans' => (int) $db->query('SELECT COUNT(*) FROM video_scans')->fetchColumn(),
];

// Search / filter / pagination
$search = trim($_GET['q'] ?? '');
$hddFilter = $_GET['hdd'] ?? '';
$extFilter = $_GET['ext'] ?? '';
$sort = $_GET['sort'] ?? 'name';
$dir = $_GET['dir'] ?? 'asc';
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

// Build WHERE
$where = 'WHERE 1=1';
$params = [];
if ($search !== '') {
    $where .= ' AND v.name LIKE ?';
    $params[] = '%'.$search.'%';
}
if ($hddFilter !== '') {
    $where .= ' AND EXISTS (SELECT 1 FROM video_locations vl JOIN disks d ON vl.disk_id = d.id WHERE vl.video_id = v.id AND d.disk_key = ?)';
    $params[] = $hddFilter;
}
if ($extFilter !== '') {
    $where .= ' AND v.extension = ?';
    $params[] = $extFilter;
}

// Sort whitelist
$sortMap = ['name' => 'v.name', 'size' => 'v.size', 'duration' => 'v.duration', 'modified' => 'MAX(lvl.modified)'];
$sortCol = $sortMap[$sort] ?? 'v.name';
$sortDir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

// Count
$cntSql = "SELECT COUNT(DISTINCT v.id) FROM videos v LEFT JOIN video_locations vl ON v.id = vl.video_id $where";
$cntStmt = $db->prepare($cntSql);
$cntStmt->execute($params);
$total = (int) $cntStmt->fetchColumn();

// Data query
$sql = "SELECT DISTINCT v.id, v.name, v.extension, v.size, v.duration, v.kode,
  COUNT(DISTINCT vl.id) as location_count
FROM videos v
LEFT JOIN video_locations vl ON v.id = vl.video_id
$where
GROUP BY v.id, v.name, v.extension, v.size, v.duration, v.kode
ORDER BY $sortCol $sortDir
LIMIT ? OFFSET ?";
$allParams = $params;
$allParams[] = $limit;
$allParams[] = $offset;
$dataStmt = $db->prepare($sql);
$dataStmt->execute($allParams);
$videos = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

// Get disks for filter
$disks = [];
$stmt = $db->query('SELECT id, disk_key, disk_name FROM disks ORDER BY disk_name ASC');
while ($row = $stmt->fetch()) {
    $disks[] = $row;
}

// Get extensions
$extensions = [];
$stmt = $db->query('SELECT DISTINCT extension FROM videos ORDER BY extension ASC');
while ($row = $stmt->fetch()) {
    if ($row['extension'] !== '') {
        $extensions[] = $row['extension'];
    }
}
$extensions = array_unique($extensions);

// Pagination
$totalPages = max(1, ceil($total / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
}
$start = ($page - 1) * $limit + 1;
$end = min($page * $limit, $total);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Video Library - Datakode</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#182230;font:14px Arial,sans-serif}
.wrap{max-width:1200px;margin:24px auto;padding:0 18px}
header{display:flex;justify-content:space-between;gap:15px;margin-bottom:22px}
h1{font-size:25px;margin:0 6px 0 0}
.sub{color:#667085}
a{color:#2563eb;text-decoration:none}
.btn,button{display:inline-block;padding:8px 13px;border:0;border-radius:7px;background:#2563eb;color:#fff;font-weight:600;cursor:pointer}
.btn.gray{background:#e9edf0;color:#344054}
.btn.red{background:#dc2626}
.card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;padding:19px;box-shadow:0 2px 8px rgba(23,32,51,0.05)}
.card h2{font-size:17px;margin:0 0 16px}
.alert{padding:11px;margin-bottom:15px;border-radius:8px}
.alert.err{background:#fff1f1}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:15px}
.stat-item{background:#fff;border:1px solid #e5e9f0;border-radius:9px;padding:16px;text-align:center}
.stat-num{font-size:28px;font-weight:700;margin-bottom:5px}
.stat-label{font-size:13px;color:#667085;margin-top:0}
.empty{text-align:center;padding:30px;color:#667085}
.filters{display:flex;gap:10px;margin-bottom:15px;flex-wrap:wrap}
.filters input,.filters select{padding:8px;border:1px solid #d0d5dd;border-radius:7px}
.table-wrap{overflow:auto}
table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:11px;border-bottom:1px solid #edf0f4;white-space:nowrap}
th{color:#667085;font-size:12px;font-weight:600}
.pagination{display:flex;gap:8px;margin-top:15px}
.pagination a,.pagination span{display:inline-block;padding:8px 12px;border-radius:7px;text-decoration:none}
.pagination .current{background:#2563eb;color:#fff}

/* Card grid for videos */
.video-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;margin-top:12px;width:100%}
.video-card{border:1px solid #e5e9f0;border-radius:12px;background:#fff;display:flex;flex-direction:column;height:300px;overflow:hidden;transition:transform .15s}
.video-card:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(23,32,51,0.1)}
.video-thumb{width:100%;height:170px;object-fit:cover;background:#eef2f6;border-bottom:1px solid #e5e9f0}
.video-body{padding:10px 12px;flex:1;display:flex;flex-direction:column}
.video-code{font-size:12px;font-weight:700;color:#2563eb;margin-bottom:4px;word-break:break-all}
.video-name{font-size:13px;color:#182230;margin-bottom:6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.video-meta{font-size:11px;color:#667085;display:flex;gap:10px;margin-top:auto}
</style>
</head>
<body>
<main class="wrap">
<header>
<div>
<h1>Video Library</h1>
<div class="sub">Katalog video dari semua HDD</div>
</div>
<a class="btn gray" href="admin.php">Kembali ke Kode</a>
<a class="btn gray" href="?logout=1">Keluar</a>
</header>

<?php if ($notice) { ?><div class="alert"><?= h($notice)?></div><?php } ?>
<?php if ($error) { ?><div class="alert err"><?= h($error)?></div><?php } ?>

<div class="stats-grid">
<div class="stat-item"><div class="stat-num"><?= $stats['total_videos']?></div><div class="stat-label">Video Unik</div></div>
<div class="stat-item"><div class="stat-num"><?= $stats['total_locations']?></div><div class="stat-label">Lokasi Penyimpanan</div></div>
<div class="stat-item"><div class="stat-num"><?= $stats['total_disks']?></div><div class="stat-label">HDD Terdaftar</div></div>
<div class="stat-item"><div class="stat-num"><?= $stats['total_scans']?></div><div class="stat-label">Scan Riwayat</div></div>
</div>

<div class="card">
<h2>Import JSON HDD</h2>
<p>Unggah file JSON hasil pemindaian HDD.</p>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= h($_SESSION['csrf'])?>">
<input type="hidden" name="action" value="import">
<div style="margin:15px 0">
<label style="display:block;font-weight:600;margin-bottom:8px">File JSON</label>
<input type="file" name="json_file" accept=".json,application/json" required>
</div>
<button type="submit">Proses Import</button>
</form>
</div>

<div class="card">
<h2>Daftar Video</h2>
<div class="filters">
<form method="get" style="display:flex;gap:10px;flex:1;flex-wrap:wrap">
<input name="q" placeholder="Cari video..." value="<?= h($search)?>">
<select name="hdd">
<option value="">Semua HDD</option>
<?php foreach ($disks as $d) { ?>
<option value="<?= h($d['disk_key'])?>" <?= $hddFilter === $d['disk_key'] ? 'selected' : '' ?>><?= h($d['disk_name'])?></option>
<?php } ?>
</select>
<select name="ext">
<option value="">Semua Ekstensi</option>
<?php foreach ($extensions as $e) { ?>
<option value="<?= h($e)?>" <?= $extFilter === $e ? 'selected' : '' ?>><?= h($e)?></option>
<?php } ?>
</select>
<button type="submit">Cari</button>
<?php if ($search || $hddFilter || $extFilter) { ?>
<a class="btn gray" href="videos.php">Reset</a>
<?php } ?>
</form>
</div>

<div class="video-grid">
<?php foreach ($videos as $v) { ?>
<?php
    $kode = $v['kode'];
    $kodeStr = $kode ?? '-';
    $thumb = $kode ? thumbnailUrl($kode) : 'https://d.surrit.com/default/cross.png';
    $thumbAlt = $kode ? h($v['name']) : 'Kode tidak ditemukan';
    ?>
<a class="video-card" href="#">
<img class="video-thumb" src="<?= h($thumb)?>" alt="<?= h($thumbAlt)?>" loading="lazy" onerror="this.src='https://d.surrit.com/default/cross.png'">
<div class="video-body">
<div class="video-code"><?= h($kodeStr)?></div>
<div class="video-name"><?= h($v['name'])?></div>
<div class="video-meta">
<span><?= h($v['extension'])?></span>
<span><?= h(number_format((float) $v['size']))?> bytes</span>
<span><?= round((float) $v['duration'], 2)?>s</span>
</div>
</div>
</a>
<?php } ?>
<?php if (! $videos) { ?>
<div class="empty">Belum ada video ditemukan.</div>
<?php } ?>
</div>

<div class="pagination">
<span class="muted">Halaman <?= $page?> dari <?= $totalPages?></span>
<?php if ($page > 1) { ?>
<a href="?page=<?= $page - 1?>&q=<?= h($search)?>&hdd=<?= h($hddFilter)?>&ext=<?= h($extFilter)?>\">&laquo; Sebelumnya</a>
<?php } ?>
<?php if ($page < $totalPages) { ?>
<a href="?page=<?= $page + 1?>&q=<?= h($search)?>&hdd=<?= h($hddFilter)?>&ext=<?= h($extFilter)?>\">Selanjutnya &raquo;</a>
<?php } ?>
</div>
</main>
</body>
</html>
