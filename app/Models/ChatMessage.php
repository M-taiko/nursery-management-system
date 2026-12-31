<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use TenantScoped;

    protected $fillable = ['guardian_id', 'sender_id', 'from_guardian', 'body', 'read_at'];

    protected function casts(): array
    {
        return [
            'from_guardian' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function scopeUnreadBy(Builder $query, bool $guardian): Builder
    {
        return $query->where('from_guardian', ! $guardian)->whereNull('read_at');
    }
}
