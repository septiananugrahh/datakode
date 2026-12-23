<?php
declare(strict_types=1);
session_start();
require __DIR__.'/config.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function redirect(): never
{
    header('Location: admin.php');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$notice = '';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    redirect();
}

if (empty($_SESSION['logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = (string) ($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if (hash_equals(ADMIN_USERNAME, $username) && hash_equals(ADMIN_PASSWORD, $password)
            && ADMIN_PASSWORD !== 'GANTI_PASSWORD_INI') {
            session_regenerate_id(true);
            $_SESSION['logged_in'] = true;
            redirect();
        }
        $error = 'Login gagal. Periksa username/password dan konfigurasi config.php.';
    }
    ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login Datakode</title>
    <style>
    *{box-sizing:border-box}body{margin:0;background:#f3f5f9;font:15px Arial;color:#182230;min-height:100vh;display:grid;place-items:center;padding:20px}
    .panel{width:100%;max-width:390px;background:#fff;padding:28px;border:1px solid #e5e9f0;border-radius:14px;box-shadow:0 12px 35px #17203312}
    h1{font-size:23px;margin:0 0 8px}.muted{color:#687386;margin:0 0 22px}label{display:block;font-weight:600;margin:14px 0 7px}
    input{width:100%;padding:12px;border:1px solid #d6dce5;border-radius:8px;font-size:15px}button{width:100%;padding:12px;margin-top:20px;border:0;border-radius:8px;background:#2563eb;color:white;font-weight:700;cursor:pointer}
    .error{background:#fff1f1;color:#b42318;padding:10px;border-radius:8px;margin:12px 0}
    </style></head><body><form class="panel" method="post"><h1>Manajemen Datakode</h1><p class="muted">Silakan login untuk mengelola daftar kode.</p>
    <?php if ($error) { ?><div class="error"><?= h($error)?></div><?php } ?>
    <label>Username</label><input name="username" required autocomplete="username">
    <label>Password</label><input type="password" name="password" required autocomplete="current-password">
    <button type="submit">Masuk</button></form></body></html><?php
    exit;
}

try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (! hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman.');
        }
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'add') {
            $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
            if ($code === '') {
                throw new RuntimeException('Kode tidak boleh kosong.');
            }
            $stmt = $pdo->prepare('INSERT INTO codes (code) VALUES (?)');
            $stmt->execute([$code]);
            $notice = 'Kode berhasil ditambahkan.';
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
            if ($id < 1 || $code === '') {
                throw new RuntimeException('Data edit tidak valid.');
            }
            $stmt = $pdo->prepare('UPDATE codes SET code = ? WHERE id = ?');
            $stmt->execute([$code, $id]);
            $notice = 'Kode berhasil diperbarui.';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM codes WHERE id = ?');
            $stmt->execute([(int) ($_POST['id'] ?? 0)]);
            $notice = 'Kode berhasil dihapus.';
        } elseif ($action === 'import') {
            $raw = trim((string) ($_POST['bulk_codes'] ?? ''));
            $items = preg_split('/[\r\n,;\t ]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
            $insert = $pdo->prepare('INSERT IGNORE INTO codes (code) VALUES (?)');
            $count = 0;
            foreach ($items as $item) {
                $item = strtoupper(trim($item));
                if ($item !== '' && preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $item)) {
                    $insert->execute([$item]);
                    $count += $insert->rowCount();
                }
            }
            $notice = "$count kode baru berhasil diimpor (duplikat dilewati).";
        }
    }
} catch (Throwable $e) {
    $error = $e instanceof PDOException && str_contains($e->getMessage(), 'Duplicate')
        ? 'Kode tersebut sudah ada.' : $e->getMessage();
}

$q = trim((string) ($_GET['q'] ?? ''));
$stmt = db()->prepare('SELECT id, code, created_at FROM codes WHERE code LIKE ? ORDER BY code ASC LIMIT 1000');
$stmt->execute(['%'.$q.'%']);
$rows = $stmt->fetchAll();
$total = (int) db()->query('SELECT COUNT(*) FROM codes')->fetchColumn();
$editId = (int) ($_GET['edit'] ?? 0);
$editCode = '';
if ($editId) {
    $find = db()->prepare('SELECT code FROM codes WHERE id = ?');
    $find->execute([$editId]);
    $editCode = (string) ($find->fetchColumn() ?: '');
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manajemen Datakode</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#182230;font:14px Arial,sans-serif}.wrap{max-width:1050px;margin:35px auto;padding:0 18px}
header{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:22px}h1{font-size:25px;margin:0 0 6px}.sub{color:#667085}
a{color:#2563eb;text-decoration:none}.btn,button{display:inline-block;border:0;border-radius:7px;padding:10px 13px;background:#2563eb;color:#fff;font-weight:600;cursor:pointer;font-size:14px}
.btn.gray{background:#e9edf4;color:#344054}.btn.red,button.red{background:#dc2626}.grid{display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start}
.card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;padding:19px;box-shadow:0 3px 12px #17203308}.card h2{font-size:17px;margin:0 0 16px}
label{display:block;font-weight:600;margin:12px 0 7px}input,textarea{width:100%;border:1px solid #d0d5dd;border-radius:7px;padding:11px;font:14px Arial}
textarea{min-height:115px;resize:vertical}.full{width:100%;margin-top:12px}.stats{display:flex;gap:8px;align-items:center;margin-bottom:15px}.count{font-size:22px;font-weight:700}.muted{color:#667085}
.alert{padding:11px 13px;border-radius:8px;margin-bottom:15px;background:#ecfdf3;color:#027a48}.alert.err{background:#fff1f1;color:#b42318}
.tools{display:flex;gap:8px;margin-bottom:14px}.tools input{flex:1;min-width:0}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:11px 9px;border-bottom:1px solid #edf0f4;white-space:nowrap}th{color:#667085;font-size:12px;text-transform:uppercase}td.code{font-weight:700;letter-spacing:.3px}.actions{display:flex;gap:6px;align-items:center}.actions form{margin:0}.small{padding:7px 9px;font-size:12px}.empty{text-align:center;padding:30px;color:#667085}
@media(max-width:760px){.grid{grid-template-columns:1fr}.wrap{margin:20px auto}header{align-items:flex-start}.tools{flex-wrap:wrap}}
</style></head><body><main class="wrap">
<header><div><h1>Manajemen Datakode</h1><div class="sub">Kelola kode yang digunakan oleh userscript.</div></div><a class="btn gray" href="videos.php">Video Library</a><a class="btn gray" href="?logout=1">Keluar</a></header>
<?php if ($notice) { ?><div class="alert"><?= h($notice)?></div><?php } ?><?php if ($error) { ?><div class="alert err"><?= h($error)?></div><?php } ?>
<div class="grid"><section class="card">
<h2><?= $editCode ? 'Edit kode' : 'Tambah kode' ?></h2>
<form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="<?= $editCode ? 'update' : 'add' ?>">
<?php if ($editCode) { ?><input type="hidden" name="id" value="<?= $editId?>"><?php } ?>
<label>Kode</label><input name="code" required maxlength="100" placeholder="Contoh: ABP" value="<?= h($editCode)?>" style="text-transform:uppercase">
<button class="full" type="submit"><?= $editCode ? 'Simpan perubahan' : 'Tambah kode' ?></button>
<?php if ($editCode) { ?><a class="btn gray full" style="text-align:center" href="admin.php">Batal edit</a><?php } ?></form>
<hr style="border:0;border-top:1px solid #edf0f4;margin:20px 0">
<h2>Import massal</h2><p class="muted">Pisahkan kode dengan baris baru, koma, atau spasi.</p>
<form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="import">
<textarea name="bulk_codes" placeholder="ABP&#10;IPX&#10;SSIS"></textarea><button class="full" type="submit">Import kode</button></form>
</section><section class="card">
<div class="stats"><span class="count"><?= $total?></span><span class="muted">total kode tersimpan</span></div>
<div class="tools"><form method="get" style="display:flex;gap:8px;flex:1"><input name="q" placeholder="Cari kode..." value="<?= h($q)?>"><button type="submit">Cari</button><?php if ($q) { ?><a class="btn gray" href="admin.php">Reset</a><?php } ?></form><a class="btn gray" href="index.php" target="_blank">Lihat JSON</a></div>
<div class="table-wrap"><table><thead><tr><th>Kode</th><th>Ditambahkan</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $row) { ?><tr><td class="code"><?= h($row['code'])?></td><td class="muted"><?= h((string) $row['created_at'])?></td><td><div class="actions"><a class="btn gray small" href="?edit=<?= (int) $row['id']?>">Edit</a><form method="post" onsubmit="return confirm('Hapus kode <?= h($row['code'])?>?')"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id']?>"><button class="red small" type="submit">Hapus</button></form></div></td></tr>
<?php } ?><?php if (! $rows) { ?><tr><td colspan="3" class="empty">Belum ada kode ditemukan.</td></tr><?php } ?>
</tbody></table></div><p class="muted" style="margin-bottom:0">Maksimal 1.000 baris ditampilkan per pencarian.</p>
</section></div></main></body></html>
