<?php

namespace App\Http\Controllers;

use App\Models\Code;
use App\Models\Disk;
use App\Models\Video;
use App\Models\VideoLocation;
use App\Models\VideoScan;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $hddFilter = (string) $request->input('hdd', '');
        $extFilter = (string) $request->input('ext', '');
        $sort = $request->input('sort', 'name');
        $dir = $request->input('dir', 'asc');
        $page = max(1, (int) $request->input('page', 1));
        $limit = 25;

        $query = Video::query()
            ->withCount('locations')
            ->with(['locations.disk']);

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }
        if ($hddFilter !== '') {
            $query->whereHas('locations.disk', function ($q) use ($hddFilter) {
                $q->where('disk_key', $hddFilter);
            });
        }
        if ($extFilter !== '') {
            $query->where('extension', $extFilter);
        }

        $sortMap = [
            'name' => 'name',
            'size' => 'size',
            'duration' => 'duration',
            'modified' => 'created_at',
        ];
        $sortCol = $sortMap[$sort] ?? 'name';
        $sortDir = strtolower($dir) === 'desc' ? 'desc' : 'asc';

        $query->orderBy($sortCol, $sortDir);

        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $limit));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $limit;
        $videos = $query->skip($offset)->take($limit)->get();

        $stats = [
            'total_videos' => Video::count(),
            'total_locations' => VideoLocation::count(),
            'total_disks' => Disk::count(),
            'total_scans' => VideoScan::count(),
            'total_size' => Video::sum('size'),
        ];

        $disks = Disk::orderBy('disk_name')->get(['disk_key', 'disk_name']);
        $extensions = Video::distinct()->pluck('extension')->filter()->values();

        return view('admin.videos', compact(
            'videos', 'search', 'hddFilter', 'extFilter',
            'sort', 'dir', 'page', 'totalPages', 'limit',
            'total', 'stats', 'disks', 'extensions'
        ));
    }

    public function import(Request $request)
    {
        $request->validate([
            'json_file' => 'required|file|mimes:json|max:102400',
        ]);

        $content = file_get_contents($request->file('json_file')->getRealPath());
        if ($content === false) {
            return back()->with('error', 'Gagal membaca file.');
        }

        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return back()->with('error', 'JSON tidak valid: '.json_last_error_msg());
        }
        if (! isset($data['files']) || ! is_array($data['files']) || ! isset($data['scan_info'])) {
            return back()->with('error', 'Format JSON tidak valid (missing files/scan_info).');
        }

        try {
            DB::transaction(function () use ($data) {
                $this->processImport($data);
            });
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.videos')->with('notice', 'Import selesai. '.session('import_notice', ''));
    }

    private function processImport(array $data): void
    {
        $scanInfo = $data['scan_info'];
        $diskUuid = $scanInfo['disk_uuid'] ?? $scanInfo['disk_id'] ?? '';
        $diskId = $scanInfo['disk_id'] ?? '';
        $diskName = $scanInfo['disk_name'] ?? 'Unknown';
        $sourceDir = $scanInfo['source_directory'] ?? '';
        $scanDateStr = $scanInfo['scan_date'] ?? date('c');
        $scanDate = date('Y-m-d H:i:s', strtotime($scanDateStr));
        $totalFiles = (int) ($scanInfo['total_files'] ?? count($data['files']));
        $errors = $scanInfo['errors'] ?? [];

        if ($diskUuid === '' && $diskId === '') {
            throw new Exception('Missing disk_id/disk_uuid in scan_info');
        }

        $diskKey = hash('sha256', $diskUuid !== '' ? $diskUuid : $diskId);

        // Hapus disk lama dan semua datanya sebelum import ulang
        $existingDisk = Disk::where('disk_key', $diskKey)->first();
        if ($existingDisk) {
            VideoLocation::where('disk_id', $existingDisk->id)->delete();
            VideoScan::where('disk_id', $existingDisk->id)->delete();
            $existingDisk->delete();
        }
        // Hapus video yang tidak punya lokasi
        Video::whereDoesntHave('locations')->delete();

        // Buat disk baru
        $disk = Disk::create([
            'disk_key' => $diskKey,
            'disk_id' => $diskId,
            'disk_uuid' => $diskUuid,
            'disk_name' => $diskName,
            'source_directory' => $sourceDir,
        ]);

        $scan = VideoScan::create([
            'disk_id' => $disk->id,
            'scan_date' => $scanDate,
            'total_files' => $totalFiles,
            'errors' => json_encode($errors, JSON_UNESCAPED_UNICODE),
            'source_directory' => $sourceDir,
        ]);

        $stats = ['processed' => 0, 'videos_new' => 0, 'videos_existing' => 0,
            'locations_new' => 0, 'locations_updated' => 0, 'skipped' => 0];

        foreach ($data['files'] as $fileData) {
            $stats['processed']++;
            $name = (string) ($fileData['name'] ?? '');
            $size = (int) ($fileData['size'] ?? 0);
            $duration = (float) ($fileData['duration'] ?? 0);
            $ext = (string) ($fileData['extension'] ?? '');
            $path = (string) ($fileData['path'] ?? '');
            $modifiedRaw = $fileData['modified'] ?? null;
            $modified = $modifiedRaw !== null ? date('Y-m-d H:i:s', strtotime($modifiedRaw)) : date('Y-m-d H:i:s');
            $sourceDirectory = (string) ($fileData['source_directory'] ?? $sourceDir);

            if ($name === '' || $size <= 0) {
                $stats['skipped']++;

                continue;
            }

            $fingerprint = $this->computeFingerprint($name, $size, $duration);
            $normalizedName = $this->normalizeName($name);
            $pathHash = $this->computePathHash($diskKey, $path, $name);

            $video = Video::where('fingerprint', $fingerprint)->first();
            $kode = $this->resolveKode($name);
            if ($video) {
                $video->update(['kode' => $kode]);
                $stats['videos_existing']++;
            } else {
                $video = Video::create([
                    'fingerprint' => $fingerprint,
                    'name' => $name,
                    'normalized_name' => $normalizedName,
                    'extension' => $ext,
                    'size' => $size,
                    'duration' => $duration,
                    'kode' => $kode,
                ]);
                $stats['videos_new']++;
            }

            $location = VideoLocation::where('video_id', $video->id)
                ->where('disk_id', $disk->id)
                ->where('path_hash', $pathHash)
                ->first();

            if ($location) {
                $location->update([
                    'modified' => $modified,
                    'source_directory' => $sourceDirectory,
                    'last_seen_scan_id' => $scan->id,
                ]);
                $stats['locations_updated']++;
            } else {
                VideoLocation::create([
                    'video_id' => $video->id,
                    'disk_id' => $disk->id,
                    'path' => $path,
                    'path_hash' => $pathHash,
                    'modified' => $modified,
                    'source_directory' => $sourceDirectory,
                    'first_seen_scan_id' => $scan->id,
                    'last_seen_scan_id' => $scan->id,
                ]);
                $stats['locations_new']++;
            }
        }

        session(['import_notice' => sprintf(
            '%d video diproses (%d baru, %d existing). %d lokasi baru, %d diperbarui. %d skipped.',
            $stats['processed'], $stats['videos_new'], $stats['videos_existing'],
            $stats['locations_new'], $stats['locations_updated'], $stats['skipped']
        )]);
    }

    private function computeFingerprint(string $name, int $size, float $duration): string
    {
        $normalized = mb_strtolower(trim($name));
        $normalized = preg_replace('/\s+/', ' ', $normalized);

        return hash('sha256', $normalized.'|'.$size.'|'.round($duration, 2));
    }

    private function computePathHash(string $diskId, string $path, string $name): string
    {
        return hash('sha256', $diskId.'|'.$path.'|'.$name);
    }

    private function normalizeName(string $name): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim($name)));
    }

    private function extractVideoCode(string $name): ?string
    {
        if (preg_match('/([A-Z0-9]{2,}(?:-[A-Z0-9]{2,})*-[0-9]+)/i', $name, $m)) {
            return strtoupper($m[1]);
        }

        return null;
    }

    private function resolveKode(string $name): ?string
    {
        $code = $this->extractVideoCode($name);
        if ($code === null) {
            return null;
        }
        $parts = explode('-', $code);
        for ($i = count($parts) - 1; $i >= 1; $i--) {
            $prefix = strtoupper(implode('-', array_slice($parts, 0, $i)));
            if (Code::where('code', $prefix)->exists()) {
                return $code;
            }
        }

        return null;
    }

    public function reindexKode(Request $request)
    {
        $videos = Video::whereNull('kode')->get();
        $updated = 0;

        foreach ($videos as $video) {
            $kode = $this->resolveKode($video->name);
            if ($kode) {
                $video->update(['kode' => $kode]);
                $updated++;
            }
        }

        return redirect()->route('admin.videos')->with('notice', "Re-index selesai: $updated video berhasil diperbarui.");
    }
}
