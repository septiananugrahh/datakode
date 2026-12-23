<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoScan extends Model
{
    public $timestamps = false;

    protected $fillable = ['disk_id', 'scan_date', 'total_files', 'errors', 'source_directory'];

    public function disk()
    {
        return $this->belongsTo(Disk::class);
    }

    public function locationsFirstSeen()
    {
        return $this->hasMany(VideoLocation::class, 'first_seen_scan_id');
    }

    public function locationsLastSeen()
    {
        return $this->hasMany(VideoLocation::class, 'last_seen_scan_id');
    }
}
