<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResourceBlock extends Model
{
    protected $fillable = ['resource_id', 'block_date', 'start_time', 'end_time', 'type', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['block_date' => 'date:Y-m-d'];
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
