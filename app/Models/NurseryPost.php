<?php

namespace App\Models;

use App\Auditing\Auditable;
use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NurseryPost extends Model
{
    use SoftDeletes, TenantScoped, Auditable;

    public const TYPES = [
        'news' => 'pi-megaphone',
        'daily_alert' => 'pi-bell',
        'seasonal_alert' => 'pi-calendar',
        'photo_album' => 'pi-images',
    ];

    public const TONES = [
        'news' => 'blue',
        'daily_alert' => 'amber',
        'seasonal_alert' => 'teal',
        'photo_album' => 'violet',
    ];

    protected $fillable = ['author_id', 'type', 'title', 'body'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(NurseryPostMedia::class);
    }

    public function likers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'nursery_post_likes')->withTimestamps();
    }
}
