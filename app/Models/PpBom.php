<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpBom extends Model
{
    protected $fillable = [
        'code',
        'finished_material_id',
        'version',
        'is_active',
        'total_weight_gram',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'total_weight_gram' => 'float',
    ];

    public function finishedMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'finished_material_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PpBomItem::class, 'bom_id');
    }

    public function recalculateTotalWeight(): float
    {
        $this->loadMissing('items.componentMaterial');
        $weight = 0.0;
        foreach ($this->items as $item) {
            $mat = $item->componentMaterial;
            if (! $mat) {
                continue;
            }
            if (strtolower($item->uom) === 'gram' || strtolower($mat->base_uom) === 'gram') {
                $weight += (float) $item->qty_per_unit;
            } else {
                $unitWeight = (float) ($mat->standard_weight_gram ?: 0.05);
                $weight += (float) $item->qty_per_unit * $unitWeight;
            }
        }
        $this->total_weight_gram = round($weight, 3);
        $this->save();

        return $this->total_weight_gram;
    }
}
