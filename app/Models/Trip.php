<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'bus_route_id',
        'trip_date',
        'direction',
        'status',
        'started_at',
        'ended_at',
        'supervisor_id',
        'notes',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'trip_date' => 'date',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function busRoute(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class)->withTrashed();
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(TripPassenger::class);
    }
}
