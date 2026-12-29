<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpWorkCenter extends Model
{
    protected $fillable = [
        'code',
        'name',
        'weekly_capacity_hours',
        'hourly_rate',
        'lead_time_days',
        'is_active',
    ];

    protected $casts = [
        'weekly_capacity_hours' => 'float',
        'hourly_rate' => 'float',
        'lead_time_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function dailyCapacityHours(): float
    {
        return round($this->weekly_capacity_hours / 5, 2);
    }

    public function routings(): HasMany
    {
        return $this->hasMany(PpRouting::class, 'work_center_id');
    }
}
