<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VillaPhoto extends Model
{
    protected $fillable = ['villa_id', 'storage_path', 'original_filename', 'content_type', 'size', 'is_deleted'];

    protected $casts = ['is_deleted' => 'boolean'];

    public function villa()
    {
        return $this->belongsTo(Villa::class);
    }

    public function url(): string
    {
        return route('photos.show', $this->id);
    }
}
