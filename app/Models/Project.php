<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $table = 'projects';

    protected $fillable = [
        'user_id',
        'title',
        'category',
        'description',
        'live_url',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(ProjectTag::class, 'project_id');
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_likes', 'project_id', 'user_id')
            ->withPivot('created_at');
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_favorites', 'project_id', 'user_id')
            ->withPivot('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProjectComment::class, 'project_id');
    }
}
