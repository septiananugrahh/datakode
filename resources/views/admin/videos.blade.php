<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Video Library - Datakode</title>
<link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Fira+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg-page:#f4f6fa;--bg-surface:#ffffff;--text-primary:#182230;--text-muted:#667085;--text-secondary:#344054;--primary:#2563eb;--danger:#dc2626;--danger-soft:#fef2f2;--neutral-btn:#e9edf4;--border-card:#e5e9f0;--border-input:#d0d5dd;--border-row:#edf0f4;--success-bg:#ecfdf3;--success-text:#027a48;--error-bg:#fff1f1;--error-text:#b42318;--radius-card:12px;--radius-item:8px;--radius-control:7px;--shadow-card:0 3px 12px #17203308;}
*{-webkit-box-sizing:border-box;box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-page);color:var(--text-primary);font:400 14px Arial,sans-serif;min-height:100vh}
.wrap{max-width:1050px;margin:35px auto;padding:0 18px}
header{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:22px;flex-wrap:wrap}
h1{font-size:25px;font-weight:bold;margin-bottom:6px}
.sub{font-size:14px;color:var(--text-muted)}
a{color:var(--primary);text-decoration:none;transition:color 150ms ease}a:hover{color:var(--primary);text-decoration:underline}
.btn,button{display:inline-block;padding:10px 13px;border:0;border-radius:var(--radius-control);background:var(--primary);color:#fff;font-weight:600;cursor:pointer;font-size:14px;font-family:Arial,sans-serif;transition:all 150ms ease}
.btn:hover,button:hover{transform:translateY(-1px);box-shadow:0 2px 6px rgba(23,32,51,0.1)}
.btn:active,button:active{transform:translateY(0)}
.btn.gray{background:var(--neutral-btn);color:var(--text-secondary)}
.btn.gray:hover{background:#e9edf4}
.btn.red{background:var(--danger);color:#fff}
.btn.red:hover{box-shadow:0 2px 6px rgba(220,38,38,0.3)}
.card{background:var(--bg-surface);border:1px solid var(--border-card);border-radius:var(--radius-card);padding:19px;box-shadow:var(--shadow-card);margin-bottom:20px}
.card h2{font-size:17px;font-weight:bold;margin:0 0 16px}
.hr-sep{border:0;border-top:1px solid var(--border-row);margin:20px 0}
.alert{padding:11px 13px;border-radius:var(--radius-item);margin-bottom:15px;font-size:14px;border:1px solid;}
.alert.ok{background:var(--success-bg);color:var(--success-text);border-color:var(--success-bg);}
.alert.err{background:var(--error-bg);color:var(--error-text);border-color:var(--error-bg);}
.filters{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;}
.filters input,.filters select{padding:11px;border:1px solid var(--border-input);border-radius:var(--radius-control);background:#fff;color:var(--text-primary);font-size:14px;transition:border 150ms ease;}
.filters input:focus,.filters select:focus{outline:0;border-color:var(--primary);}
.filters input::placeholder{color:var(--text-muted)}
.filters input, .filters select { flex:1; min-width:120px; }
.filter-form{display:flex;gap:10px;flex:1;flex-wrap:wrap;}
.modal-video{width:100%;aspect-ratio:16/9;background:#000;border-radius:8px;overflow:hidden;margin-bottom:16px;}
.modal-video video{width:100%;height:100%;object-fit:contain;display:block;}
.form-group{margin:15px 0;}
.form-label{display:block;font-weight:600;margin-bottom:8px}
input[type="text"], input[type="password"], input[name="q"], input[name="code"], input[type="file"]{padding:11px;border:1px solid var(--border-input);border-radius:var(--radius-control);background:#fff;color:var(--text-primary);font-size:14px;}
input:focus{outline:0;border-color:var(--primary);}
.stats{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px;}
.stat-num{font-size:22px;font-weight:700;}
.stat-label{font-size:14px;color:var(--text-muted);}
.empty{text-align:center;padding:30px;color:var(--text-muted);}
/* ---------- Nav (design.md 4.1) ---------- */
.nav{display:flex;gap:8px;padding:8px;border:1px solid var(--border-card);background:var(--bg-surface);border-radius:var(--radius-card);flex-wrap:wrap;align-items:center;margin-bottom:20px;}
.nav a,.nav button{display:flex;align-items:center;gap:8px;padding:10px 13px;border-radius:var(--radius-item);color:var(--text-muted);font-weight:500;font-size:14px;transition:all 150ms ease;cursor:pointer;background:none;border:0;}
.nav a:hover,.nav button:hover{background:var(--bg-page);color:var(--text-primary);}
.nav a.active{background:var(--primary);color:#fff;}
.nav .nav-icon svg{width:18px;height:18px;flex-shrink:0;}
.nav .keluar{margin-left:auto;color:var(--danger);}
.nav .keluar:hover{background:var(--danger-soft);color:var(--danger);}
@media(max-width:640px){.nav .nav-label{display:none;} .nav a,.nav button{padding:8px 10px;font-size:13px;gap:6px;}}
/* ---------- Stats grid ---------- */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:24px;}
.stat-item{background:var(--bg-surface);border:1px solid var(--border-card);border-radius:var(--radius-card);padding:20px;text-align:center;box-shadow:var(--shadow-card);}
.stat-num{font-size:32px;font-weight:700;color:var(--primary);margin-bottom:8px;}
.stat-label{font-size:12px;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;}
/* ---------- Video cards (redesigned: hover preview) ---------- */
.video-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px;margin-top:16px;width:100%;}
.video-card{background:var(--bg-surface);border:1px solid var(--border-card);border-radius:var(--radius-card);padding:12px;display:flex;flex-direction:column;gap:10px;box-shadow:var(--shadow-card);transition:all 250ms ease;cursor:pointer;text-decoration:none;color:inherit;}
.video-card:hover{transform:translateY(-4px);box-shadow:0 8px 32px #1720330d;border-color:var(--primary);}
.video-thumb-container{position:relative;width:100%;height:200px;background:linear-gradient(135deg,var(--neutral-btn),var(--bg-surface));overflow:hidden;border-radius:8px;flex-shrink:0;}
.video-thumb{width:100%;height:100%;object-fit:cover;display:block;transition:opacity 250ms ease;}
.video-preview{position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;transition:opacity 200ms ease;background:#000;}
.video-card:hover .video-thumb{opacity:0;}
.video-card:hover .video-preview{opacity:1;}
.video-preview video{width:100%;height:100%;object-fit:cover;}
.thumb-fallback{position:absolute;top:0;left:0;width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:56px;background:linear-gradient(135deg,var(--neutral-btn),var(--bg-surface));}
.video-body{padding:0;flex:1;display:flex;flex-direction:column;justify-content:space-between;gap:8px;}
.video-code{font-size:11px;font-weight:700;color:var(--primary);margin-bottom:4px;letter-spacing:0.3px;text-transform:uppercase;}
.video-name{font-size:13px;font-weight:400;color:var(--text-primary);margin-bottom:8px;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.video-meta{font-size:11px;color:var(--text-muted);display:flex;gap:8px;flex-wrap:wrap;padding-top:12px;border-top:1px solid var(--border-row);}
.video-meta span{display:flex;align-items:center;}
/* ---------- Pagination ---------- */
.pagination{display:flex;gap:8px;margin-top:20px;align-items:center;justify-content:center;flex-wrap:wrap;}
.pagination a,.pagination span{display:inline-block;padding:8px 12px;border-radius:var(--radius-item);text-decoration:none;color:var(--text-muted);font-size:13px;transition:all 150ms ease;border:1px solid transparent;}
.pagination a:hover{color:var(--primary);border-color:var(--primary);background:var(--success-bg);}
.pagination .current{background:var(--primary);color:#fff;font-weight:600;border:1px solid var(--primary);}
@media(max-width:768px){.video-grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px}.video-card{height:280px}.video-thumb-container{height:150px}.stats-grid{grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;}}
/* ---------- Modal ---------- */
.modal-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:999;}
.modal-overlay.show{display:flex;}
.modal{background:var(--bg-surface);border-radius:var(--radius-card);padding:24px;max-width:600px;width:90%;max-height:85vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,0.3);}
.modal::-webkit-scrollbar{display:none;}
.modal{-ms-overflow-style:none;scrollbar-width:none;}
.modal-info{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;}
.modal-info-item{border-left:3px solid var(--primary);padding-left:12px;}
.modal-info-label{font-size:12px;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:4px;}
.modal-info-value{font-size:14px;color:var(--text-primary);font-weight:500;}
.modal-locations{border-top:1px solid var(--border-row);padding-top:16px;margin-top:16px;}
.modal-locations h3{font-size:14px;font-weight:600;margin:0 0 12px;}
.location-item{background:var(--bg-page);border-radius:8px;padding:12px;margin-bottom:8px;font-size:13px;}
.location-item-label{color:var(--text-muted);margin-bottom:4px;}
.location-item-value{color:var(--text-primary);font-weight:500;word-break:break-all;}
.location-disk-id{color:var(--primary);font-weight:600;}
.location-path{margin-top:8px;}
.location-meta{margin-top:8px;display:flex;gap:12px;flex-wrap:wrap;}
.modal-close{position:absolute;top:16px;right:16px;width:32px;height:32px;border:0;background:none;color:var(--text-muted);font-size:24px;cursor:pointer;transition:color 150ms;}
.modal-close:hover{color:var(--text-primary);}
@media(max-width:600px){.modal{width:95%;max-height:90vh;padding:16px;}.modal-info{grid-template-columns:1fr;}}
</style>
</head>
<main class="wrap">
<header>
<div>
<h1>Video Library</h1>
<div class="sub">Katalog video dari semua HDD</div>
</div>
</header>
@include('components.admin-nav')

@if (session('notice'))<div class="alert ok">{{ session('notice') }}</div>@endif
@if (session('error'))<div class="alert err">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

<div class="stats-grid">
<div class="stat-item"><div class="stat-num">{{ $stats['total_videos'] }}</div><div class="stat-label">Total Video</div></div>
<div class="stat-item"><div class="stat-num">{{ $stats['total_locations'] }}</div><div class="stat-label">Total Lokasi</div></div>
<div class="stat-item"><div class="stat-num">{{ $stats['total_disks'] }}</div><div class="stat-label">Total HDD</div></div>
<div class="stat-item"><div class="stat-num">{{ $stats['total_scans'] }}</div><div class="stat-label">Total Scan</div></div>
<div class="stat-item"><div class="stat-num">{{ number_format($stats['total_size'] / 1024 / 1024 / 1024, 2) }} GB</div><div class="stat-label">Total Ukuran</div></div>
</div>

<div class="card">
<h2>Import JSON HDD</h2>
<p>Unggah file JSON hasil pemindaian HDD.</p>
<form method="post" action="{{ route('admin.videos.import') }}" enctype="multipart/form-data">
@csrf
<div class="form-group">
<label class="form-label">File JSON</label>
<input type="file" name="json_file" accept=".json,application/json" required>
</div>
<button type="submit" class="btn">Proses Import</button>
</form>
</div>

<div class="card">
<h2>Pemeliharaan</h2>
<p>Perbaharui kode video yang belum terdeteksi.</p>
<form method="post" action="/admin/videos/reindex">
@csrf
<button type="submit" class="btn gray">Re-index Kode Video</button>
</form>
</div>

<div class="card">
<h2>Daftar Video</h2>
<div class="filters">
<form method="get" action="{{ route('admin.videos') }}" class="filter-form">
<input name="q" placeholder="Cari video..." value="{{ $search }}">
<select name="hdd">
<option value="">Semua HDD</option>
@foreach ($disks as $d)
<option value="{{ $d->disk_key }}" {{ $hddFilter === $d->disk_key ? 'selected' : '' }}>{{ $d->disk_name }}</option>
@endforeach
</select>
<select name="ext">
<option value="">Semua Ekstensi</option>
@foreach ($extensions as $e)
<option value="{{ $e }}" {{ $extFilter === $e ? 'selected' : '' }}>{{ $e }}</option>
@endforeach
</select>
<select name="sort">
<option value="name" {{ $sort === 'name' ? 'selected' : '' }}>Sort: Nama</option>
<option value="size" {{ $sort === 'size' ? 'selected' : '' }}>Sort: Ukuran</option>
<option value="duration" {{ $sort === 'duration' ? 'selected' : '' }}>Sort: Durasi</option>
<option value="modified" {{ $sort === 'modified' ? 'selected' : '' }}>Sort: Tanggal</option>
</select>
<select name="dir">
<option value="asc" {{ $dir === 'asc' ? 'selected' : '' }}>↑ Asc</option>
<option value="desc" {{ $dir === 'desc' ? 'selected' : '' }}>↓ Desc</option>
</select>
<button type="submit" class="btn">Cari</button>
@if ($search || $hddFilter || $extFilter)
<a class="btn gray" href="{{ route('admin.videos') }}">Reset</a>
@endif
</form>
</div>

<div class="video-grid">
@forelse ($videos as $v)
<?php $k = $v->kode; ?>
<button class="video-card" type="button" onclick="openModal({{ $v->id }}, '{{ addslashes($v->name) }}', '{{ $v->kode }}', '{{ $v->extension }}', {{ $v->size }}, {{ $v->duration }}, this)" data-locations="{{ htmlspecialchars(json_encode($v->locations->map(fn($loc) => ['path' => $loc->path, 'disk_name' => $loc->disk->disk_name, 'disk_id' => $loc->disk->disk_id, 'modified' => $loc->modified])->toArray()), ENT_QUOTES, 'UTF-8') }}">
<div class="video-thumb-container">
<?php if ($k): ?>
<img class="video-thumb" src="https://d.surrit.com/{{ strtolower($k) }}/cover-n.jpg" alt="{{ $v->name }}" onerror="this.style.opacity='0'">
<div class="video-preview"><video muted autoplay loop><source src="https://d.surrit.com/{{ strtolower($k) }}/preview.mp4" type="video/mp4"></video></div>
<?php else: ?>
<div class="thumb-fallback">🎬</div>
<?php endif ?>
</div>
<div class="video-body">
<div>
<div class="video-code">{{ $k ?: '-' }}</div>
<div class="video-name" title="{{ $v->name }}">{{ $v->name }}</div>
</div>
<div class="video-meta">
<span>{{ $v->extension }}</span>
<span>{{ number_format($v->size) }} B</span>
<span>{{ round((float) $v->duration, 1) }}s</span>
</div>
</div>
</button>
@empty
<div class="empty">Belum ada video ditemukan.</div>
@endforelse
</div>

<div class="pagination">
@if ($page > 1)
<a href="?page={{ $page-1 }}&q={{ urlencode($search) }}&hdd={{ urlencode($hddFilter) }}&ext={{ urlencode($extFilter) }}&sort={{ $sort }}&dir={{ $dir }}">&laquo; Back</a>
@endif
<?php
$start = max(1, $page - 2);
$end = min($totalPages, $page + 2);
if ($start > 1) echo '<a href="?page=1&q='.urlencode($search).'&hdd='.urlencode($hddFilter).'&ext='.urlencode($extFilter).'&sort='.$sort.'&dir='.$dir.'">1</a>';
if ($start > 2) echo '<span>...</span>';
for ($i = $start; $i <= $end; $i++) {
  if ($i == $page) {
  echo '<span class="current">'.$i.'</span>';
  } else {
  echo '<a href="?page='.$i.'&q='.urlencode($search).'&hdd='.urlencode($hddFilter).'&ext='.urlencode($extFilter).'&sort='.$sort.'&dir='.$dir.'">'.$i.'</a>';
  }
}
if ($end < $totalPages - 1) echo '<span>...</span>';
if ($end < $totalPages) echo '<a href="?page='.$totalPages.'&q='.urlencode($search).'&hdd='.urlencode($hddFilter).'&ext='.urlencode($extFilter).'&sort='.$sort.'&dir='.$dir.'">'.$totalPages.'</a>';
?>
@if ($page < $totalPages)
<a href="?page={{ $page+1 }}&q={{ urlencode($search) }}&hdd={{ urlencode($hddFilter) }}&ext={{ urlencode($extFilter) }}&sort={{ $sort }}&dir={{ $dir }}">Next &raquo;</a>
@endif
</div>
</div>
<!-- Modal Detail Video -->
<div id="videoModal" class="modal-overlay">
<div class="modal">
<button class="modal-close" onclick="closeModal()">&times;</button>
<h2 id="modalTitle"></h2>
<div class="modal-video">
<video id="modalVideoPlayer" muted autoplay loop controls></video>
</div>
<div class="modal-info">
<div class="modal-info-item">
<div class="modal-info-label">Kode</div>
<div class="modal-info-value" id="modalKode">-</div>
</div>
<div class="modal-info-item">
<div class="modal-info-label">Ekstensi</div>
<div class="modal-info-value" id="modalExt">-</div>
</div>
<div class="modal-info-item">
<div class="modal-info-label">Ukuran</div>
<div class="modal-info-value" id="modalSize">-</div>
</div>
<div class="modal-info-item">
<div class="modal-info-label">Durasi</div>
<div class="modal-info-value" id="modalDuration">-</div>
</div>
</div>
<div class="modal-locations" id="modalLocations"></div>
</div>
</div>
<script>
function openModal(id, name, kode, ext, size, duration, btn) {
  const modal = document.getElementById('videoModal');
  document.getElementById('modalTitle').textContent = name;
  document.getElementById('modalKode').textContent = kode || '-';
  document.getElementById('modalExt').textContent = ext || '-';
  document.getElementById('modalSize').textContent = (size / 1024 / 1024).toFixed(2) + ' MB';
  document.getElementById('modalDuration').textContent = duration.toFixed(1) + 's';
  const videoPlayer = document.getElementById('modalVideoPlayer');
  if (kode) {
    videoPlayer.src = 'https://d.surrit.com/' + kode.toLowerCase() + '/preview.mp4';
    videoPlayer.load();
    videoPlayer.play().catch(e => console.log('Autoplay blocked:', e));
  } else {
    videoPlayer.src = '';
  }
  let locations = [];
  try {
    locations = JSON.parse(btn.getAttribute('data-locations') || '[]');
  } catch (e) {
    console.error('Failed to parse locations:', e);
  }
  let locHTML = '<h3>Lokasi Penyimpanan (' + (locations.length || 0) + ')</h3>';
  if (locations && locations.length > 0) {
    locations.forEach((loc, idx) => {
      const sizeGB = (size / 1024 / 1024 / 1024).toFixed(2);
      locHTML += '<div class="location-item">' +
        '<div class="location-item-label"><strong>#' + (idx + 1) + '</strong> HDD: ' + (loc.disk_name || 'Unknown') + ' <span class="location-disk-id">[' + (loc.disk_id || '-') + ']</span></div>' +
        '<div class="location-item-value location-path">📂 ' + (loc.path || '-') + '</div>' +
        '<div class="location-item-label location-meta">' +
        '<span class="location-size">📁 ' + sizeGB + ' GB</span>' +
        '<span class="location-modified">🕒 ' + (loc.modified || '-') + '</span>' +
        '</div>' +
        '</div>';
    });
  } else {
    locHTML += '<div class="location-item">Tidak ada lokasi penyimpanan</div>';
  }
  document.getElementById('modalLocations').innerHTML = locHTML;
  modal.classList.add('show');
  document.body.style.overflow = 'hidden';
}
function closeModal() {
  document.getElementById('videoModal').classList.remove('show');
  document.body.style.overflow = '';
}
document.getElementById('videoModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>
</html>
