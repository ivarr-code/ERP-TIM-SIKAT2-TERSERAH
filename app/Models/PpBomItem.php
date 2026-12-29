<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpBomItem extends Model
{
    protected $fillable = [
        'bom_id',
        'component_material_id',
        'qty_per_unit',
        'uom',
    ];

    protected $casts = [
        'qty_per_unit' => 'float',
    ];

    public function bom(): BelongsTo
    {
        return $this->belongsTo(PpBom::class, 'bom_id');
    }

    public function componentMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'component_material_id');
    }

    public function component(): BelongsTo
    {
        return $this->componentMaterial();
    }

    public function weightGram(): float
    {
        $mat = $this->componentMaterial;
        if (strtolower($this->uom) === 'gram' || ($mat && strtolower($mat->base_uom) === 'gram')) {
            return round($this->qty_per_unit, 3);
        }

        return round($this->qty_per_unit * (float) ($mat?->standard_weight_gram ?: 0.05), 3);
    }
}
