<?php

namespace App\Http\Controllers;

use App\Models\Actress;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActressController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $actressFilter = trim((string) $request->query('actress', ''));
    
        // Daftar nama actress untuk dropdown searchable.
        $actressNames = Video::query()
            ->whereNotNull('actress')
            ->where('actress', '<>', '')
            ->select('actress')
            ->distinct()
            ->orderBy('actress')
            ->pluck('actress');
    
        // Data tabel diambil langsung dari tabel videos.
        $query = Video::query()
            ->whereNotNull('kode')
            ->where('kode', '<>', '')
            ->whereNotNull('actress')
            ->where('actress', '<>', '');
    
        // Filter nama actress.
        if ($actressFilter !== '') {
            $query->where('actress', $actressFilter);
        }
    
        // Pencarian bebas: kode video atau nama actress.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'LIKE', "%{$search}%")
                  ->orWhere('actress', 'LIKE', "%{$search}%");
            });
        }
    
        // Hilangkan duplikasi kode dan nama actress.
        $videos = $query
            ->select('kode', 'actress')
            ->distinct()
            ->orderBy('actress')
            ->orderBy('kode')
            ->paginate(30)
            ->withQueryString();
    
        return view('admin.actresses', compact(
            'videos',
            'actressNames',
            'search',
            'actressFilter'
        ));
    }

    /**
     * Job scan server tidak digunakan lagi.
     */
    public function scan()
    {
        return redirect()
            ->route('admin.actresses')
            ->with('notice', 'Gunakan Firefox Extension Mine Actress Scanner untuk menjalankan scan.');
    }

    public function clear()
    {
        Actress::query()->delete();

        return back()->with('notice', 'Semua data actress dihapus.');
    }

    /**
     * Mengambil daftar kode video yang belum memiliki data actress.
     */
    public function pending(Request $request)
    {
        $limit = min(max((int) $request->query('limit', 100), 1), 50000);
    
        $items = Video::query()
            ->whereNotNull('kode')
            ->where('kode', '<>', '')
            ->where(function ($query) {
                $query->whereNull('actress')
                    ->orWhere('actress', '');
            })
            ->select('kode')
            ->distinct()
            ->orderBy('kode')
            ->limit($limit)
            ->get()
            ->map(fn ($video) => ['kode' => $video->kode])
            ->values();
    
        return response()->json([
            'success' => true,
            'count' => $items->count(),
            'items' => $items,
        ]);
    }

    /**
     * Menyimpan hasil scan dari Firefox Extension.
     */
    public function result(Request $request)
    {
        $validated = $request->validate([
            'kode_video' => ['required', 'string', 'max:100'],
            'nama_actress' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:found,failed'],
            'error' => ['nullable', 'string', 'max:1000'],
        ]);
    
        $kode = trim($validated['kode_video']);
        $nama = trim((string) ($validated['nama_actress'] ?? ''));
    
        // Pastikan kode video tersedia.
        $videoExists = Video::where('kode', $kode)->exists();
    
        if (! $videoExists) {
            return response()->json([
                'success' => false,
                'message' => 'Kode video tidak ditemukan.',
            ], 404);
        }
    
        // Jika scan gagal, jangan menyimpan apa pun.
        if ($validated['status'] === 'failed' || $nama === '') {
            return response()->json([
                'success' => true,
                'saved' => false,
                'message' => 'Nama actress tidak ditemukan.',
            ]);
        }
    
        return DB::transaction(function () use ($kode, $nama) {
    
            // 1. Simpan nama actress ke tabel videos.
            // Semua video dengan kode yang sama akan diperbarui.
            Video::where('kode', $kode)->update([
                'actress' => $nama,
            ]);
    
            // 2. Tambahkan ke tabel actresses hanya jika
            // kode_video belum pernah terdaftar.
            $actress = Actress::firstOrCreate(
                ['kode_video' => $kode],
                ['nama_actress' => $nama]
            );
    
            return response()->json([
                'success' => true,
                'saved' => true,
                'video_updated' => true,
                'actress_created' => $actress->wasRecentlyCreated,
                'kode_video' => $kode,
                'nama_actress' => $nama,
                'message' => $actress->wasRecentlyCreated
                    ? 'Data video dan actress berhasil disimpan.'
                    : 'Data video diperbarui. Actress sudah terdaftar sebelumnya.',
            ]);
        });
    }

    /**
     * Statistik database.
     */
    public function stats()
    {
        $totalKode = Video::query()
            ->whereNotNull('kode')
            ->where('kode', '<>', '')
            ->distinct()
            ->count('kode');
    
        $remaining = Video::query()
            ->whereNotNull('kode')
            ->where('kode', '<>', '')
            ->where(function ($query) {
                $query->whereNull('actress')
                    ->orWhere('actress', '');
            })
            ->distinct()
            ->count('kode');
    
        return response()->json([
            'success' => true,
            'total_kode' => $totalKode,
            'total_actress' => $totalKode - $remaining,
            'remaining' => $remaining,
        ]);
    }
}
