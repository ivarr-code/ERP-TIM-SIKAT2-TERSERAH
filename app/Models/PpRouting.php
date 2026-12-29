<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpRouting extends Model
{
    protected $fillable = [
        'finished_material_id',
        'step_order',
        'work_center_id',
        'operation_name',
        'hours_per_unit',
        'labor_cost_per_unit',
    ];

    protected $casts = [
        'step_order' => 'integer',
        'hours_per_unit' => 'float',
        'labor_cost_per_unit' => 'float',
    ];

    public function finishedMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'finished_material_id');
    }

    public function workCenter(): BelongsTo
    {
        return $this->belongsTo(PpWorkCenter::class, 'work_center_id');
    }
}
