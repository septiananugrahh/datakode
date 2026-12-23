<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    protected $fillable = ['fingerprint', 'name', 'normalized_name', 'extension', 'size', 'duration', 'kode'];

    public function locations()
    {
        return $this->hasMany(VideoLocation::class);
    }
}
