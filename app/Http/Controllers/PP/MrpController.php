<?php

namespace App\Http\Controllers\PP;

use App\Http\Controllers\Controller;
use App\Models\PpBom;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use App\Services\PpMrpService;
use App\Services\PpSpkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MrpController extends Controller
{
    public function index(): View
    {
        $salesOrders = SalesOrder::with([
            'customer',
            'salesLocation',
            'items.material',
            'productionOrders.producedBatch',
            'triggeredRequisitions',
        ])
            ->whereIn('status', ['OPEN', 'IN_DELIVERY', 'DELIVERED', 'BILLED', 'PAID'])
            ->latest()
            ->paginate(15);

        $activeBomByFg = PpBom::where('is_active', true)
            ->pluck('code', 'finished_material_id');

        $liveStockByMaterial = StockBalance::selectRaw('material_id, COALESCE(SUM(qty_available), 0) as qty_avail')
            ->groupBy('material_id')
            ->pluck('qty_avail', 'material_id');

        return view('pp.mrp.index', compact('salesOrders', 'activeBomByFg', 'liveStockByMaterial'));
    }

    public function run(Request $request, SalesOrder $so, PpMrpService $mrpService): RedirectResponse
    {
        try {
            $plan = $mrpService->runForSalesOrder($so, $request->boolean('auto_create_pr', true));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = "MRP untuk <strong>{$so->so_number}</strong> selesai! FG on-hand: <strong>{$plan['fg_on_hand']}</strong>, Butuh produksi: <strong>{$plan['need_qty']} pcs</strong>, Promise Date: <strong>{$plan['promise_date']}</strong> (IF-02 tersinkron ke SD).";
        if (! empty($plan['pr_number'])) {
            $msg .= " Bahan baku kurang — <strong>Auto PR {$plan['pr_number']}</strong> (IF-04) otomatis diterbitkan ke MM!";
        }

        return redirect()->route('pp.mrp.index')
            ->with(! empty($plan['pr_number']) ? 'warning' : 'success', $msg);
    }

    public function createSpk(Request $request, SalesOrder $so, PpSpkService $spkService): RedirectResponse
    {
        $overrideQty = $request->filled('qty_planned') ? (float) $request->input('qty_planned') : null;

        try {
            $spk = $spkService->createFromSalesOrder($so, $overrideQty);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pp.spk.index')
            ->with('success', "SPK <strong>{$spk->spk_number}</strong> ({$spk->qty_planned} pcs {$spk->finishedMaterial->code}) berhasil dibuat dari {$so->so_number}. Lanjutkan ke tahap Release &amp; Goods Issue!");
    }
}
