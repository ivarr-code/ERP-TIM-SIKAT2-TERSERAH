<?php

namespace App\Services;

use App\Models\Location;
use App\Models\PpBom;
use App\Models\PpProductionOrder;
use App\Models\PpRouting;
use App\Models\PrItem;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PpMrpService
{
    public function __construct(
        private readonly FiAccountingService $fiService
    ) {}

    /**
     * Run live MRP for a Sales Order (IF-03 -> IF-02 -> IF-04).
     */
    public function runForSalesOrder(SalesOrder $so, bool $autoCreatePr = true): array
    {
        return DB::transaction(function () use ($so, $autoCreatePr) {
            $so->loadMissing(['items.material', 'customer']);
            $primaryItem = $so->items->first();

            if (! $primaryItem || ! $primaryItem->material) {
                throw new RuntimeException("Sales Order {$so->so_number} tidak memiliki item produk.");
            }

            $fgMaterial = $primaryItem->material;
            $soQty = (float) $primaryItem->qty;

            // IF-03: Read live FG stock from MMBE across all locations
            $fgOnHand = round((float) StockBalance::where('material_id', $fgMaterial->id)->sum('qty_available'), 3);
            $needQty = max(0.0, round($soQty - $fgOnHand, 3));

            $bom = PpBom::with('items.component')
                ->where('finished_material_id', $fgMaterial->id)
                ->where('is_active', true)
                ->first();

            if (! $bom) {
                throw new RuntimeException("Belum ada BOM aktif untuk produk {$fgMaterial->code} ({$fgMaterial->name}). Aktifkan atau buat BOM di menu BOM & Routing (CS01) terlebih dahulu.");
            }

            // Compute reserved RM from RELEASED SPKs (not yet GI'd)
            $releasedSpks = PpProductionOrder::with('bom.items')
                ->where('status', 'RELEASED')
                ->get();

            $reservedByMaterial = [];
            foreach ($releasedSpks as $rspk) {
                foreach ($rspk->bom?->items ?? [] as $bi) {
                    $cid = $bi->component_material_id;
                    $reservedByMaterial[$cid] = round(($reservedByMaterial[$cid] ?? 0) + ((float) $bi->qty_per_unit * (float) $rspk->qty_planned), 3);
                }
            }

            // Compute component requirements & shortages
            $componentIds = $bom->items->pluck('component_material_id')->all();
            $stockByMaterial = StockBalance::whereIn('material_id', $componentIds)
                ->selectRaw('material_id, COALESCE(SUM(qty_available), 0) as qty_avail')
                ->groupBy('material_id')
                ->pluck('qty_avail', 'material_id');

            $materialsBreakdown = [];
            $shortages = [];
            foreach ($bom->items as $bi) {
                $comp = $bi->component;
                $required = round((float) $bi->qty_per_unit * $needQty, 3);
                $onHand = round((float) ($stockByMaterial[$comp->id] ?? 0), 3);
                $reserved = round((float) ($reservedByMaterial[$comp->id] ?? 0), 3);
                $available = max(0.0, round($onHand - $reserved, 3));
                $shortage = max(0.0, round($required - $available, 3));

                $row = [
                    'material_id' => $comp->id,
                    'material_code' => $comp->code,
                    'material_name' => $comp->name,
                    'uom' => $bi->uom,
                    'qty_per_unit' => (float) $bi->qty_per_unit,
                    'required' => $required,
                    'on_hand' => $onHand,
                    'reserved' => $reserved,
                    'available' => $available,
                    'shortage' => $shortage,
                    'standard_cost' => (float) $comp->standard_cost,
                ];
                $materialsBreakdown[] = $row;
                if ($shortage > 0) {
                    $shortages[] = $row;
                }
            }

            // Capacity & routing schedule calculation
            $routings = PpRouting::with('workCenter')
                ->where('finished_material_id', $fgMaterial->id)
                ->orderBy('step_order')
                ->get();

            $durationDays = 0;
            $capacityOk = true;
            $routingSummary = [];

            foreach ($routings as $r) {
                $wc = $r->workCenter;
                $dailyCap = max(0.1, $wc->dailyCapacityHours());
                $hoursNeeded = round($needQty * (float) $r->hours_per_unit, 2);
                $stepDays = $needQty > 0 ? max((int) $wc->lead_time_days, (int) ceil($hoursNeeded / $dailyCap)) : 0;
                $stepCapOk = $hoursNeeded <= ($dailyCap * max(1, (int) $wc->lead_time_days));
                if (! $stepCapOk) {
                    $capacityOk = false;
                }
                $durationDays += $stepDays;
                $routingSummary[] = [
                    'step_order' => $r->step_order,
                    'work_center_code' => $wc->code,
                    'work_center_name' => $wc->name,
                    'operation_name' => $r->operation_name,
                    'hours_needed' => $hoursNeeded,
                    'daily_capacity' => $dailyCap,
                    'step_days' => $stepDays,
                    'capacity_ok' => $stepCapOk,
                    'labor_cost' => round($needQty * (float) $r->labor_cost_per_unit, 2),
                ];
            }

            if ($needQty > 0 && $durationDays === 0) {
                $durationDays = 6;
            }
            $promiseDate = now()->addDays($durationDays)->toDateString();

            // IF-04: Auto-create PR in MM if raw material shortage exists
            $createdPr = null;
            if ($autoCreatePr && count($shortages) > 0) {
                $existingPr = PurchaseRequisition::where('source_so_id', $so->id)
                    ->where('source_type', 'PP_MRP')
                    ->whereIn('status', ['DRAFT', 'PENDING_APPROVAL', 'APPROVED', 'CONVERTED_TO_PO'])
                    ->first();

                if ($existingPr) {
                    $createdPr = $existingPr;
                } else {
                    $whPusat = Location::where('code', 'WH-PUSAT')->first() ?? Location::first();
                    $createdPr = PurchaseRequisition::create([
                        'pr_number' => DocumentNumberService::next('PR', 'purchase_requisitions', 'pr_number'),
                        'source_type' => 'PP_MRP',
                        'source_so_id' => $so->id,
                        'request_location_id' => $whPusat->id,
                        'status' => 'PENDING_APPROVAL',
                        'requested_by' => auth()->id(),
                        'notes' => "Auto PR dari PP MRP untuk {$so->so_number} ({$fgMaterial->code}, butuh produksi {$needQty} {$fgMaterial->base_uom}).",
                    ]);

                    foreach ($shortages as $sh) {
                        PrItem::create([
                            'pr_id' => $createdPr->id,
                            'material_id' => $sh['material_id'],
                            'qty_requested' => $sh['shortage'],
                            'estimated_price' => $sh['standard_cost'],
                            'required_date' => now()->addDays(3)->toDateString(),
                            'notes' => "Shortage MRP {$so->so_number}: butuh {$sh['required']}, tersedia {$sh['available']} {$sh['uom']}",
                        ]);
                    }

                    DocumentFlowService::record(
                        'PR',
                        $createdPr->id,
                        'PR',
                        $createdPr->pr_number,
                        $createdPr->id,
                        'PENDING_APPROVAL',
                        "Auto PR dari PP MRP ({$so->so_number}) — ".count($shortages).' item bahan baku kurang'
                    );

                    DocumentFlowService::record(
                        'SO',
                        $so->id,
                        'PR',
                        $createdPr->pr_number,
                        $createdPr->id,
                        'PENDING_APPROVAL',
                        "IF-04 PP→MM: Auto PR bahan baku ({$createdPr->pr_number}) diterbitkan"
                    );

                    $this->fiService->logIntegration(
                        'IF-04',
                        'PP',
                        'MM',
                        $createdPr->pr_number,
                        "Auto PR {$createdPr->pr_number} dibuat untuk shortage MRP {$so->so_number} (".count($shortages).' material)',
                        ['so_number' => $so->so_number, 'pr_number' => $createdPr->pr_number, 'shortages' => $shortages]
                    );
                }
            }

            // Build persistent MRP snapshot
            $ppStatus = $needQty <= 0
                ? 'Stok FG mencukupi (siap kirim)'
                : (count($shortages) > 0
                    ? 'Menunggu RM ('.($createdPr ? $createdPr->pr_number : 'Shortage').')'
                    : 'Siap produksi (MRP OK)');

            $plan = [
                'ran_at' => now()->toIso8601String(),
                'bom_id' => $bom->id,
                'bom_code' => $bom->code,
                'fg_material_id' => $fgMaterial->id,
                'fg_material_code' => $fgMaterial->code,
                'fg_material_name' => $fgMaterial->name,
                'so_qty' => $soQty,
                'fg_on_hand' => $fgOnHand,
                'need_qty' => $needQty,
                'duration_days' => $durationDays,
                'promise_date' => $promiseDate,
                'capacity_ok' => $capacityOk,
                'has_shortage' => count($shortages) > 0,
                'pr_number' => $createdPr?->pr_number,
                'materials' => $materialsBreakdown,
                'routings' => $routingSummary,
            ];

            // IF-02: Update Sales Order with Promise Date & MRP snapshot
            $so->pp_promise_date = $promiseDate;
            $so->pp_status = $ppStatus;
            $so->pp_mrp_plan_json = $plan;
            $so->save();

            DocumentFlowService::record(
                'SO',
                $so->id,
                'MRP',
                $so->so_number,
                $so->id,
                count($shortages) > 0 ? 'SHORTAGE_RM' : 'PLANNED',
                "IF-02 PP→SD: MRP selesai — butuh produksi {$needQty} pcs, Promise Date {$promiseDate}"
            );

            $this->fiService->logIntegration(
                'IF-03',
                'MM',
                'PP',
                $so->so_number,
                "Cek stok MMBE live untuk {$so->so_number}: FG on-hand {$fgOnHand}, butuh produksi {$needQty} pcs",
                ['fg_on_hand' => $fgOnHand, 'need_qty' => $needQty]
            );

            $this->fiService->logIntegration(
                'IF-02',
                'PP',
                'SD',
                $so->so_number,
                "Promise Date {$promiseDate} & status '{$ppStatus}' disinkronkan ke {$so->so_number}",
                ['promise_date' => $promiseDate, 'pp_status' => $ppStatus, 'capacity_ok' => $capacityOk]
            );

            return $plan;
        });
    }
}
