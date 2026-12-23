<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disk extends Model
{
    protected $fillable = ['disk_key', 'disk_id', 'disk_uuid', 'disk_name', 'source_directory'];

    public function locations()
    {
        return $this->hasMany(VideoLocation::class);
    }

    public function scans()
    {
        return $this->hasMany(VideoScan::class);
    }
}
