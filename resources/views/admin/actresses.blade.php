
@extends('layouts.admin')

@section('title', 'Actress')
@section('page-title', 'Data Actress')
@section('page-description', 'Manajemen data actress dari koleksi video')

@section('content')

{{-- Scanner --}}
<div class="card">
    <h2>Actress Scanner</h2>

    <p>Scan nama actress dari halaman MissAV.</p>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:15px;">

        <form method="post" action="{{ route('admin.actresses.scan') }}">
            @csrf
            <button type="submit" class="btn">
                Scan Actress
            </button>
        </form>

        <form method="post"
              action="#"
              onsubmit="return confirm('Hapus semua data actress?')">
            @csrf
            <button type="submit" class="btn gray">
                Hapus Semua
            </button>
        </form>

    </div>
</div>

{{-- BAT Generator --}}
<div class="card">
    <h2>BAT Video Organizer</h2>

    <p>
        Buat script untuk memindahkan video berdasarkan actress
        pada HDD yang dipilih.
    </p>

    @if ($availableDisks->isNotEmpty())

        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:15px;">

            <div style="flex:1; min-width:220px;">
                <label for="batDisk">HDD Sumber</label>

                <select id="batDisk"
                        style="width:100%; padding:11px; margin-top:8px;
                               border:1px solid var(--border-input);
                               border-radius:var(--radius-control);">

                    @foreach ($availableDisks as $disk)
                        <option value="{{ $disk->id }}">
                            {{ $disk->disk_name }}
                            ({{ $disk->source_directory }})
                        </option>
                    @endforeach

                </select>
            </div>

            <div style="flex:1; min-width:220px;">
                <label for="batMode">Mode Pemindahan</label>

                <select id="batMode"
                        style="width:100%; padding:11px; margin-top:8px;
                               border:1px solid var(--border-input);
                               border-radius:var(--radius-control);">

                    <option value="all">Semua Video yang Memiliki Actress</option>
                    <option value="actress">Per Actress</option>

                </select>
            </div>

            <div id="batActressWrapper"
                 style="flex:1; min-width:220px; display:none;">

                <label for="batActress">Pilih Actress</label>

                <select id="batActress"
                        style="width:100%; padding:11px; margin-top:8px;
                               border:1px solid var(--border-input);
                               border-radius:var(--radius-control);">

                    @foreach ($actressNames as $name)
                        <option value="{{ $name }}">
                            {{ $name }}
                        </option>
                    @endforeach

                </select>
            </div>

        </div>

        <button type="button"
                class="btn"
                id="generateBat"
                style="margin-top:15px;">
            Buat Script BAT
        </button>

        <div id="batError"
             style="display:none; color:#dc2626; margin-top:15px;"></div>

        <div id="batResult"
             style="display:none; margin-top:20px;">

            <p id="batInfo"></p>

            <textarea id="batScript"
                      readonly
                      rows="20"
                      style="width:100%; padding:12px;
                             font-family:monospace; font-size:12px;
                             border:1px solid var(--border-input);
                             border-radius:8px;"></textarea>

            <button type="button"
                    class="btn"
                    id="copyBat"
                    style="margin-top:10px;">
                Salin Script
            </button>

        </div>

    @else

        <p style="color:var(--text-muted);">
            Tidak ditemukan HDD Windows yang bisa digunakan.
        </p>

    @endif
</div>

{{-- Tabel Actress --}}
<div class="card">

    <h2>Daftar Actress</h2>

    <p>
        Total data:
        <strong>{{ number_format($videos->total()) }}</strong>
    </p>

    {{-- Filter --}}
    <form method="GET"
          action="{{ route('admin.actresses') }}"
          class="actress-filters">

        <input
            type="search"
            name="q"
            value="{{ $search }}"
            placeholder="Cari kode video atau nama actress..."
        >

        <input
            type="search"
            name="actress"
            list="actress-options"
            value="{{ $actressFilter }}"
            placeholder="Pilih / cari nama actress..."
            autocomplete="off"
        >

        <datalist id="actress-options">
            @foreach ($actressNames as $name)
                <option value="{{ $name }}">
            @endforeach
        </datalist>

        <button type="submit" class="btn">
            Cari
        </button>

        @if ($search || $actressFilter)
            <a href="{{ route('admin.actresses') }}" class="btn gray">
                Reset
            </a>
        @endif

    </form>

    {{-- Tabel --}}
    <div class="table-responsive">

        <table class="actress-table">

            <thead>
                <tr>
                    <th style="width:60px;">No.</th>
                    <th>Kode Video</th>
                    <th>Nama Actress</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($videos as $index => $video)

                    <tr>
                        <td>
                            {{ $videos->firstItem() + $index }}
                        </td>

                        <td>
                            <span class="video-code">
                                {{ $video->kode }}
                            </span>
                        </td>

                        <td>
                            <strong>{{ $video->actress }}</strong>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="3" class="empty">
                            Tidak ada data actress ditemukan.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Pagination --}}
    <div class="actress-pagination">
        {{ $videos->links() }}
    </div>

