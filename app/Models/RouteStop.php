<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouteStop extends Model
{
    use HasFactory;

    protected $fillable = [
        'bus_route_id',
        'name',
        'area',
        'morning_time',
        'evening_time',
        'stop_order',
    ];

    protected function casts(): array
    {
        return [
            'morning_time' => 'datetime:H:i',
            'evening_time' => 'datetime:H:i',
            'stop_order' => 'integer',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ChildRouteAssignment::class);
    }
}
