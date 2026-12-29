<?php

namespace App\Services;

use App\Models\Location;
use App\Models\MaterialBatch;
use App\Models\PpBom;
use App\Models\PpProductionOrder;
use App\Models\PpRouting;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PpSpkService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly FiAccountingService $fiService
    ) {}

    public function createFromSalesOrder(SalesOrder $so, ?float $overrideQty = null): PpProductionOrder
    {
        return DB::transaction(function () use ($so, $overrideQty) {
            $so->loadMissing(['items.material']);
            $primaryItem = $so->items->first();
            if (! $primaryItem || ! $primaryItem->material) {
                throw new RuntimeException("Sales Order {$so->so_number} tidak memiliki item.");
            }

            $fgMaterial = $primaryItem->material;
            $bom = PpBom::where('finished_material_id', $fgMaterial->id)
                ->where('is_active', true)
                ->first();

            if (! $bom) {
                throw new RuntimeException("BOM aktif untuk {$fgMaterial->code} belum tersedia.");
            }

            $plan = $so->pp_mrp_plan_json ?? [];
            $qtyPlanned = $overrideQty !== null
                ? round($overrideQty, 3)
                : (float) ($plan['need_qty'] ?? max(1, (float) $primaryItem->qty));

            if ($qtyPlanned <= 0) {
                $qtyPlanned = (float) $primaryItem->qty;
            }

            $spk = PpProductionOrder::create([
                'spk_number' => DocumentNumberService::next('SPK', 'pp_production_orders', 'spk_number'),
                'sales_order_id' => $so->id,
                'finished_material_id' => $fgMaterial->id,
                'bom_id' => $bom->id,
                'qty_planned' => $qtyPlanned,
                'qty_produced' => 0,
                'status' => 'DRAFT',
                'promise_date' => $so->pp_promise_date ?? now()->addDays(6)->toDateString(),
                'created_by' => auth()->id(),
            ]);

            $so->pp_spk_number = $spk->spk_number;
            $so->pp_status = "SPK {$spk->spk_number} (Draft)";
            $so->save();

            DocumentFlowService::record(
                'SO',
                $so->id,
                'SPK',
                $spk->spk_number,
                $spk->id,
                'DRAFT',
                "SPK dibuat untuk {$qtyPlanned} {$fgMaterial->base_uom} {$fgMaterial->code}"
            );

            $this->fiService->logIntegration(
                'IF-02',
                'PP',
                'SD',
                $spk->spk_number,
                "SPK {$spk->spk_number} dibuat ({$qtyPlanned} pcs {$fgMaterial->code}) untuk {$so->so_number}",
                ['so_number' => $so->so_number, 'spk_number' => $spk->spk_number, 'qty' => $qtyPlanned]
            );

            return $spk;
        });
    }

    /**
     * Advance SPK through lifecycle:
     * DRAFT -> RELEASED -> GI_DONE -> RD_DONE -> MOLDING_DONE -> PROD_DONE -> COMPLETED
     */
    public function advance(PpProductionOrder $spk): array
    {
        return DB::transaction(function () use ($spk) {
            $spk->loadMissing(['bom.items.component', 'finishedMaterial', 'salesOrder']);
            $whPusat = Location::where('code', 'WH-PUSAT')->first() ?? Location::first();

            return match ($spk->status) {
                'DRAFT' => $this->stepRelease($spk, $whPusat),
                'RELEASED' => $this->stepGoodsIssue($spk, $whPusat),
                'GI_DONE' => $this->stepWorkCenter($spk, 1, 'RD', 'R&D', 'RD_DONE'),
                'RD_DONE' => $this->stepWorkCenter($spk, 2, 'MOLDING', 'Molding', 'MOLDING_DONE'),
                'MOLDING_DONE' => $this->stepWorkCenter($spk, 3, 'PROD', 'Produksi', 'PROD_DONE'),
                'PROD_DONE' => $this->stepGoodsReceiptFg($spk, $whPusat),
                default => throw new RuntimeException("SPK {$spk->spk_number} sudah selesai (COMPLETED)."),
            };
        });
    }

    private function stepRelease(PpProductionOrder $spk, Location $whPusat): array
    {
        $missing = [];
        foreach ($spk->bom->items as $bi) {
            $needed = round((float) $bi->qty_per_unit * (float) $spk->qty_planned, 3);
            $avail = round((float) StockBalance::where('material_id', $bi->component_material_id)
                ->where('location_id', $whPusat->id)
                ->sum('qty_available'), 3);

            if ($avail + 0.0001 < $needed) {
                $missing[] = "{$bi->component->code} (butuh {$needed} {$bi->uom}, tersedia {$avail} di {$whPusat->code})";
            }
        }

        if (count($missing) > 0) {
            throw new RuntimeException('Stok bahan baku di Gudang Pusat belum cukup untuk Release SPK: '.implode('; ', $missing).'. Selesaikan pengadaan PR → PO → GR di modul MM terlebih dahulu.');
        }

        $spk->status = 'RELEASED';
        $spk->save();

        $this->syncSoStatus($spk, "SPK {$spk->spk_number} Released", 'RELEASED', "SPK {$spk->spk_number} dirilis — bahan baku tersedia di WH-PUSAT");

        return ['status' => $spk->status, 'message' => "SPK {$spk->spk_number} berhasil di-Release (stok bahan baku siap)."];
    }

    private function stepGoodsIssue(PpProductionOrder $spk, Location $whPusat): array
    {
        $totalMaterialCost = 0.0;
        $deductedDetails = [];

        foreach ($spk->bom->items as $bi) {
            $comp = $bi->component;
            $qtyRemaining = round((float) $bi->qty_per_unit * (float) $spk->qty_planned, 3);
            if ($qtyRemaining <= 0) {
                continue;
            }

            $balances = StockBalance::with('batch')
                ->where('material_id', $comp->id)
                ->where('location_id', $whPusat->id)
                ->where('qty_available', '>', 0)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($balances as $bal) {
                if ($qtyRemaining <= 0.0001) {
                    break;
                }
                $take = min($qtyRemaining, (float) $bal->qty_available);
                $takeAlt = null;
                if ($comp->has_dual_uom && $bal->alt_qty_available !== null && (float) $bal->qty_available > 0) {
                    $takeAlt = round(((float) $bal->alt_qty_available / (float) $bal->qty_available) * $take, 3);
                }

                $this->stockService->deductStock(
                    materialId: $comp->id,
                    batchId: $bal->batch_id,
                    locationId: $whPusat->id,
                    qtyBase: $take,
                    qtyAlt: $takeAlt,
                    movementType: 'GI_PP',
                    referenceType: 'SPK',
                    referenceId: $spk->id,
                    notes: "IF-05 GI Bahan Baku {$spk->spk_number} ({$spk->finishedMaterial->code})"
                );

                $qtyRemaining = round($qtyRemaining - $take, 3);
                $totalMaterialCost = round($totalMaterialCost + ($take * (float) $comp->standard_cost), 2);
                $deductedDetails[] = "{$comp->code}: -{$take} {$bi->uom}";
            }

            if ($qtyRemaining > 0.001) {
                throw new RuntimeException("Stok {$comp->code} di {$whPusat->code} kurang {$qtyRemaining} {$bi->uom} saat Goods Issue.");
            }
        }

        $spk->status = 'GI_DONE';
        $spk->gi_material_cost = $totalMaterialCost;
        $spk->save();

        // IF-05 log (PP -> MM)
        $this->fiService->logIntegration(
            'IF-05',
            'PP',
            'MM',
            $spk->spk_number,
            "GI Bahan Baku {$spk->spk_number} memotong stok MMBE WH-PUSAT: ".implode(', ', $deductedDetails),
            ['deducted' => $deductedDetails, 'material_cost' => $totalMaterialCost]
        );

        // IF-07 Journal (Dr 1310 WIP / Cr 1300 RM/SC)
        $je = $this->fiService->postSpkGoodsIssue($spk, $totalMaterialCost);

        $this->syncSoStatus($spk, "GI Bahan Baku {$spk->spk_number}", 'GI_DONE', 'IF-05 & IF-07: Bahan baku dipotong di MMBE & diposting ke WIP');

        return [
            'status' => $spk->status,
            'message' => "Goods Issue {$spk->spk_number} selesai (".implode(', ', $deductedDetails).') — Jurnal '.$je?->entry_number.' diposting otomatis.',
        ];
    }

    private function stepWorkCenter(PpProductionOrder $spk, int $stepOrder, string $stageCode, string $stageName, string $nextStatus): array
    {
        $routing = PpRouting::where('finished_material_id', $spk->finished_material_id)
            ->where('step_order', $stepOrder)
            ->first();

        $laborCost = $routing
            ? round((float) $routing->labor_cost_per_unit * (float) $spk->qty_planned, 2)
            : round(20000 * (float) $spk->qty_planned, 2);

        $spk->status = $nextStatus;
        $spk->labor_cost_total = round((float) $spk->labor_cost_total + $laborCost, 2);
        $spk->save();

        $je = $this->fiService->postSpkLabor($spk, $stageCode, $stageName, $laborCost);

        $this->syncSoStatus($spk, "Tahap {$stageName} Selesai ({$spk->spk_number})", $nextStatus, "IF-02 & IF-07: Tahap {$stageName} selesai, biaya upah Rp ".number_format($laborCost, 0, ',', '.'));

        return [
            'status' => $spk->status,
            'message' => "Tahap {$stageName} untuk {$spk->spk_number} selesai — Jurnal upah ".$je?->entry_number.' (Rp '.number_format($laborCost, 0, ',', '.').') diposting otomatis.',
        ];
    }

    private function stepGoodsReceiptFg(PpProductionOrder $spk, Location $whPusat): array
    {
        $fg = $spk->finishedMaterial;
        $serial = DocumentNumberService::nextSerial($fg);

        $batch = MaterialBatch::create([
            'material_id' => $fg->id,
            'serial_number' => $serial,
            'barcode' => $serial,
            'spk_number' => $spk->spk_number,
            'actual_weight_gram' => (float) ($spk->bom->total_weight_gram > 0 ? $spk->bom->total_weight_gram : $fg->standard_weight_gram),
            'purity' => $fg->purity,
            'received_at' => now(),
            'status' => 'ACTIVE',
        ]);

        // IF-05: Add FG stock into WH-PUSAT MMBE
        $this->stockService->addStock(
            materialId: $fg->id,
            batchId: $batch->id,
            locationId: $whPusat->id,
            qtyBase: (float) $spk->qty_planned,
            qtyAlt: null,
            movementType: 'GR_PP_FG',
            referenceType: 'SPK',
            referenceId: $spk->id,
            notes: "IF-05 GR Barang Jadi {$spk->spk_number} — Serial {$serial}"
        );

        $spk->status = 'COMPLETED';
        $spk->qty_produced = $spk->qty_planned;
        $spk->produced_batch_id = $batch->id;
        $spk->save();

        $totalProductionCost = $spk->totalProductionCost();

        // IF-05 Log (PP -> MM)
        $this->fiService->logIntegration(
            'IF-05',
            'PP',
            'MM',
            $spk->spk_number,
            "GR Barang Jadi {$spk->spk_number} masuk MMBE WH-PUSAT: +{$spk->qty_produced} {$fg->base_uom} {$fg->code} (Batch {$serial})",
            ['serial_number' => $serial, 'qty' => $spk->qty_produced, 'location' => $whPusat->code]
        );

        // IF-07 Journal (Dr 1320 Persediaan FG / Cr 1310 WIP)
        $je = $this->fiService->postSpkGoodsReceiptFg($spk, $totalProductionCost, $serial);

        if ($spk->salesOrder) {
            $so = $spk->salesOrder;
            $so->pp_status = "FG Siap Kirim ({$serial})";
            if ($so->availability_status === 'SHORTAGE_PR_TRIGGERED') {
                $so->availability_status = 'AVAILABLE';
            }
            $so->save();

            DocumentFlowService::record(
                'SO',
                $so->id,
                'GR_FG',
                $serial,
                $batch->id,
                'COMPLETED',
                "IF-05 & IF-07: Produksi {$spk->spk_number} selesai (+{$spk->qty_produced} pcs {$serial}), siap Delivery VL01N"
            );
        }

        return [
            'status' => $spk->status,
            'batch' => $batch,
            'message' => "GR Barang Jadi {$spk->spk_number} selesai! Batch {$serial} (+{$spk->qty_produced} {$fg->base_uom}) otomatis masuk stok MMBE WH-PUSAT & Jurnal ".$je?->entry_number.' diposting.',
        ];
    }

    private function syncSoStatus(PpProductionOrder $spk, string $ppStatus, string $flowStatus, string $notes): void
    {
        if (! $spk->salesOrder) {
            return;
        }
        $spk->salesOrder->update(['pp_status' => $ppStatus]);
        DocumentFlowService::record('SO', $spk->salesOrder->id, 'SPK', $spk->spk_number, $spk->id, $flowStatus, $notes);
    }
}
