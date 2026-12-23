# Design Spec: Manajemen Datakode

## 1. Ringkasan

| Item | Keterangan |
|---|---|
| Nama halaman | Manajemen Datakode |
| Subjudul | Kelola kode yang digunakan oleh userscript. |
| Tipe | Dashboard admin satu halaman (CRUD daftar kode) |
| Bahasa UI | Indonesia (`lang="id"`) |
| Gaya | Light mode, flat, berbasis kartu, aksen biru |
| Styling | CSS inline di dalam halaman, tanpa framework |

**Fungsi utama:** tambah kode, import massal, cari, edit, hapus, dan lihat JSON.

---

## 2. Design Tokens

### 2.1 Warna

| Token | Hex | Pemakaian |
|---|---|---|
| `bg-page` | `#f4f6fa` | Latar halaman, hover menu |
| `bg-surface` | `#ffffff` | Kartu, navigasi |
| `text-primary` | `#182230` | Teks utama |
| `text-muted` | `#667085` | Subjudul, header tabel, tanggal, menu |
| `text-secondary` | `#344054` | Teks tombol abu |
| `primary` | `#2563eb` | Tombol utama, tautan, menu aktif |
| `danger` | `#dc2626` | Tombol hapus, menu keluar |
| `danger-soft` | `#fef2f2` | Hover menu keluar |
| `neutral-btn` | `#e9edf4` | Tombol sekunder |
| `border-card` | `#e5e9f0` | Border kartu dan navigasi |
| `border-input` | `#d0d5dd` | Border input dan textarea |
| `border-row` | `#edf0f4` | Garis tabel dan pemisah `<hr>` |
| `success-bg` / `success-text` | `#ecfdf3` / `#027a48` | Alert sukses |
| `error-bg` / `error-text` | `#fff1f1` / `#b42318` | Alert error |

### 2.2 Tipografi

Font: `Arial, sans-serif`. Ukuran dasar `14px`.

| Elemen | Ukuran | Weight | Catatan |
|---|---|---|---|
| H1 | 25px | bold (default) | margin bawah 6px |
| H2 (judul kartu) | 17px | bold (default) | margin bawah 16px |
| Angka total | 22px | 700 | |
| Body, input, tombol | 14px | 400 / 600 (tombol) | |
| Menu navigasi | 14px | 500 | 13px di mobile |
| Label | 14px | 600 | |
| Header tabel | 12px | bold (default) | uppercase |
| Tombol kecil | 12px | 600 | |
| Sel kode | 14px | 700 | letter-spacing 0.3px |

### 2.3 Spasi

| Konteks | Nilai |
|---|---|
| Lebar maksimum container | 1050px |
| Margin container | 35px auto (mobile: 20px auto) |
| Padding samping container | 18px |
| Padding kartu | 19px |
| Gap grid | 18px |
| Margin bawah header | 22px |
| Margin bawah navigasi | 20px |
| Padding input | 11px |
| Padding tombol | 10px 13px (kecil: 7px 9px) |
| Padding sel tabel | 11px 9px |

### 2.4 Radius dan Shadow

| Elemen | Nilai |
|---|---|
| Kartu, navigasi | 12px |
| Item menu, alert | 8px |
| Tombol, input | 7px |
| Shadow kartu | `0 3px 12px #17203308` |

---

## 3. Layout

### Desktop (lebar > 760px)

```
┌──────────────────────────────────────────────────────┐
│ Manajemen Datakode                                   │
│ Kelola kode yang digunakan oleh userscript.          │
├──────────────────────────────────────────────────────┤
│ [Home] [Video Library] [API]                [Keluar] │
├──────────────────┬───────────────────────────────────┤
│ Tambah kode      │ 242 total kode tersimpan          │
│ [input kode]     │ [Cari kode...........] [JSON]     │
│ [Tambah kode]    │ ───────────────────────────────── │
│ ──────────────── │ KODE   DITAMBAHKAN     AKSI       │
│ Import massal    │ ABC    2026-01-01 10:00 [E] [H]   │
│ [textarea]       │ ...                               │
│ [Import kode]    │ Maksimal 1.000 baris...           │
└──────────────────┴───────────────────────────────────┘
      340px                       1fr
```

Grid: `grid-template-columns: 340px 1fr; align-items: start;`

### Struktur DOM

```
main.wrap
├── header
│   └── div > h1 + .sub
├── nav.admin-nav
└── div.grid
    ├── section.card   (form tambah + import)
    └── section.card   (statistik + pencarian + tabel)
```

---

## 4. Komponen

### 4.1 Navigasi (`.admin-nav`)

Container putih ber-border, flex, gap 8px, padding 8px, bisa wrap.

| Menu | Ikon | Target | Catatan |
|---|---|---|---|
| Home | rumah | `/admin` | status aktif |
| Video Library | kamera video | `/admin/videos` | |
| API | `< >` | `/api/codes` | tab baru |
| Keluar | log-out | `/admin/logout` | merah, rata kanan |

| State | Tampilan |
|---|---|
| Default | teks `#667085` |
| Hover | latar `#f4f6fa`, teks `#182230` |
| Active | latar `#2563eb`, teks putih |
| Logout hover | latar `#fef2f2`, teks tetap merah |

Transisi: `all .15s`.

### 4.2 Tombol

