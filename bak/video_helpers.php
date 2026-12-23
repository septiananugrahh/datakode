<?php

declare(strict_types=1);

function computeFingerprint(string $name, int $size, float $duration): string
{
    $normalized = mb_strtolower(trim($name));
    $normalized = preg_replace('/\s+/', ' ', $normalized);
    $durationRounded = round($duration, 2);
    $data = $normalized.'|'.$size.'|'.$durationRounded;

    return hash('sha256', $data);
}

function computePathHash(string $diskId, string $path, string $name): string
{
    return hash('sha256', $diskId.'|'.$path.'|'.$name);
}

function normalizeName(string $name): string
{
    $normalized = mb_strtolower(trim($name));

    return preg_replace('/\s+/', ' ', $normalized);
}

function extractVideoCode(string $name): ?string
{
    if (preg_match('/^([A-Z0-9]{2,}(?:-[A-Z0-9]{2,})*-[0-9]+)/i', $name, $m)) {
        return strtoupper($m[1]);
    }

    return null;
}

function thumbnailUrl(string $code): string
{
    return 'https://d.surrit.com/'.strtolower($code).'/cover-n.jpg';
}
