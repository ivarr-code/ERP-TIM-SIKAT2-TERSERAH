<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpProductionOrder extends Model
{
    public const STATUS_STEPS = [
        'DRAFT' => 0,
        'RELEASED' => 1,
        'GI_DONE' => 2,
        'RD_DONE' => 3,
        'MOLDING_DONE' => 4,
        'PROD_DONE' => 5,
        'COMPLETED' => 6,
    ];

    protected $fillable = [
        'spk_number',
        'sales_order_id',
        'finished_material_id',
        'bom_id',
        'qty_planned',
        'qty_produced',
        'status',
        'promise_date',
        'gi_material_cost',
        'labor_cost_total',
        'produced_batch_id',
        'created_by',
    ];

    protected $casts = [
        'qty_planned' => 'float',
        'qty_produced' => 'float',
        'promise_date' => 'date',
        'gi_material_cost' => 'float',
        'labor_cost_total' => 'float',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function finishedMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'finished_material_id');
    }

    public function bom(): BelongsTo
    {
        return $this->belongsTo(PpBom::class, 'bom_id');
    }

    public function producedBatch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'produced_batch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stepIndex(): int
    {
        return self::STATUS_STEPS[$this->status] ?? 0;
    }

    public function nextActionLabel(): ?string
    {
        return match ($this->status) {
            'DRAFT' => 'Rilis SPK (Reservasi Material)',
            'RELEASED' => 'Goods Issue Material (IF-05a)',
            'GI_DONE' => 'Konfirmasi Tahap R&D',
            'RD_DONE' => 'Konfirmasi Tahap Molding',
            'MOLDING_DONE' => 'Konfirmasi Tahap Produksi',
            'PROD_DONE' => 'Terima FG & Buat Serial MM (IF-05b)',
            default => null,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'DRAFT' => 'Direncanakan',
            'RELEASED' => 'Dirilis',
            'GI_DONE' => 'Produksi (GI Posted)',
            'RD_DONE' => 'Produksi (R&D Selesai)',
            'MOLDING_DONE' => 'Produksi (Molding Selesai)',
            'PROD_DONE' => 'Siap Terima FG',
            'COMPLETED' => 'Selesai',
            default => $this->status,
        };
    }

    public function totalProductionCost(): float
    {
        return round($this->gi_material_cost + $this->labor_cost_total, 2);
    }
}
