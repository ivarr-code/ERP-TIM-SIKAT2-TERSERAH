<?php

namespace App\Http\Controllers;

use App\Models\IntegrationLog;
use App\Models\Material;
use App\Models\PpProductionOrder;
use App\Models\PpRouting;
use App\Models\PpWorkCenter;
use App\Models\PurchaseOrder;
use App\Models\StockTransportOrder;
use App\Services\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PricingService $pricing): View
    {
        $today = now()->toDateString();

        // 1. Single aggregate SQL query for all 4-module KPI cards & pending counters
        $summary = DB::selectOne("
            SELECT
                (SELECT COALESCE(SUM((sb.qty_available + sb.qty_in_transit) * CASE WHEN m.standard_cost > 0 THEN m.standard_cost ELSE (m.making_charge + m.stone_value) END), 0)
                 FROM stock_balances sb
                 INNER JOIN materials m ON m.id = sb.material_id) AS total_stock_value,
                (SELECT COUNT(*) FROM purchase_orders WHERE status IN ('OPEN', 'PARTIAL_RECEIVED')) AS open_po_count,
                (SELECT COALESCE(SUM(total_amount), 0) FROM sales_orders WHERE order_date = ?) AS today_sales,
                (SELECT COUNT(*) FROM billing_invoices WHERE ar_status IN ('UNPAID', 'PARTIAL')) AS ar_unpaid_count,
                (SELECT COALESCE(SUM(CASE WHEN total_amount > paid_amount THEN total_amount - paid_amount ELSE 0 END), 0)
                 FROM billing_invoices WHERE ar_status IN ('UNPAID', 'PARTIAL')) AS ar_outstanding,
                (SELECT COUNT(*) FROM purchase_requisitions WHERE status = 'PENDING_APPROVAL') AS pending_pr_count,
                (SELECT COUNT(*) FROM physical_inventories WHERE status = 'PENDING_APPROVAL') AS pending_opname_count,
                (SELECT COUNT(*) FROM outbound_deliveries WHERE pgi_status = 'PENDING') AS pending_delivery_count,
                (SELECT COUNT(*) FROM pp_production_orders WHERE status != 'COMPLETED') AS spk_active_count,
                (SELECT COUNT(*) FROM sales_orders WHERE status = 'OPEN' AND pp_promise_date IS NULL) AS mrp_unplanned_count,
                (SELECT COUNT(*) FROM fi_journal_entries) AS journal_count,
                (SELECT COALESCE(SUM(l.debit - l.credit), 0)
                 FROM fi_journal_lines l INNER JOIN fi_accounts a ON a.id = l.account_id WHERE a.code = '1100') AS cash_balance,
                (SELECT COALESCE(SUM(l.credit - l.debit), 0)
                 FROM fi_journal_lines l INNER JOIN fi_accounts a ON a.id = l.account_id WHERE a.code IN ('2100', '2110')) AS ap_grir_balance,
                (SELECT price_per_gram FROM metal_prices WHERE metal_type = 'gold' ORDER BY effective_date DESC, id DESC LIMIT 1) AS gold_price,
                (SELECT price_per_gram FROM metal_prices WHERE metal_type = 'silver' ORDER BY effective_date DESC, id DESC LIMIT 1) AS silver_price
        ", [$today]);

        $pricing->seedCurrentPrices(
            $summary && $summary->gold_price !== null ? (float) $summary->gold_price : null,
            $summary && $summary->silver_price !== null ? (float) $summary->silver_price : null
        );

        $totalStockValue = (float) ($summary->total_stock_value ?? 0);
        $openPoCount = (int) ($summary->open_po_count ?? 0);
        $todaySales = (float) ($summary->today_sales ?? 0);
        $arUnpaidCount = (int) ($summary->ar_unpaid_count ?? 0);
        $totalArOutstanding = (float) ($summary->ar_outstanding ?? 0);
        $pendingPrCount = (int) ($summary->pending_pr_count ?? 0);
        $pendingOpnameCount = (int) ($summary->pending_opname_count ?? 0);
        $pendingDeliveryCount = (int) ($summary->pending_delivery_count ?? 0);
        $spkActiveCount = (int) ($summary->spk_active_count ?? 0);
        $mrpUnplannedCount = (int) ($summary->mrp_unplanned_count ?? 0);
        $journalCount = (int) ($summary->journal_count ?? 0);
        $cashBalance = (float) ($summary->cash_balance ?? 0);
        $apGrirBalance = (float) ($summary->ap_grir_balance ?? 0);

        // 2. Actionable overdue POs
        $overduePos = PurchaseOrder::with('supplier')
            ->whereIn('status', ['OPEN', 'PARTIAL_RECEIVED'])
            ->whereDate('due_date', '<', $today)
            ->orderBy('due_date')
            ->get();

        // 3. Actionable STOs in transit
        $stoInTransit = StockTransportOrder::with(['fromLocation', 'toLocation'])
            ->where('status', 'DELIVERED_IN_TRANSIT')
            ->get();

        // 4. Low stock materials in 1 single SQL aggregate query
        $lowStockMaterials = Material::query()
            ->select('materials.id', 'materials.code', 'materials.name', 'materials.base_uom', 'materials.min_stock')
            ->selectRaw('COALESCE(SUM(stock_balances.qty_available), 0) AS total_available')
            ->leftJoin('stock_balances', 'stock_balances.material_id', '=', 'materials.id')
            ->where('materials.min_stock', '>', 0)
            ->groupBy('materials.id', 'materials.code', 'materials.name', 'materials.base_uom', 'materials.min_stock')
            ->havingRaw('COALESCE(SUM(stock_balances.qty_available), 0) < materials.min_stock')
            ->orderBy('materials.code')
            ->limit(6)
            ->get();

        // 5. Work Center Weekly Utilization (PP)
        $workCenters = PpWorkCenter::orderBy('id')->get();
        $activeSpks = PpProductionOrder::where('status', '!=', 'COMPLETED')->get();
        $routingsByFg = PpRouting::all()->groupBy('finished_material_id');
        $wcLoads = [];
        foreach ($workCenters as $wc) {
            $loadHours = 0.0;
            foreach ($activeSpks as $spk) {
                $step = ($routingsByFg[$spk->finished_material_id] ?? collect())->firstWhere('work_center_id', $wc->id);
                if ($step) {
                    $loadHours += (float) $spk->qty_planned * (float) $step->hours_per_unit;
                }
            }
            $pct = $wc->weekly_capacity_hours > 0 ? min(100, round(($loadHours / (float) $wc->weekly_capacity_hours) * 100, 1)) : 0;
            $wcLoads[] = [
                'code' => $wc->code,
                'name' => $wc->name,
                'load_hours' => round($loadHours, 1),
                'capacity_hours' => (float) $wc->weekly_capacity_hours,
                'pct' => $pct,
            ];
        }

        // 6. Latest 8 Cross-Module Integration Logs
        $latestLogs = IntegrationLog::orderByDesc('id')->limit(8)->get();

        $metalPrices = $pricing->getCurrentMetalPrices();

        return view('dashboard', compact(
            'totalStockValue',
            'openPoCount',
            'overduePos',
            'stoInTransit',
            'todaySales',
            'totalArOutstanding',
            'arUnpaidCount',
            'pendingPrCount',
            'pendingOpnameCount',
            'pendingDeliveryCount',
            'spkActiveCount',
            'mrpUnplannedCount',
            'journalCount',
            'cashBalance',
            'apGrirBalance',
            'lowStockMaterials',
            'wcLoads',
            'latestLogs',
            'metalPrices'
        ));
    }
}
