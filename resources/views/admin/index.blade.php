
@extends('layouts.admin')

@section('title', 'Manajemen Datakode')
@section('page-title', 'Manajemen Datakode')
@section('page-description', 'Kelola kode yang digunakan oleh userscript.')

@section('content')

<div class="grid">

    {{-- Form Tambah / Edit --}}
    <section class="card">
        <h2>{{ $editCode ? 'Edit kode' : 'Tambah kode' }}</h2>

        <form method="post" action="{{ $editCode ? route('admin.update') : route('admin.store') }}">
            @csrf

            @if ($editCode)
                <input type="hidden" name="id" value="{{ $editId }}">
            @endif

            <label>Kode</label>

            <input
                type="text"
                name="code"
                required
                maxlength="100"
                placeholder="Contoh: ABP"
                value="{{ old('code', $editCode) }}"
                style="text-transform:uppercase"
            >

            @error('code')
                <div style="color:var(--error-text);font-size:12px;margin-top:4px">
                    {{ $message }}
                </div>
            @enderror

            <button class="full" type="submit">
                {{ $editCode ? 'Simpan perubahan' : 'Tambah kode' }}
            </button>

            @if ($editCode)
                <a
                    class="btn gray full"
                    style="text-align:center;margin-top:8px;display:block"
                    href="{{ route('admin.index') }}"
                >
                    Batal edit
                </a>
            @endif
        </form>

        <hr class="hr-sep">

        {{-- Import Massal --}}
        <h2>Import massal</h2>

        <p class="muted">
            Pisahkan kode dengan baris baru, koma, atau spasi.
        </p>

        <form method="post" action="{{ route('admin.import') }}">
            @csrf

            <textarea
                name="bulk_codes"
                placeholder="ABP&#10;IPX&#10;SSIS"
            ></textarea>

            <button class="full" type="submit">
                Import kode
            </button>
        </form>
    </section>

    {{-- Daftar Kode --}}
    <section class="card">

        <div class="stats">
            <span class="count">{{ $total }}</span>
            <span class="muted">total kode tersimpan</span>
        </div>

        <div class="tools">

            <form
                method="get"
                action="{{ route('admin.index') }}"
                style="display:flex;gap:8px;flex:1"
            >
                <input
                    name="q"
                    placeholder="Cari kode..."
                    value="{{ $query }}"
                    onchange="this.form.submit()"
                >

                <button type="submit" style="display:none"></button>

                @if ($query)
                    <a class="btn gray" href="{{ route('admin.index') }}">
                        Reset
                    </a>
                @endif
            </form>

            <a class="btn gray" href="/api/codes" target="_blank">
                Lihat JSON
            </a>

        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Ditambahkan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($codes as $row)
                        <tr>
                            <td class="code">
                                {{ $row->code }}
                            </td>

                            <td class="muted">
                                {{ $row->created_at->format('Y-m-d H:i') }}
                            </td>

                            <td>
                                <div class="actions">

                                    <a
                                        class="btn gray small"
                                        href="{{ route('admin.index', ['edit' => $row->id]) }}"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="post"
                                        action="{{ route('admin.destroy') }}"
                                        onsubmit="return confirm('Hapus kode {{ $row->code }}?')"
                                    >
                                        @csrf

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="{{ $row->id }}"
                                        >

                                        <button class="red small" type="submit">
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="3" class="empty">
                                Belum ada kode ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="muted" style="margin-bottom:0">
            Maksimal 1.000 baris ditampilkan per pencarian.
        </p>

    </section>

</div>

@endsection

@push('styles')
<style>
    .grid {
        display: grid;
        grid-template-columns: 340px 1fr;
        gap: 18px;
        align-items: start;
    }

    .stats {
        display: flex;
        gap: 8px;
        align-items: center;
        margin-bottom: 15px;
    }

    .count {
        font-size: 22px;
        font-weight: 700;
        color: var(--primary);
    }

    .muted {
        color: var(--text-muted);
    }

    .tools {
        display: flex;
        gap: 8px;
        margin-bottom: 14px;
    }

    .tools input {
        flex: 1;
        min-width: 0;
    }

    .table-wrap {
        overflow: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        text-align: left;
        padding: 11px 9px;
        border-bottom: 1px solid var(--border-row);
        white-space: nowrap;
    }

    th {
        color: var(--text-muted);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    td.code {
        font-weight: 700;
        letter-spacing: .3px;
        color: var(--primary);
    }

    .actions {
        display: flex;
        gap: 6px;
        align-items: center;
    }

    .actions form {
        margin: 0;
    }

    .small {
        padding: 7px 9px;
        font-size: 12px;
    }

    .full {
        width: 100%;
        margin-top: 12px;
    }

    .empty {
        text-align: center;
        padding: 30px;
        color: var(--text-muted);
    }

    @media(max-width:760px) {
        .grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush
