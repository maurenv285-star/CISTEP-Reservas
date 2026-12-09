<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResourceImage extends Model
{
    protected $fillable = ['resource_id', 'path', 'original_name', 'mime', 'size', 'is_cover', 'sort'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }

    public function url(): string
    {
        return '/recursos/imagen/' . $this->id;
    }
}
