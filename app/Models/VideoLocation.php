<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoLocation extends Model
{
    protected $fillable = ['video_id', 'disk_id', 'path', 'path_hash', 'modified', 'source_directory', 'first_seen_scan_id', 'last_seen_scan_id'];

    public function video()
    {
        return $this->belongsTo(Video::class);
    }

    public function disk()
    {
        return $this->belongsTo(Disk::class);
    }

    public function firstScan()
    {
        return $this->belongsTo(VideoScan::class, 'first_seen_scan_id');
    }

    public function lastScan()
    {
        return $this->belongsTo(VideoScan::class, 'last_seen_scan_id');
    }
}
