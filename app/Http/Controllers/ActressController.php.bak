<?php

namespace App\Http\Controllers;

use App\Models\Actress;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActressController extends Controller
{
    public function index()
    {
        $actresses = Actress::orderBy('nama_actress')->get();

        return view('admin.actresses', compact('actresses'));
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
        $limit = min(max((int) $request->query('limit', 100), 1), 500);

        $items = Video::query()
            ->whereNotNull('kode')
            ->where('kode', '<>', '')
            ->whereNotIn('kode', function ($query) {
                $query->select('kode_video')
                    ->from('actresses');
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

        // Pastikan kode memang ada di katalog video.
        $exists = Video::where('kode', $kode)->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Kode video tidak ditemukan.',
            ], 404);
        }

        if ($validated['status'] === 'failed' || $nama === '') {
            return response()->json([
                'success' => true,
                'saved' => false,
                'message' => 'Tidak ada nama actress yang ditemukan.',
            ]);
        }

        Actress::updateOrCreate(
            ['kode_video' => $kode],
            ['nama_actress' => $nama]
        );

        return response()->json([
            'success' => true,
            'saved' => true,
            'kode_video' => $kode,
            'nama_actress' => $nama,
        ]);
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

        $totalActress = Actress::count();

        return response()->json([
            'success' => true,
            'total_kode' => $totalKode,
            'total_actress' => $totalActress,
            'remaining' => max(0, $totalKode - $totalActress),
        ]);
    }
}
