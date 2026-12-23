
@extends('layouts.admin')

@section('title', 'Video Library')
@section('page-title', 'Video Library')
@section('page-description', 'Katalog video dari semua HDD')

@section('content')

{{-- Statistik --}}
<div class="stats-grid">

    <div class="stat-item">
        <div class="stat-num">{{ $stats['total_videos'] }}</div>
        <div class="stat-label">Total Video</div>
    </div>

    <div class="stat-item">
        <div class="stat-num">{{ $stats['total_locations'] }}</div>
        <div class="stat-label">Total Lokasi</div>
    </div>

    <div class="stat-item">
        <div class="stat-num">{{ $stats['total_disks'] }}</div>
        <div class="stat-label">Total HDD</div>
    </div>

    <div class="stat-item">
        <div class="stat-num">{{ $stats['total_scans'] }}</div>
        <div class="stat-label">Total Scan</div>
    </div>

    <div class="stat-item">
        <div class="stat-num">
            {{ number_format($stats['total_size'] / 1024 / 1024 / 1024, 2) }} GB
        </div>
        <div class="stat-label">Total Ukuran</div>
    </div>

</div>

{{-- Import JSON --}}
<div class="card">

    <h2>Import JSON HDD</h2>

    <p>Unggah file JSON hasil pemindaian HDD.</p>

    <form
        method="post"
        action="{{ route('admin.videos.import') }}"
        enctype="multipart/form-data"
    >
        @csrf

        <div class="form-group">
            <label class="form-label">File JSON</label>

            <input
                type="file"
                name="json_file"
                accept=".json,application/json"
                required
            >
        </div>

        <button type="submit" class="btn">
            Proses Import
        </button>
    </form>

</div>

{{-- Pemeliharaan --}}
<div class="card">

    <h2>Pemeliharaan</h2>

    <p>Perbaharui kode video yang belum terdeteksi.</p>

    <form method="post" action="/admin/videos/reindex">
        @csrf

        <button type="submit" class="btn gray">
            Re-index Kode Video
        </button>
    </form>

</div>

