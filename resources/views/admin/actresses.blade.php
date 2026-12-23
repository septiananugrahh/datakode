<div class="card">
<h2>Data Actress</h2>
<p>{{ \App\Models\Actress::count() }} actress tercatat.</p>
<form method="post" action="{{ route('admin.actresses.scan') }}">
@csrf
<button type="submit" class="btn">Scan Actress</button>
</form>
<form method="post" action="{{ route('admin.actresses.clear') }}">
@csrf
<button type="submit" class="btn gray" onclick="return confirm('Hapus semua data actress?')">Hapus Semua</button>
</form>
</div>