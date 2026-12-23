
@extends('layouts.admin')

@section('title', 'Actress')
@section('page-title', 'Data Actress')
@section('page-description', 'Manajemen data actress')

@section('content')

    <div class="card">
        <h2>Data Actress</h2>

        <p>{{ \App\Models\Actress::count() }} actress tercatat.</p>

        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:15px;">

            <form method="post" action="{{ route('admin.actresses.scan') }}">
                @csrf
                <button type="submit" class="btn">
                    Scan Actress
                </button>
            </form>

            <form method="post"
                  action="{{ route('admin.actresses.clear') }}"
                  onsubmit="return confirm('Hapus semua data actress?')">
                @csrf
                <button type="submit" class="btn gray">
                    Hapus Semua
                </button>
            </form>

        </div>
    </div>

@endsection