</div>

@endsection

@push('styles')
<style>
    .actress-filters {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin: 20px 0;
    }

    .actress-filters input {
        flex: 1;
        min-width: 200px;
        padding: 11px;
        border: 1px solid var(--border-input);
        border-radius: var(--radius-control);
        background: #fff;
        color: var(--text-primary);
        font-size: 14px;
    }

    .actress-filters input:focus {
        outline: none;
        border-color: var(--primary);
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .actress-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .actress-table th,
    .actress-table td {
        padding: 13px 15px;
        text-align: left;
        border-bottom: 1px solid var(--border-row);
    }

    .actress-table th {
        color: var(--text-muted);
        font-size: 12px;
        text-transform: uppercase;
        font-weight: 700;
        background: var(--bg-page);
    }

    .actress-table tbody tr:hover {
        background: var(--bg-page);
    }

    .actress-table td:first-child {
        color: var(--text-muted);
    }

    .actress-table .video-code {
        font-size: 12px;
        font-weight: 700;
        color: var(--primary);
    }

    .actress-pagination {
        margin-top: 20px;
    }

    .actress-pagination nav {
        display: flex;
        justify-content: center;
    }

    .actress-pagination svg {
        width: 18px;
        height: 18px;
    }

    @media(max-width: 600px) {
        .actress-filters {
            flex-direction: column;
        }

        .actress-filters input {
            width: 100%;
        }

        .actress-table th,
        .actress-table td {
            padding: 10px;
        }
    }
</style>


@endpush


@if ($availableDisks->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', function () {
    const disk = document.getElementById('batDisk');
    const mode = document.getElementById('batMode');
    const actressWrapper = document.getElementById('batActressWrapper');
    const actress = document.getElementById('batActress');

    const generateButton = document.getElementById('generateBat');
    const copyButton = document.getElementById('copyBat');

    const result = document.getElementById('batResult');
    const error = document.getElementById('batError');
    const info = document.getElementById('batInfo');
    const scriptArea = document.getElementById('batScript');

    mode.addEventListener('change', function () {
        actressWrapper.style.display =
            mode.value === 'actress' ? 'block' : 'none';

        result.style.display = 'none';
        error.style.display = 'none';
    });

    generateButton.addEventListener('click', async function () {
        result.style.display = 'none';
        error.style.display = 'none';

        generateButton.disabled = true;
        generateButton.textContent = 'Membuat Script...';

        const params = new URLSearchParams({
            disk_id: disk.value,
            mode: mode.value,
            actress: mode.value === 'actress' ? actress.value : ''
        });

        try {
            const response = await fetch(
                '{{ route("admin.actresses.bat-script") }}?' + params,
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Gagal membuat script.');
            }

            scriptArea.value = data.script;

            info.textContent =
                'HDD: ' + data.disk +
                ' | Mode: ' + (data.mode === 'all' ? 'Semua Video' : 'Per Actress') +
                ' | Total: ' + data.count + ' video' +
                (data.actress ? ' | Actress: ' + data.actress : '');

            result.style.display = 'block';

        } catch (err) {
            error.textContent = err.message;
            error.style.display = 'block';
        } finally {
            generateButton.disabled = false;
            generateButton.textContent = 'Buat Script BAT';
        }
    });

    copyButton.addEventListener('click', async function () {
        try {
            await navigator.clipboard.writeText(scriptArea.value);
            copyButton.textContent = 'Berhasil Disalin';

            setTimeout(function () {
                copyButton.textContent = 'Salin Script';
            }, 2000);
        } catch (err) {
            scriptArea.select();
            document.execCommand('copy');
            copyButton.textContent = 'Script Disalin';
        }
    });
});
</script>
@endif