| Varian | Class | Latar | Teks |
|---|---|---|---|
| Primary | `.btn` / `button` | `#2563eb` | putih |
| Sekunder | `.btn.gray` | `#e9edf4` | `#344054` |
| Bahaya | `.red` | `#dc2626` | putih |
| Kecil | `.small` | mengikuti varian | 12px |
| Lebar penuh | `.full` | mengikuti varian | margin atas 12px |

### 4.3 Form Tambah Kode

- `POST /admin/store` dengan CSRF `_token`
- Label: "Kode"
- Input `name="code"`: `required`, `maxlength="100"`, tampil uppercase
- Placeholder: "Contoh: ..."
- Tombol: "Tambah kode" (lebar penuh)

`text-transform: uppercase` hanya mengubah tampilan. Konversi nilai harus dilakukan di server.

### 4.4 Form Import Massal

- `POST /admin/import` dengan CSRF `_token`
- Petunjuk: "Pisahkan kode dengan baris baru, koma, atau spasi."
- Textarea `name="bulk_codes"`: tinggi minimum 115px, resize vertikal
- Tombol: "Import kode" (lebar penuh)

Kedua form dipisahkan `<hr>` setinggi 1px (`#edf0f4`, margin 20px 0).

### 4.5 Statistik (`.stats`)

Angka besar diikuti teks muted "total kode tersimpan". Flex, gap 8px, margin bawah 15px.

### 4.6 Pencarian (`.tools`)

- `GET /admin?q=`
- Input "Cari kode..." mengisi sisa lebar
- Submit otomatis saat `onchange` (Enter atau pindah fokus)
- Tombol submit disembunyikan
- Di sampingnya: "Lihat JSON" (tombol sekunder, tab baru)

### 4.7 Tabel

| Kolom | Isi | Style |
|---|---|---|
| Kode | nama kode | bold, letter-spacing |
| Ditambahkan | `YYYY-MM-DD HH:mm` | muted |
| Aksi | Edit + Hapus | flex, gap 6px |

- `.table-wrap` memakai `overflow: auto` untuk scroll horizontal
- Semua sel `white-space: nowrap`
- Baris dipisah garis bawah 1px
- Footer: "Maksimal 1.000 baris ditampilkan per pencarian."
- Urutan pada tampilan contoh: alfabetis berdasarkan kode

### 4.8 Aksi Baris

| Aksi | Implementasi |
|---|---|
| Edit | tautan `GET /admin?edit={id}` |
| Hapus | `POST /admin/delete` (`_token`, `id`) dengan `confirm("Hapus kode {KODE}?")` |

### 4.9 Alert (`.alert`)

Padding 11px 13px, radius 8px, margin bawah 15px. Varian default sukses, varian `.err` error. Posisi dan isi pesan belum terlihat di data.

### 4.10 Empty State (`.empty`)

Teks tengah, muted, padding 30px. Isi teksnya belum terlihat di data.

---

## 5. Alur Interaksi

| Aksi pengguna | Hasil yang terlihat dari markup |
|---|---|
| Isi kode lalu klik "Tambah kode" | submit ke `/admin/store` |
| Tempel daftar lalu klik "Import kode" | submit ke `/admin/import` |
| Ketik pencarian lalu Enter | muat ulang dengan `?q=` |
| Klik "Edit" | muat ulang dengan `?edit={id}` |
| Klik "Hapus" | dialog konfirmasi, lalu submit |

---

## 6. Responsif

### ≤ 760px
- Grid menjadi 1 kolom (form di atas, tabel di bawah)
- Margin container 20px auto
- Header `align-items: flex-start`
- `.tools` boleh wrap

### ≤ 640px
- Navigasi: gap 4px, padding 6px
- Item menu: padding 8px 10px, font 13px, gap 6px
- Label menu disembunyikan (hanya ikon)
- Menu "Keluar" tidak lagi didorong ke kanan

---

## 7. Ikon

SVG inline gaya outline (mirip Feather Icons): 18×18, `viewBox="0 0 24 24"`, `stroke="currentColor"`, `stroke-width="2"`, `fill="none"`, `flex-shrink: 0`.

---

## 8. Rekomendasi (belum ada di tampilan saat ini)

1. **Focus state:** tambahkan `:focus-visible` untuk tombol, input, dan menu.
2. **Hover tombol dan baris tabel:** belum didefinisikan.
3. **Label pencarian:** tambahkan `aria-label`.
4. **Ikon di mobile:** `display:none` pada label menghilangkan nama aksesibel, tambahkan `aria-label` di tautan.
5. **Daftar panjang:** pertimbangkan pagination atau header tabel sticky.
6. **CSS:** pindahkan ke file terpisah dan gunakan CSS variables.

```css
:root{
  --bg-page:#f4f6fa; --bg-surface:#fff;
  --text:#182230; --text-muted:#667085;
  --primary:#2563eb; --danger:#dc2626; --neutral:#e9edf4;
  --border:#e5e9f0; --border-input:#d0d5dd; --border-row:#edf0f4;
  --radius-card:12px; --radius-item:8px; --radius-control:7px;
  --shadow-card:0 3px 12px #17203308;
}
```

---

## 9. Belum Terdokumentasi

Bagian berikut tidak ada di HTML sumber:

- Tampilan mode edit (`?edit={id}`)
- Alert sukses/error saat muncul
- Empty state (data kosong / pencarian tidak ketemu)
- Halaman Video Library
- Halaman login
- Format respons `/api/codes`
- Aturan validasi server (duplikat, karakter yang diizinkan)
