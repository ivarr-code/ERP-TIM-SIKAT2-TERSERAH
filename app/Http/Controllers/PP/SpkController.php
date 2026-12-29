<?php

namespace App\Http\Controllers\PP;

use App\Http\Controllers\Controller;
use App\Models\PpProductionOrder;
use App\Models\PpWorkCenter;
use App\Services\PpSpkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SpkController extends Controller
{
    public function index(): View
    {
        $orders = PpProductionOrder::with([
            'salesOrder.customer',
            'finishedMaterial',
            'bom.items.component',
            'producedBatch',
            'creator',
        ])
            ->latest()
            ->paginate(15);

        $workCenters = PpWorkCenter::orderBy('id')->get();

        $activeCount = PpProductionOrder::where('status', '!=', 'COMPLETED')->count();
        $completedCount = PpProductionOrder::where('status', 'COMPLETED')->count();

        return view('pp.spk.index', compact('orders', 'workCenters', 'activeCount', 'completedCount'));
    }

    public function advance(PpProductionOrder $spk, PpSpkService $spkService): RedirectResponse
    {
        try {
            $result = $spkService->advance($spk);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pp.spk.index')->with('success', $result['message']);
    }
}
