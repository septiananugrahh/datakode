<?php

namespace App\Jobs;

use App\Models\Actress;
use App\Models\Video;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScanActressJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function handle(): void
    {
        $kodes = Video::whereNotNull('kode')
            ->where('kode', '!=', '')
            ->distinct()
            ->pluck('kode');

        $found = 0;
        $failed = 0;

        foreach ($kodes as $kode) {
            $url = 'https://missav.ws/en/' . $kode;

            $html = $this->fetchPage($url);
            if ($html === null) {
                $failed++;
                continue;
            }

            $actressName = $this->extractActress($html);
            if ($actressName === null) {
                $failed++;
                continue;
            }

            Actress::updateOrCreate(
                ['kode_video' => $kode],
                ['nama_actress' => $actressName]
            );

            $found++;

            // Hindari request terlalu cepat ke web target
            usleep(300000);
        }

        Log::info('Scan actress selesai', [
            'total' => $kodes->count(),
            'found' => $found,
            'failed' => $failed,
        ]);
    }

    private function fetchPage(string $url): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120 Safari/537.36',
        ]);

        $html = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($html === false || $httpCode !== 200 || trim($html) === '') {
            Log::warning('Gagal fetch missav', [
                'url' => $url,
                'http' => $httpCode,
                'error' => $error,
            ]);

            return null;
        }

        return $html;
    }

    private function extractActress(string $html): ?string
    {
        // Ambil dari div.text-secondary -> span.Actress -> a
        $pattern = '/<div[^>]*class="[^"]*text-secondary[^"]*"[^>]*>\s*<span[^>]*>Actress:<\/span>\s*<a[^>]*>([^<]+)<\/a>\s*<\/div>/i';

        if (preg_match($pattern, $html, $m)) {
            return trim($m[1]);
        }

        return null;
    }
}
