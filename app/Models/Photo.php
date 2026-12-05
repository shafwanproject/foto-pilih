<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Photo extends Model
{
    protected $fillable = ['project_id', 'drive_file_id', 'file_name'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function selection(): HasOne
    {
        return $this->hasOne(Selection::class);
    }
}