{{-- Daftar Video --}}
<div class="card">

    <h2>Daftar Video</h2>

    {{-- Filter --}}
    <div class="filters">

        <form
            method="get"
            action="{{ route('admin.videos') }}"
            class="filter-form"
        >

            <input
                name="q"
                placeholder="Cari video..."
                value="{{ $search }}"
            >

            <select name="hdd">
                <option value="">Semua HDD</option>

                @foreach ($disks as $d)
                    <option
                        value="{{ $d->disk_key }}"
                        {{ $hddFilter === $d->disk_key ? 'selected' : '' }}
                    >
                        {{ $d->disk_name }}
                    </option>
                @endforeach
            </select>

            <select name="ext">
                <option value="">Semua Ekstensi</option>

                @foreach ($extensions as $e)
                    <option
                        value="{{ $e }}"
                        {{ $extFilter === $e ? 'selected' : '' }}
                    >
                        {{ $e }}
                    </option>
                @endforeach
            </select>

            <select name="sort">
                <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>
                    Sort: Nama
                </option>

                <option value="size" {{ $sort === 'size' ? 'selected' : '' }}>
                    Sort: Ukuran
                </option>

                <option value="duration" {{ $sort === 'duration' ? 'selected' : '' }}>
                    Sort: Durasi
                </option>

                <option value="modified" {{ $sort === 'modified' ? 'selected' : '' }}>
                    Sort: Tanggal
                </option>
            </select>

            <select name="dir">
                <option value="asc" {{ $dir === 'asc' ? 'selected' : '' }}>
                    ↑ Asc
                </option>

                <option value="desc" {{ $dir === 'desc' ? 'selected' : '' }}>
                    ↓ Desc
                </option>
            </select>

            <button type="submit" class="btn">
                Cari
            </button>

            @if ($search || $hddFilter || $extFilter)
                <a class="btn gray" href="{{ route('admin.videos') }}">
                    Reset
                </a>
            @endif

        </form>

    </div>

    {{-- Video Grid --}}
    <div class="video-grid">

        @forelse ($videos as $v)

            <?php $k = $v->kode; ?>

            <button
                class="video-card"
                type="button"
                onclick="openModal(
                    {{ $v->id }},
                    {{ Illuminate\Support\Js::from($v->name) }},
                    {{ Illuminate\Support\Js::from($v->kode) }},
                    {{ Illuminate\Support\Js::from($v->extension) }},
                    {{ $v->size }},
                    {{ $v->duration }},
                    this
                )"
                data-locations="{{ htmlspecialchars(json_encode($v->locations->map(fn($loc) => [
                    'path' => $loc->path,
                    'disk_name' => $loc->disk->disk_name,
                    'disk_id' => $loc->disk->disk_id,
                    'modified' => $loc->modified
                ])->toArray()), ENT_QUOTES, 'UTF-8') }}"
            >

                <div class="video-thumb-container">

                    @if ($k)

                        <img
                            class="video-thumb"
                            src="https://d.surrit.com/{{ strtolower($k) }}/cover-n.jpg"
                            alt="{{ $v->name }}"
                            onerror="this.style.opacity='0'"
                        >

                        <div class="video-preview">
                            <video muted autoplay loop>
                                <source
                                    src="https://d.surrit.com/{{ strtolower($k) }}/preview.mp4"
                                    type="video/mp4"
                                >
                            </video>
                        </div>

                    @else

                        <div class="thumb-fallback">🎬</div>

                    @endif

                </div>

                <div class="video-body">

                    <div>
                        <div class="video-code">
                            {{ $k ?: '-' }}
                        </div>

                        <div class="video-name" title="{{ $v->name }}">
                            {{ $v->name }}
                        </div>
                        
                        @if (!empty($v->actress))
                            <div class="video-actress">
                                <span class="video-actress-label">Actress:</span>
                                <span class="video-actress-name">{{ $v->actress }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="video-meta">
                        <span>{{ $v->extension }}</span>
                        <span>{{ number_format($v->size) }} B</span>
                        <span>{{ round((float) $v->duration, 1) }}s</span>
                    </div>

                </div>

            </button>

        @empty

            <div class="empty">
                Belum ada video ditemukan.
            </div>

        @endforelse

    </div>

    {{-- Pagination --}}
    <div class="pagination">

        @if ($page > 1)
            <a href="?page={{ $page-1 }}&q={{ urlencode($search) }}&hdd={{ urlencode($hddFilter) }}&ext={{ urlencode($extFilter) }}&sort={{ $sort }}&dir={{ $dir }}">
                &laquo; Back
            </a>
        @endif

        @php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
        @endphp

        @if ($start > 1)
            <a href="?page=1&q={{ urlencode($search) }}&hdd={{ urlencode($hddFilter) }}&ext={{ urlencode($extFilter) }}&sort={{ $sort }}&dir={{ $dir }}">
                1
            </a>
        @endif

        @if ($start > 2)
            <span>...</span>
        @endif

        @for ($i = $start; $i <= $end; $i++)

            @if ($i == $page)

                <span class="current">{{ $i }}</span>

            @else

                <a href="?page={{ $i }}&q={{ urlencode($search) }}&hdd={{ urlencode($hddFilter) }}&ext={{ urlencode($extFilter) }}&sort={{ $sort }}&dir={{ $dir }}">
                    {{ $i }}
                </a>

            @endif

        @endfor

        @if ($end < $totalPages - 1)
            <span>...</span>
        @endif

        @if ($end < $totalPages)
            <a href="?page={{ $totalPages }}&q={{ urlencode($search) }}&hdd={{ urlencode($hddFilter) }}&ext={{ urlencode($extFilter) }}&sort={{ $sort }}&dir={{ $dir }}">
                {{ $totalPages }}
            </a>
        @endif

        @if ($page < $totalPages)
            <a href="?page={{ $page+1 }}&q={{ urlencode($search) }}&hdd={{ urlencode($hddFilter) }}&ext={{ urlencode($extFilter) }}&sort={{ $sort }}&dir={{ $dir }}">
                Next &raquo;
            </a>
        @endif

    </div>

</div>

{{-- Modal Detail Video --}}
<div id="videoModal" class="modal-overlay">

    <div class="modal">

        <button class="modal-close" type="button" onclick="closeModal()">
            &times;
        </button>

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

@endsection

@push('styles')
<style>
    /* Filters */

    .filters {
        display: flex;
        gap: 12px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        align-items: center;
    }

    .filters input,
    .filters select {
        padding: 11px;
        border: 1px solid var(--border-input);
        border-radius: var(--radius-control);
        background: #fff;
        color: var(--text-primary);
        font-size: 14px;
        transition: border 150ms ease;
    }

    .filters input:focus,
    .filters select:focus {
        outline: 0;
        border-color: var(--primary);
    }

    .filters input::placeholder {
        color: var(--text-muted);
    }

    .filters input,
    .filters select {
        flex: 1;
        min-width: 120px;
    }

    .filter-form {
        display: flex;
        gap: 10px;
        flex: 1;
        flex-wrap: wrap;
    }

    .form-group {
        margin: 15px 0;
    }

    .form-label {
        display: block;
        font-weight: 600;
        margin-bottom: 8px;
    }

    input[type="file"] {
        padding: 11px;
        border: 1px solid var(--border-input);
        border-radius: var(--radius-control);
        background: #fff;
        color: var(--text-primary);
        font-size: 14px;
        width: 100%;
    }

    /* Video Cards */

    .video-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 18px;
        margin-top: 16px;
        width: 100%;
    }

    .video-card {
        width: 100%;
        min-width: 0;
        background: var(--bg-surface);
        border: 1px solid var(--border-card);
        border-radius: var(--radius-card);
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        box-shadow: var(--shadow-card);
        transition: all 250ms ease;
        cursor: pointer;
        text-decoration: none;
        color: inherit;
        text-align: left;
    }

    .video-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 32px #1720330d;
        border-color: var(--primary);
    }

    .video-thumb-container {
        position: relative;
        width: 100%;
        height: 200px;
        background: linear-gradient(135deg, var(--neutral-btn), var(--bg-surface));
        overflow: hidden;
        border-radius: 8px;
        flex-shrink: 0;
    }

    .video-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: opacity 250ms ease;
    }

    .video-preview {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        transition: opacity 200ms ease;
        background: #000;
    }

    .video-card:hover .video-thumb {
        opacity: 0;
    }

    .video-card:hover .video-preview {
        opacity: 1;
    }

    .video-preview video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .thumb-fallback {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 56px;
        background: linear-gradient(135deg, var(--neutral-btn), var(--bg-surface));
    }

    .video-body {
        padding: 0;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
    }

    .video-code {
        font-size: 11px;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 4px;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .video-name {
        font-size: 13px;
        font-weight: 400;
        color: var(--text-primary);
        margin-bottom: 8px;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .video-actress {
        display: flex;
        align-items: flex-start;
        gap: 5px;
        margin-top: 5px;
        font-size: 12px;
        line-height: 1.4;
        flex-wrap: wrap;
    }
    
    .video-actress-label {
        color: var(--text-muted);
        flex-shrink: 0;
    }
    
    .video-actress-name {
        color: var(--primary);
        font-weight: 600;
    }

    .video-meta {
        font-size: 11px;
        color: var(--text-muted);
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        padding-top: 12px;
        border-top: 1px solid var(--border-row);
    }

    .video-meta span {
        display: flex;
        align-items: center;
    }

    /* Pagination */

    .pagination {
        display: flex;
        gap: 8px;
        margin-top: 20px;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
    }

    .pagination a,
    .pagination span {
        display: inline-block;
        padding: 8px 12px;
        border-radius: var(--radius-item);
        text-decoration: none;
        color: var(--text-muted);
        font-size: 13px;
        transition: all 150ms ease;
        border: 1px solid transparent;
    }

    .pagination a:hover {
        color: var(--primary);
        border-color: var(--primary);
        background: var(--success-bg);
    }

    .pagination .current {
        background: var(--primary);
        color: #fff;
        font-weight: 600;
        border: 1px solid var(--primary);
    }

    /* Modal */

    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 999;
    }

    .modal-overlay.show {
        display: flex;
    }

    .modal {
        position: relative;
        background: var(--bg-surface);
        border-radius: var(--radius-card);
        padding: 24px;
        max-width: 600px;
        width: 90%;
        max-height: 85vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    }

    .modal::-webkit-scrollbar {
        display: none;
    }

    .modal {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    .modal h2 {
        padding-right: 35px;
        overflow-wrap: anywhere;
    }

    .modal-video {
        width: 100%;
        aspect-ratio: 16/9;
        background: #000;
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 16px;
    }

    .modal-video video {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }

    .modal-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    .modal-info-item {
        border-left: 3px solid var(--primary);
        padding-left: 12px;
    }

    .modal-info-label {
        font-size: 12px;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .modal-info-value {
        font-size: 14px;
        color: var(--text-primary);
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .modal-locations {
        border-top: 1px solid var(--border-row);
        padding-top: 16px;
        margin-top: 16px;
    }

    .modal-locations h3 {
        font-size: 14px;
        font-weight: 600;
        margin: 0 0 12px;
    }

    .location-item {
        background: var(--bg-page);
        border-radius: 8px;
        padding: 12px;
        margin-bottom: 8px;
        font-size: 13px;
    }

    .location-item-label {
        color: var(--text-muted);
        margin-bottom: 4px;
    }

    .location-item-value {
        color: var(--text-primary);
        font-weight: 500;
        word-break: break-all;
    }

    .location-disk-id {
        color: var(--primary);
        font-weight: 600;
    }

    .location-path {
        margin-top: 8px;
    }

    .location-meta {
        margin-top: 8px;
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .modal-close {
        position: absolute;
        top: 16px;
        right: 16px;
        width: 32px;
        height: 32px;
        border: 0;
        background: none;
        color: var(--text-muted);
        font-size: 24px;
        cursor: pointer;
        transition: color 150ms;
        padding: 0;
        box-shadow: none;
    }

    .modal-close:hover {
        color: var(--text-primary);
        transform: none;
        box-shadow: none;
    }

    @media(max-width:768px) {
        .video-grid {
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 12px;
        }

        .video-card {
            min-height: 280px;
        }

        .video-thumb-container {
            height: 150px;
        }

        .stats-grid {
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 12px;
        }
    }

    @media(max-width:600px) {
        .modal {
            width: 95%;
            max-height: 90vh;
            padding: 16px;
        }

        .modal-info {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    function openModal(id, name, kode, ext, size, duration, btn) {

        const modal = document.getElementById('videoModal');

        document.getElementById('modalTitle').textContent = name;
        document.getElementById('modalKode').textContent = kode || '-';
        document.getElementById('modalExt').textContent = ext || '-';

        document.getElementById('modalSize').textContent =
            (size / 1024 / 1024).toFixed(2) + ' MB';

        document.getElementById('modalDuration').textContent =
            Number(duration).toFixed(1) + 's';

        const videoPlayer = document.getElementById('modalVideoPlayer');

        videoPlayer.pause();

        if (kode) {
            videoPlayer.src =
                'https://d.surrit.com/' + kode.toLowerCase() + '/preview.mp4';

            videoPlayer.load();

            videoPlayer.play().catch(e => {
                console.log('Autoplay blocked:', e);
            });

        } else {
            videoPlayer.removeAttribute('src');
            videoPlayer.load();
        }

        let locations = [];

        try {
            locations = JSON.parse(
                btn.getAttribute('data-locations') || '[]'
            );
        } catch (e) {
            console.error('Failed to parse locations:', e);
        }

        let locHTML =
            '<h3>Lokasi Penyimpanan (' + (locations.length || 0) + ')</h3>';

        if (locations && locations.length > 0) {

            locations.forEach((loc, idx) => {

                const sizeGB =
                    (size / 1024 / 1024 / 1024).toFixed(2);

                locHTML +=
                    '<div class="location-item">' +

                        '<div class="location-item-label">' +
                            '<strong>#' + (idx + 1) + '</strong> ' +
                            'HDD: ' + escapeHTML(loc.disk_name || 'Unknown') +
                            ' <span class="location-disk-id">[' +
                            escapeHTML(loc.disk_id || '-') +
                            ']</span>' +
                        '</div>' +

                        '<div class="location-item-value location-path">' +
                            '📂 ' + escapeHTML(loc.path || '-') +
                        '</div>' +

                        '<div class="location-item-label location-meta">' +
                            '<span class="location-size">📁 ' +
                                sizeGB + ' GB' +
                            '</span>' +

                            '<span class="location-modified">🕒 ' +
                                escapeHTML(loc.modified || '-') +
                            '</span>' +
                        '</div>' +

                    '</div>';
            });

        } else {

            locHTML +=
                '<div class="location-item">' +
                    'Tidak ada lokasi penyimpanan' +
                '</div>';

        }

        document.getElementById('modalLocations').innerHTML = locHTML;

        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function escapeHTML(value) {
        return String(value).replace(/[&<>"']/g, function(char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function closeModal() {

        const modal = document.getElementById('videoModal');
        const videoPlayer = document.getElementById('modalVideoPlayer');

        modal.classList.remove('show');

        videoPlayer.pause();
        videoPlayer.removeAttribute('src');
        videoPlayer.load();

        document.body.style.overflow = '';
    }

    document.getElementById('videoModal').addEventListener('click', function(e) {

        if (e.target === this) {
            closeModal();
        }

    });

    document.addEventListener('keydown', function(e) {

        if (e.key === 'Escape') {
            closeModal();
        }

    });
</script>
@endpush
