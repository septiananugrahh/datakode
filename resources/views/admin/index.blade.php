<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manajemen Datakode</title>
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
.btn.red,button.red{background:var(--danger);color:#fff}
.btn.red:hover{box-shadow:0 2px 6px rgba(220,38,38,0.3)}
.card{background:var(--bg-surface);border:1px solid var(--border-card);border-radius:var(--radius-card);padding:19px;box-shadow:var(--shadow-card);margin-bottom:20px}
.card h2{font-size:17px;font-weight:bold;margin:0 0 16px}
.hr-sep{border:0;border-top:1px solid var(--border-row);margin:20px 0}
.alert{padding:11px 13px;border-radius:var(--radius-item);margin-bottom:15px;font-size:14px;border:1px solid;}
.alert.ok{background:var(--success-bg);color:var(--success-text);border-color:var(--success-bg);}
.alert.err{background:var(--error-bg);color:var(--error-text);border-color:var(--error-bg);}
label{display:block;font-weight:600;margin:12px 0 7px}
input,textarea{width:100%;border:1px solid var(--border-input);border-radius:var(--radius-control);padding:11px;font:14px Arial,sans-serif;color:var(--text-primary);background:#fff}
input:focus,textarea:focus{outline:0;border-color:var(--primary);}
textarea{min-height:115px;resize:vertical}
.full{width:100%;margin-top:12px}
.form-group{margin:15px 0;}
.stats{display:flex;gap:8px;align-items:center;margin-bottom:15px}
.count{font-size:22px;font-weight:700;color:var(--primary)}
.muted{color:var(--text-muted)}
.empty{text-align:center;padding:30px;color:var(--text-muted);}
.table-wrap{overflow:auto}
table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:11px 9px;border-bottom:1px solid var(--border-row);white-space:nowrap}
th{color:var(--text-muted);font-size:12px;text-transform:uppercase;letter-spacing:0.5px}
td.code{font-weight:700;letter-spacing:.3px;color:var(--primary)}
.actions{display:flex;gap:6px;align-items:center}
.actions form{margin:0}
.small{padding:7px 9px;font-size:12px}
.tools{display:flex;gap:8px;margin-bottom:14px}
.tools input{flex:1;min-width:0}
.grid{display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start}
@media(max-width:760px){.grid{grid-template-columns:1fr}.wrap{margin:20px auto}}
</style>
</head>
<body><main class="wrap">
<header><div><h1>Manajemen Datakode</h1><div class="sub">Kelola kode yang digunakan oleh userscript.</div></div></header>
@include('components.admin-nav')
@if (session('notice'))<div class="alert ok">{{ session('notice') }}</div>@endif
@if (session('error'))<div class="alert err">{{ session('error') }}</div>@endif
<div class="grid"><section class="card">
<h2>{{ $editCode ? 'Edit kode' : 'Tambah kode' }}</h2>
<form method="post" action="{{ $editCode ? route('admin.update') : route('admin.store') }}">@csrf
@if ($editCode)<input type="hidden" name="id" value="{{ $editId }}">@endif
<label>Kode</label><input name="code" required maxlength="100" placeholder="Contoh: ABP" value="{{ old('code', $editCode) }}" style="text-transform:uppercase">
@error('code')<div style="color:var(--error-text);font-size:12px;margin-top:4px">{{ $message }}</div>@enderror
<button class="full" type="submit">{{ $editCode ? 'Simpan perubahan' : 'Tambah kode' }}</button>
@if ($editCode)<a class="btn gray full" style="text-align:center;margin-top:8px;display:block" href="{{ route('admin.index') }}">Batal edit</a>@endif
</form>
<hr class="hr-sep">
<h2>Import massal</h2><p class="muted">Pisahkan kode dengan baris baru, koma, atau spasi.</p>
<form method="post" action="{{ route('admin.import') }}">@csrf
<textarea name="bulk_codes" placeholder="ABP&#10;IPX&#10;SSIS"></textarea><button class="full" type="submit">Import kode</button></form>
</section><section class="card">
<div class="stats"><span class="count">{{ $total }}</span><span class="muted">total kode tersimpan</span></div>
<div class="tools"><form method="get" action="{{ route('admin.index') }}" style="display:flex;gap:8px;flex:1"><input name="q" placeholder="Cari kode..." value="{{ $query }}" onchange="this.form.submit()"><button type="submit" style="display:none"></button>@if($query)<a class="btn gray" href="{{ route('admin.index') }}">Reset</a>@endif</form><a class="btn gray" href="/api/codes" target="_blank">Lihat JSON</a></div>
<div class="table-wrap"><table><thead><tr><th>Kode</th><th>Ditambahkan</th><th>Aksi</th></tr></thead><tbody>
@forelse ($codes as $row)
<tr><td class="code">{{ $row->code }}</td><td class="muted">{{ $row->created_at->format('Y-m-d H:i') }}</td><td><div class="actions"><a class="btn gray small" href="{{ route('admin.index', ['edit' => $row->id]) }}">Edit</a><form method="post" action="{{ route('admin.destroy') }}" onsubmit="return confirm('Hapus kode {{ $row->code }}?')">@csrf<input type="hidden" name="id" value="{{ $row->id }}"><button class="red small" type="submit">Hapus</button></form></div></td></tr>
@empty
<tr><td colspan="3" class="empty">Belum ada kode ditemukan.</td></tr>
@endforelse
</tbody></table></div><p class="muted" style="margin-bottom:0">Maksimal 1.000 baris ditampilkan per pencarian.</p>
</section></div></main></body></html>
