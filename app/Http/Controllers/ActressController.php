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
            ->where('actress', '<>', '-')
            ->select('actress')
            ->distinct()
            ->orderBy('actress')
            ->pluck('actress');
    
        // Data tabel diambil langsung dari tabel videos.
        $query = Video::query()
            ->whereNotNull('kode')
            ->where('kode', '<>', '')
            ->whereNotNull('actress')
            ->where('actress', '<>', '')
            ->where('actress', '<>', '-');
    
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
            
        // Daftar HDD Windows untuk BAT Generator.
        // Tidak bergantung pada filter actress.
        $availableDisks = DB::table('disks')
            ->whereNotNull('source_directory')
            ->where('source_directory', '<>', '')
            ->orderBy('disk_name')
            ->get()
            ->filter(function ($disk) {
                $root = rtrim(trim($disk->source_directory), '\\/');
        
                return preg_match('/^[A-Za-z]:$/', $root) === 1;
            })
            ->values();
    
        return view('admin.actresses', compact(
            'videos',
            'actressNames',
            'search',
            'actressFilter',
            'availableDisks'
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
    
// Scan gagal: tandai '-' hanya pada data yang belum memiliki nama.
if ($validated['status'] === 'failed' || $nama === '' || $nama === '-') {
    $marked = Video::where('kode', $kode)
        ->where(function ($query) {
            $query->whereNull('actress')
                ->orWhere('actress', '');
        })
        ->update(['actress' => '-']);

    return response()->json([
        'success' => true,
        'saved' => false,
        'marked_not_found' => $marked > 0,
        'message' => 'Actress tidak ditemukan. Kode ditandai agar tidak discan ulang.',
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
        $base = Video::query()
            ->whereNotNull('kode')
            ->where('kode', '<>', '');

        $totalKode = (clone $base)->distinct()->count('kode');

        $totalActress = (clone $base)
            ->whereNotNull('actress')
            ->where('actress', '<>', '')
            ->where('actress', '<>', '-')
            ->distinct()
            ->count('kode');

        $remaining = (clone $base)
            ->where(function ($query) {
                $query->whereNull('actress')
                    ->orWhere('actress', '');
            })
            ->distinct()
            ->count('kode');

        $failed = (clone $base)
            ->where('actress', '-')
            ->distinct()
            ->count('kode');

        return response()->json([
            'success' => true,
            'total_kode' => $totalKode,
            'total_actress' => $totalActress,
            'remaining' => $remaining,
            'failed' => $failed,
        ]);
    }

    /**
     * Membuat script BAT untuk memindahkan video.
     *
     * Mode:
     * - all      : semua video yang memiliki actress.
     * - actress  : video dari satu actress.
     *
     * Sumber dan tujuan wajib berada pada HDD yang sama.
     */
    public function batScript(Request $request)
    {
        $validated = $request->validate([
            'disk_id' => ['required', 'integer'],
            'mode' => ['required', 'in:all,actress'],
            'actress' => ['nullable', 'string', 'max:255'],
        ]);
    
        $diskId = (int) $validated['disk_id'];
        $mode = $validated['mode'];
        $actress = trim((string) ($validated['actress'] ?? ''));
    
        if ($mode === 'actress' && $actress === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pilih nama actress terlebih dahulu.',
            ], 422);
        }
    
        $disk = DB::table('disks')
            ->where('id', $diskId)
            ->first();
    
        if (! $disk) {
            return response()->json([
                'success' => false,
                'message' => 'HDD tidak ditemukan.',
            ], 404);
        }
    
        $root = rtrim(trim($disk->source_directory ?? ''), '\\/');
    
        // Hanya drive Windows yang boleh digunakan.
        if (! preg_match('/^[A-Za-z]:$/', $root)) {
            return response()->json([
                'success' => false,
                'message' => 'HDD tidak menggunakan path Windows.',
            ], 422);
        }
    
        /*
         * Pembatas mutlak:
         * Semua data harus berasal dari disk_id yang dipilih.
         */
        $query = DB::table('video_locations as vl')
            ->join('videos as v', 'v.id', '=', 'vl.video_id')
            ->where('vl.disk_id', $diskId)
            ->whereNotNull('v.actress')
            ->whereRaw("TRIM(v.actress) <> ''")
            ->whereRaw("TRIM(v.actress) <> '-'")
            ->whereNotNull('v.name')
            ->where('v.name', '<>', '');
    
        if ($mode === 'actress') {
            $query->where('v.actress', $actress);
        }
    
        $videos = $query
            ->select(
                'vl.path',
                'v.name',
                'v.actress'
            )
            ->distinct()
            ->orderBy('v.actress')
            ->orderBy('v.name')
            ->get();
    
        if ($videos->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada video yang memenuhi pilihan tersebut pada HDD ini.',
            ], 404);
        }
    
        // Escape persen untuk file BAT.
        $batPath = function ($path) {
            return str_replace('%', '%%', $path);
        };
    
        // Membersihkan nama folder actress.
        $cleanFolder = function ($name) {
            $name = preg_replace(
                '/[<>:"\/\\\\|?*\x00-\x1F]/u',
                '_',
                $name
            );
    
            return rtrim(trim($name), ". ");
        };
    
        $items = [];
    
        foreach ($videos as $video) {
            $fileName = trim((string) $video->name, '\\/');
    
            if ($fileName === '' || basename(str_replace('\\', '/', $fileName)) !== str_replace('\\', '/', $fileName)) {
                continue;
            }
    
            $folderName = $cleanFolder($video->actress);
    
            if ($folderName === '') {
                continue;
            }
    
            $relativePath = trim((string) $video->path, '\\/');
    
            // Jika path sudah absolut, pastikan masih pada drive terpilih.
            if (preg_match('/^[A-Za-z]:[\\\\\/]/', $relativePath)) {
                $source = str_replace('/', '\\', $relativePath);
    
                if (strtoupper(substr($source, 0, 2)) !== strtoupper($root)) {
                    continue;
                }
    
                $source = rtrim($source, '\\') . '\\' . $fileName;
            } else {
                $source = $root;
    
                if ($relativePath !== '') {
                    $source .= '\\' . $relativePath;
                }
    
                $source .= '\\' . $fileName;
            }
    
            $source = str_replace('/', '\\', $source);
    
            // Pemeriksaan akhir agar tidak pernah keluar dari HDD terpilih.
            if (strtoupper(substr($source, 0, 2)) !== strtoupper($root)) {
                continue;
            }
    
            $destination = $root
                . '\\actress\\'
                . $folderName
                . '\\'
                . $fileName;
    
            if (strtolower($source) === strtolower($destination)) {
                continue;
            }
    
            $items[] = [
                'source' => $source,
                'destination' => $destination,
                'destination_folder' => $root . '\\actress\\' . $folderName,
            ];
        }
    
        if (empty($items)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada lokasi file yang valid untuk dibuatkan script.',
            ], 404);
        }
    
        $lines = [
            '@echo off',
            'setlocal DisableDelayedExpansion',
            'title Move Actress Videos',
            'echo ==========================================',
            'echo MOVE ACTRESS VIDEOS',
            'echo HDD: ' . $disk->disk_name,
            'echo MODE: ' . ($mode === 'all' ? 'SEMUA VIDEO' : 'PER ACTRESS'),
            'echo TOTAL: ' . count($items),
            'echo ==========================================',
            'echo.',
            'if not exist "' . $root . '\\NUL" (',
            '    echo ERROR: Drive tidak tersedia.',
            '    pause',
            '    exit /b 1',
            ')',
            '',
            'echo Pastikan HDD yang benar sudah terhubung.',
            'echo File yang sudah ada tidak akan ditimpa.',
            'echo.',
            'pause',
            '',
            'set /a MOVED=0',
            'set /a SKIPPED=0',
            'set /a MISSING=0',
            '',
        ];
    
        foreach ($items as $item) {
            $source = $batPath($item['source']);
            $destination = $batPath($item['destination']);
    
            $lines[] = 'if exist "' . $source . '" (';
            $lines[] = '    if exist "' . $destination . '" (';
            $lines[] = '        echo SKIP: File tujuan sudah ada.';
            $lines[] = '        set /a SKIPPED+=1';
            $lines[] = '    ) else (';
            $lines[] = '        if not exist "' . $item['destination_folder'] . '" mkdir "' . $batPath($item['destination_folder']) . '"';
            $lines[] = '        move /Y "' . $source . '" "' . $destination . '" >nul 2>&1';
            $lines[] = '        if errorlevel 1 (';
            $lines[] = '            echo ERROR: Gagal memindahkan file.';
            $lines[] = '            set /a SKIPPED+=1';
            $lines[] = '        ) else (';
            $lines[] = '            echo MOVED: Berhasil.';
            $lines[] = '            set /a MOVED+=1';
            $lines[] = '        )';
            $lines[] = '    )';
            $lines[] = ') else (';
            $lines[] = '    echo MISSING: File sumber tidak ditemukan.';
            $lines[] = '    set /a MISSING+=1';
            $lines[] = ')';
            $lines[] = '';
        }
    
        $lines = array_merge($lines, [
            'echo.',
            'echo ==========================================',
            'echo SELESAI',
            'echo BERHASIL: %MOVED%',
            'echo DILEWATI: %SKIPPED%',
            'echo HILANG: %MISSING%',
            'echo ==========================================',
            'pause',
            'endlocal',
        ]);
    
        return response()->json([
            'success' => true,
            'disk' => $disk->disk_name,
            'mode' => $mode,
            'actress' => $mode === 'actress' ? $actress : null,
            'count' => count($items),
            'script' => implode("\r\n", $lines),
        ]);
    }
}
