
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
