<?php

namespace LaravelAccess\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleGrant extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function getTable(): string
    {
        return config('access.tables.role_grants', 'access_role_grants');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(config('access.models.role'), 'role_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(config('access.models.permission'), 'permission_id');
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(config('access.models.action'), 'action_id');
    }
}
