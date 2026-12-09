<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    protected $fillable = [
        'user_id', 'client_id', 'package_id', 'title', 'edit_quota',
        'drive_folder_id', 'share_token', 'status', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Buat token acak otomatis untuk link klien
        static::creating(function (Project $project) {
            $project->share_token ??= Str::random(48);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }
    public function selections(): HasMany
    {
        return $this->hasMany(Selection::class);
    }
    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class);
    }       

    public function remainingQuota(): int
    {
        return $this->edit_quota - $this->selections()->count();
    }

    public function isLocked(): bool
    {
        return $this->status !== ProjectStatus::WaitingSelection;
    }
}