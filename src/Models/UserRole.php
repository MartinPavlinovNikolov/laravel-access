<?php

namespace LaravelAccess\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LaravelAccess\Support\TeamKey;

class UserRole extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'team_id' => 'integer',
        ];
    }

    public function getTable(): string
    {
        return config('access.tables.user_roles', 'access_user_roles');
    }

    protected static function booted(): void
    {
        static::saving(function (UserRole $assignment): void {
            $assignment->team_key = TeamKey::from($assignment->team_id);
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(config('access.models.role'), 'role_id');
    }
}
