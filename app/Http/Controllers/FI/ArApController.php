<?php

namespace App\Http\Controllers\FI;

use App\Http\Controllers\Controller;
use App\Models\BillingInvoice;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use App\Services\FiAccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ArApController extends Controller
{
    public function index(FiAccountingService $fiService): View
    {
        $arInvoices = BillingInvoice::with(['customer', 'salesOrder', 'delivery'])
            ->latest()
            ->paginate(15, ['*'], 'ar_page');

        $apInvoices = SupplierInvoice::with(['supplier', 'purchaseOrder', 'goodsReceipt'])
            ->latest()
            ->paginate(15, ['*'], 'ap_page');

        // Unmatched GR POs ready for 1-click 3-Way Match from FI (IF-06)
        $matchedGrIds = SupplierInvoice::where('three_way_match_status', 'MATCHED')
            ->whereNotNull('gr_id')
            ->pluck('gr_id');

        $unmatchedGrs = GoodsReceipt::with(['items.poItem', 'items.material', 'location'])
            ->where('gr_type', 'PO')
            ->where('qc_status', 'PASSED')
            ->when($matchedGrIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $matchedGrIds))
            ->latest()
            ->get();

        $poIds = $unmatchedGrs->pluck('reference_id')->filter()->unique();
        $poMap = $poIds->isNotEmpty()
            ? PurchaseOrder::with('supplier')->whereIn('id', $poIds)->get()->keyBy('id')
            : collect();

        $tb = $fiService->getTrialBalance();
        $kpis = [
            'cash' => $tb['by_code']['1100']['balance'] ?? 0,
            'ar' => $tb['by_code']['1200']['balance'] ?? 0,
            'ap' => $tb['by_code']['2100']['balance'] ?? 0,
            'gr_ir' => $tb['by_code']['2110']['balance'] ?? 0,
            'wages_payable' => $tb['by_code']['2300']['balance'] ?? 0,
        ];

        return view('fi.arap.index', compact('arInvoices', 'apInvoices', 'unmatchedGrs', 'poMap', 'kpis'));
    }

    /**
     * 1-Click IF-06 3-Way Match from FI AR/AP panel
     */
    public function matchGr(GoodsReceipt $gr, FiAccountingService $fiService): RedirectResponse
    {
        if ($gr->gr_type !== 'PO' || $gr->qc_status !== 'PASSED') {
            return back()->with('error', 'Hanya GR PO berstatus QC PASSED yang bisa di-match.');
        }

        if (SupplierInvoice::where('gr_id', $gr->id)->where('three_way_match_status', 'MATCHED')->exists()) {
            return back()->with('warning', "GR {$gr->gr_number} sudah pernah di-3-Way Match.");
        }

        $inv = DB::transaction(function () use ($gr, $fiService) {
            $gr->load('items.poItem');
            $po = PurchaseOrder::with('items')->findOrFail($gr->reference_id);
            $passedItems = $gr->items->where('qc_status', 'PASSED');
            $grQty = round((float) $passedItems->sum('qty_received'), 3);
            $grAmount = round((float) $passedItems->sum(fn ($i) => $i->qty_received * ($i->poItem?->unit_price ?? 0)), 2);

            $inv = SupplierInvoice::create([
                'invoice_number' => DocumentNumberService::next('MIRO', 'supplier_invoices', 'invoice_number'),
                'supplier_invoice_no' => 'INV-SUP-'.$gr->gr_number,
                'po_id' => $po->id,
                'gr_id' => $gr->id,
                'supplier_id' => $po->supplier_id,
                'invoice_date' => now()->toDateString(),
                'invoiced_qty' => $grQty,
                'invoiced_amount' => $grAmount,
                'po_qty' => round((float) $po->items->sum('qty_ordered'), 3),
                'po_amount' => round((float) $po->total_amount, 2),
                'gr_qty' => $grQty,
                'gr_amount' => $grAmount,
                'three_way_match_status' => 'MATCHED',
                'fi_ap_status' => 'POSTED_AP',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $totalMatchedQty = SupplierInvoice::where('po_id', $po->id)
                ->where('three_way_match_status', 'MATCHED')
                ->sum('invoiced_qty');
            if ($po->status === 'RECEIVED' && $totalMatchedQty >= (float) $po->items->sum('qty_ordered') - 0.001) {
                $po->update(['status' => 'CLOSED']);
                DocumentFlowService::updateDocStatus('PO', $po->id, 'CLOSED');
            }

            DocumentFlowService::record('PO', $po->id, 'MIRO', $inv->invoice_number, $inv->id, 'POSTED_AP', 'IF-06 FI 3-Way Match OK — Utang Usaha (AP) terbentuk');
            $fiService->postThreeWayMatch($inv);

            return $inv;
        });

        return redirect()->route('fi.arap.index')
            ->with('success', "3-Way Match <strong>{$inv->invoice_number}</strong> berhasil! GR/IR Clearing dikliring ke Utang Usaha (AP) sebesar <strong>Rp ".number_format($inv->invoiced_amount, 0, ',', '.').'</strong>.');
    }

    /**
     * IF-06: Pay Supplier AP Invoice directly from FI
     */
    public function payAp(SupplierInvoice $invoice, FiAccountingService $fiService): RedirectResponse
    {
        if ($invoice->three_way_match_status !== 'MATCHED') {
            return back()->with('error', 'Invoice MISMATCH tidak bisa dibayar.');
        }
        if ($invoice->fi_ap_status === 'PAID') {
            return back()->with('warning', "Invoice AP {$invoice->invoice_number} sudah lunas.");
        }

        DB::transaction(function () use ($invoice, $fiService) {
            $invoice->update(['fi_ap_status' => 'PAID']);
            DocumentFlowService::updateDocStatus('MIRO', $invoice->id, 'PAID');
            $fiService->postApPayment($invoice, 'Transfer Bank FI');
        });

        return redirect()->route('fi.arap.index')
            ->with('success', "Pembayaran AP <strong>{$invoice->invoice_number}</strong> sebesar <strong>Rp ".number_format($invoice->invoiced_amount, 0, ',', '.').'</strong> berhasil! Jurnal (Dr 2100 AP / Cr 1100 Kas) diposting &amp; status MIRO MM terupdate menjadi PAID.');
    }

    /**
     * IF-08: Receive Customer AR Payment directly from FI -> updates SD Billing Invoice to PAID!
     */
    public function receiveAr(Request $request, BillingInvoice $invoice, FiAccountingService $fiService): RedirectResponse
    {
        if ($invoice->ar_status === 'PAID') {
            return back()->with('warning', "Invoice AR {$invoice->invoice_number} sudah lunas.");
        }

        $outstanding = $invoice->outstandingAmount();
        $amount = $request->filled('amount') ? min($outstanding, (float) $request->input('amount')) : $outstanding;
        $method = $request->input('payment_method', 'Transfer Bank FI');

        if ($amount <= 0) {
            return back()->with('error', 'Nominal pelunasan harus > 0.');
        }

        DB::transaction(function () use ($invoice, $amount, $method, $fiService) {
            $invoice = BillingInvoice::lockForUpdate()->findOrFail($invoice->id);
            $newPaid = min($invoice->total_amount, round($invoice->paid_amount + $amount, 2));
            $isFullyPaid = ($invoice->total_amount - $newPaid) <= 1.0;

            $invoice->update([
                'paid_amount' => $isFullyPaid ? $invoice->total_amount : $newPaid,
                'ar_status' => $isFullyPaid ? 'PAID' : 'PARTIAL',
                'paid_at' => $isFullyPaid ? now() : $invoice->paid_at,
                'payment_method' => $method,
                'payment_notes' => 'Pelunasan dicatat melalui modul FI (IF-08)',
            ]);

            if ($isFullyPaid) {
                $invoice->salesOrder()->update(['status' => 'PAID']);
                DocumentFlowService::updateDocStatus('SO', $invoice->so_id, 'PAID');
            }

            DocumentFlowService::record(
                'SO',
                $invoice->so_id,
                'PAYMENT',
                $invoice->invoice_number,
                $invoice->id,
                $isFullyPaid ? 'PAID' : 'PARTIAL',
                'IF-08 FI→SD: Pelunasan Rp '.number_format($amount, 0, ',', '.')." via {$method}"
            );

            $fiService->postArPayment($invoice, $amount, $method);
        });

        return redirect()->route('fi.arap.index')
            ->with('success', "Pelunasan AR <strong>{$invoice->invoice_number}</strong> sebesar <strong>Rp ".number_format($amount, 0, ',', '.').'</strong> berhasil! Jurnal (Dr 1100 Kas / Cr 1200 AR) diposting &amp; status Invoice di SD otomatis menjadi <strong>LUNAS (PAID)</strong>.');
    }
}
