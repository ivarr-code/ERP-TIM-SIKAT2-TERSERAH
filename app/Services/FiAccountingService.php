<?php

namespace App\Services;

use App\Models\BillingInvoice;
use App\Models\FiAccount;
use App\Models\FiJournalEntry;
use App\Models\FiJournalLine;
use App\Models\GoodsReceipt;
use App\Models\IntegrationLog;
use App\Models\Material;
use App\Models\PhysicalInventory;
use App\Models\PpProductionOrder;
use App\Models\SupplierInvoice;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FiAccountingService
{
    /** @var array<string, FiAccount> */
    private array $accountCache = [];

    public function logIntegration(
        string $interfaceCode,
        string $sourceModule,
        string $targetModule,
        ?string $referenceNumber,
        string $summary,
        ?array $payload = null
    ): IntegrationLog {
        return IntegrationLog::create([
            'interface_code' => $interfaceCode,
            'source_module' => $sourceModule,
            'target_module' => $targetModule,
            'reference_number' => $referenceNumber,
            'summary' => mb_substr($summary, 0, 250),
            'payload_json' => $payload,
        ]);
    }

    private function account(string $code): FiAccount
    {
        if (! isset($this->accountCache[$code])) {
            $acc = FiAccount::where('code', $code)->first();
            if (! $acc) {
                throw new RuntimeException("Akun CoA {$code} tidak ditemukan di tabel fi_accounts.");
            }
            $this->accountCache[$code] = $acc;
        }

        return $this->accountCache[$code];
    }

    /**
     * Post balanced double-entry journal entry.
     *
     * @param  array<int, array{code: string, debit?: float, credit?: float, memo?: string|null}>  $lines
     */
    public function postJournal(
        string $interfaceCode,
        string $referenceType,
        ?string $referenceNumber,
        string $description,
        array $lines,
        ?string $entryDate = null,
        ?int $userId = null
    ): FiJournalEntry {
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $prepared = [];

        foreach ($lines as $line) {
            $d = round((float) ($line['debit'] ?? 0), 2);
            $c = round((float) ($line['credit'] ?? 0), 2);
            if ($d <= 0 && $c <= 0) {
                continue;
            }
            $acc = $this->account($line['code']);
            $totalDebit = round($totalDebit + $d, 2);
            $totalCredit = round($totalCredit + $c, 2);
            $prepared[] = [
                'account_id' => $acc->id,
                'debit' => $d,
                'credit' => $c,
                'memo' => $line['memo'] ?? null,
            ];
        }

        if ($totalDebit <= 0 || abs($totalDebit - $totalCredit) > 0.01) {
            throw new RuntimeException("Jurnal tidak seimbang (Debit: {$totalDebit}, Kredit: {$totalCredit}).");
        }

        $entry = FiJournalEntry::create([
            'entry_number' => DocumentNumberService::next('JE', 'fi_journal_entries', 'entry_number'),
            'entry_date' => $entryDate ?? now()->toDateString(),
            'reference_type' => $referenceType,
            'reference_number' => $referenceNumber,
            'interface_code' => $interfaceCode,
            'description' => mb_substr($description, 0, 250),
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'created_by' => $userId ?? auth()->id(),
        ]);

        foreach ($prepared as $row) {
            FiJournalLine::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $row['account_id'],
                'debit' => $row['debit'],
                'credit' => $row['credit'],
                'memo' => $row['memo'],
            ]);
        }

        return $entry;
    }

    /**
     * IF-06: MM Goods Receipt PO -> FI GR/IR Clearing
     */
    public function postGrIr(GoodsReceipt $gr, float $amount): ?FiJournalEntry
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $existing = FiJournalEntry::where('reference_type', 'GR_PO')
            ->where('reference_number', $gr->gr_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        $entry = $this->postJournal(
            interfaceCode: 'IF-06',
            referenceType: 'GR_PO',
            referenceNumber: $gr->gr_number,
            description: "GR PO {$gr->gr_number} — Persediaan RM/SC masuk & GR/IR Clearing",
            lines: [
                ['code' => '1300', 'debit' => $amount, 'memo' => "Penerimaan {$gr->gr_number}"],
                ['code' => '2110', 'credit' => $amount, 'memo' => "GR/IR Clearing {$gr->gr_number}"],
            ]
        );

        $this->logIntegration(
            'IF-06',
            'MM',
            'FI',
            $gr->gr_number,
            "GR PO {$gr->gr_number} → Jurnal {$entry->entry_number} (Dr 1300 / Cr 2110) Rp ".number_format($amount, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'amount' => $amount]
        );

        return $entry;
    }

    /**
     * IF-06: MIRO 3-Way Match -> FI Utang Usaha (AP)
     */
    public function postThreeWayMatch(SupplierInvoice $inv): ?FiJournalEntry
    {
        $amount = round((float) $inv->invoiced_amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $existing = FiJournalEntry::where('reference_type', 'AP_MATCH')
            ->where('reference_number', $inv->invoice_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        // Ensure GR/IR entry exists first if linked to a GR
        if ($inv->gr_id) {
            $gr = $inv->relationLoaded('goodsReceipt') ? $inv->goodsReceipt : $inv->goodsReceipt()->first();
            if ($gr && ! FiJournalEntry::where('reference_type', 'GR_PO')->where('reference_number', $gr->gr_number)->exists()) {
                $this->postGrIr($gr, (float) ($inv->gr_amount ?: $amount));
            }
        }

        $entry = $this->postJournal(
            interfaceCode: 'IF-06',
            referenceType: 'AP_MATCH',
            referenceNumber: $inv->invoice_number,
            description: "3-Way Match MIRO {$inv->invoice_number} — Kliring GR/IR ke Utang Usaha (AP)",
            lines: [
                ['code' => '2110', 'debit' => $amount, 'memo' => "Kliring GR/IR {$inv->invoice_number}"],
                ['code' => '2100', 'credit' => $amount, 'memo' => "Utang Usaha {$inv->invoice_number}"],
            ]
        );

        $this->logIntegration(
            'IF-06',
            'MM',
            'FI',
            $inv->invoice_number,
            "3-Way Match {$inv->invoice_number} → Jurnal {$entry->entry_number} (Dr 2110 / Cr 2100) Rp ".number_format($amount, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'amount' => $amount]
        );

        return $entry;
    }

    /**
     * IF-06: Pembayaran Utang Usaha (AP) -> Kas & Bank
     */
    public function postApPayment(SupplierInvoice $inv, ?string $method = null): ?FiJournalEntry
    {
        $amount = round((float) $inv->invoiced_amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $existing = FiJournalEntry::where('reference_type', 'AP_PAY')
            ->where('reference_number', $inv->invoice_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        // Ensure 3-way match AP entry exists before paying
        if (! FiJournalEntry::where('reference_type', 'AP_MATCH')->where('reference_number', $inv->invoice_number)->exists()) {
            $this->postThreeWayMatch($inv);
        }

        $entry = $this->postJournal(
            interfaceCode: 'IF-06',
            referenceType: 'AP_PAY',
            referenceNumber: $inv->invoice_number,
            description: "Pembayaran AP {$inv->invoice_number}".($method ? " ({$method})" : ''),
            lines: [
                ['code' => '2100', 'debit' => $amount, 'memo' => "Pelunasan AP {$inv->invoice_number}"],
                ['code' => '1100', 'credit' => $amount, 'memo' => "Kas keluar AP {$inv->invoice_number}"],
            ]
        );

        $this->logIntegration(
            'IF-06',
            'FI',
            'MM',
            $inv->invoice_number,
            "Pembayaran AP {$inv->invoice_number} → Jurnal {$entry->entry_number} (Dr 2100 / Cr 1100) Rp ".number_format($amount, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'amount' => $amount]
        );

        return $entry;
    }

    /**
     * IF-06: MM Physical Inventory (Stock Opname) Variance -> FI Inventory Adjustment Journal
     * Keeps Trial Balance & Balance Sheet 100% balanced via 5200 Selisih Penyesuaian Stok (Opname)
     */
    public function postStockOpnameAdjustment(PhysicalInventory $opname): ?FiJournalEntry
    {
        $existing = FiJournalEntry::where('reference_type', 'OPNAME_ADJ')
            ->where('reference_number', $opname->doc_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        // Ensure 5200 exists even on pre-existing databases
        if (! isset($this->accountCache['5200'])) {
            $acc5200 = FiAccount::firstOrCreate(
                ['code' => '5200'],
                ['name' => 'Selisih Penyesuaian Stok (Opname)', 'type' => 'EXPENSE', 'normal_balance' => 'DEBIT']
            );
            $this->accountCache['5200'] = $acc5200;
        }

        $opname->loadMissing('items.material', 'location');
        $rmDelta = 0.0;
        $fgDelta = 0.0;

        foreach ($opname->items as $item) {
            $diffQty = round((float) $item->counted_qty - (float) $item->system_qty, 3);
            if (abs($diffQty) < 0.0001) {
                continue;
            }
            $mat = $item->material;
            $unitCost = (float) ($mat->standard_cost > 0 ? $mat->standard_cost : ($mat->making_charge + $mat->stone_value));
            $valDelta = round($diffQty * $unitCost, 2);
            if ($mat->type === 'FG') {
                $fgDelta = round($fgDelta + $valDelta, 2);
            } else {
                $rmDelta = round($rmDelta + $valDelta, 2);
            }
        }

        if (abs($rmDelta) < 0.01 && abs($fgDelta) < 0.01) {
            return null;
        }

        $lines = [];
        $netExpDelta = 0.0; // positive = loss (Debit 5200), negative = gain (Credit 5200)

        if (abs($rmDelta) >= 0.01) {
            if ($rmDelta > 0) {
                $lines[] = ['code' => '1300', 'debit' => $rmDelta, 'memo' => "Surplus Opname RM/SC {$opname->doc_number}"];
                $netExpDelta = round($netExpDelta - $rmDelta, 2);
            } else {
                $amt = abs($rmDelta);
                $lines[] = ['code' => '1300', 'credit' => $amt, 'memo' => "Susut/Selisih Opname RM/SC {$opname->doc_number}"];
                $netExpDelta = round($netExpDelta + $amt, 2);
            }
        }

        if (abs($fgDelta) >= 0.01) {
            if ($fgDelta > 0) {
                $lines[] = ['code' => '1320', 'debit' => $fgDelta, 'memo' => "Surplus Opname FG {$opname->doc_number}"];
                $netExpDelta = round($netExpDelta - $fgDelta, 2);
            } else {
                $amt = abs($fgDelta);
                $lines[] = ['code' => '1320', 'credit' => $amt, 'memo' => "Susut/Selisih Opname FG {$opname->doc_number}"];
                $netExpDelta = round($netExpDelta + $amt, 2);
            }
        }

        if ($netExpDelta > 0.01) {
            $lines[] = ['code' => '5200', 'debit' => $netExpDelta, 'memo' => "Beban Selisih Opname {$opname->doc_number} ({$opname->location?->code})"];
        } elseif ($netExpDelta < -0.01) {
            $lines[] = ['code' => '5200', 'credit' => abs($netExpDelta), 'memo' => "Koreksi Surplus Opname {$opname->doc_number} ({$opname->location?->code})"];
        }

        $entry = $this->postJournal(
            interfaceCode: 'IF-06',
            referenceType: 'OPNAME_ADJ',
            referenceNumber: $opname->doc_number,
            description: "Penyesuaian Stock Opname {$opname->doc_number} ({$opname->location?->code})",
            lines: $lines
        );

        $this->logIntegration(
            'IF-06',
            'MM',
            'FI',
            $opname->doc_number,
            "Stock Opname {$opname->doc_number} ({$opname->location?->code}) → Jurnal {$entry->entry_number} (Penyesuaian Persediaan Rp ".number_format($entry->total_debit, 0, ',', '.').')',
            ['journal_number' => $entry->entry_number, 'rm_delta' => $rmDelta, 'fg_delta' => $fgDelta]
        );

        return $entry;
    }

    /**
     * IF-06: MM Post-GR Supplier Return (Mov 122) -> FI Inventory & GR/IR Reversal
     */
    public function postSupplierReturn(Material $material, float $qty, string $refNumber, string $notes): ?FiJournalEntry
    {
        $unitCost = (float) ($material->standard_cost > 0 ? $material->standard_cost : ($material->making_charge + $material->stone_value));
        $amount = round($qty * $unitCost, 2);
        if ($amount <= 0) {
            return null;
        }

        $invAcc = $material->type === 'FG' ? '1320' : '1300';
        $entry = $this->postJournal(
            interfaceCode: 'IF-06',
            referenceType: 'GI_RETURN',
            referenceNumber: $refNumber,
            description: "Retur Pemasok (Mov 122) {$material->code} ({$qty} {$material->base_uom}) — {$notes}",
            lines: [
                ['code' => '2110', 'debit' => $amount, 'memo' => "Koreksi GR/IR Retur {$material->code}"],
                ['code' => $invAcc, 'credit' => $amount, 'memo' => "Pengurangan stok retur {$material->code}"],
            ]
        );

        $this->logIntegration(
            'IF-06',
            'MM',
            'FI',
            $refNumber,
            "Retur Pemasok {$material->code} ({$qty} {$material->base_uom}) → Jurnal {$entry->entry_number} (Dr 2110 / Cr {$invAcc}) Rp ".number_format($amount, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'amount' => $amount]
        );

        return $entry;
    }

    /**
     * IF-08: SD Billing Invoice -> FI Piutang Usaha (AR), Pendapatan & HPP
     */
    public function postBillingInvoice(BillingInvoice $invoice): ?FiJournalEntry
    {
        $amount = round((float) $invoice->total_amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $existing = FiJournalEntry::where('reference_type', 'SD_BILLING_REV')
            ->where('reference_number', $invoice->invoice_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        $revEntry = $this->postJournal(
            interfaceCode: 'IF-08',
            referenceType: 'SD_BILLING_REV',
            referenceNumber: $invoice->invoice_number,
            description: "Billing Invoice {$invoice->invoice_number} — Piutang Usaha & Pendapatan Penjualan",
            lines: [
                ['code' => '1200', 'debit' => $amount, 'memo' => "Piutang {$invoice->invoice_number}"],
                ['code' => '4100', 'credit' => $amount, 'memo' => "Pendapatan {$invoice->invoice_number}"],
            ]
        );

        // Calculate COGS from SO items standard_cost
        $invoice->loadMissing('salesOrder.items.material');
        $cogs = 0.0;
        if ($invoice->salesOrder) {
            foreach ($invoice->salesOrder->items as $item) {
                $unitCost = (float) ($item->material?->standard_cost ?? 0);
                $cogs = round($cogs + ($unitCost * (float) $item->qty), 2);
            }
        }

        $cogsEntry = null;
        if ($cogs > 0) {
            $cogsEntry = $this->postJournal(
                interfaceCode: 'IF-08',
                referenceType: 'SD_BILLING_COGS',
                referenceNumber: $invoice->invoice_number,
                description: "HPP Penjualan {$invoice->invoice_number} — Pengurangan Persediaan FG",
                lines: [
                    ['code' => '5100', 'debit' => $cogs, 'memo' => "HPP {$invoice->invoice_number}"],
                    ['code' => '1320', 'credit' => $cogs, 'memo' => "Keluar FG {$invoice->invoice_number}"],
                ]
            );
        }

        $this->logIntegration(
            'IF-08',
            'SD',
            'FI',
            $invoice->invoice_number,
            "Billing {$invoice->invoice_number} → Jurnal {$revEntry->entry_number}".($cogsEntry ? " & {$cogsEntry->entry_number}" : '').' (AR Rp '.number_format($amount, 0, ',', '.').', HPP Rp '.number_format($cogs, 0, ',', '.').')',
            ['rev_journal' => $revEntry->entry_number, 'cogs_journal' => $cogsEntry?->entry_number, 'revenue' => $amount, 'cogs' => $cogs]
        );

        return $revEntry;
    }

    /**
     * IF-08: Penerimaan Pelunasan Piutang (AR) -> Kas & Bank
     */
    public function postArPayment(BillingInvoice $invoice, float $amount, ?string $method = null): ?FiJournalEntry
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return null;
        }

        // Ensure invoice billing journal exists first
        if (! FiJournalEntry::where('reference_type', 'SD_BILLING_REV')->where('reference_number', $invoice->invoice_number)->exists()) {
            $this->postBillingInvoice($invoice);
        }

        $alreadyPosted = (float) FiJournalEntry::where('reference_type', 'AR_PAY')
            ->where('reference_number', $invoice->invoice_number)
            ->sum('total_debit');

        $remainingPostable = round((float) $invoice->total_amount - $alreadyPosted, 2);
        if ($remainingPostable <= 0.01) {
            return null;
        }

        $postAmount = min($amount, $remainingPostable);

        $entry = $this->postJournal(
            interfaceCode: 'IF-08',
            referenceType: 'AR_PAY',
            referenceNumber: $invoice->invoice_number,
            description: "Pelunasan Piutang AR {$invoice->invoice_number}".($method ? " ({$method})" : ''),
            lines: [
                ['code' => '1100', 'debit' => $postAmount, 'memo' => "Kas masuk AR {$invoice->invoice_number}"],
                ['code' => '1200', 'credit' => $postAmount, 'memo' => "Pelunasan piutang {$invoice->invoice_number}"],
            ]
        );

        $this->logIntegration(
            'IF-08',
            'FI',
            'SD',
            $invoice->invoice_number,
            "Pelunasan AR {$invoice->invoice_number} → Jurnal {$entry->entry_number} (Dr 1100 / Cr 1200) Rp ".number_format($postAmount, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'amount' => $postAmount]
        );

        return $entry;
    }

    /**
     * IF-07: PP Goods Issue RM to WIP
     */
    public function postSpkGoodsIssue(PpProductionOrder $spk, float $amount): ?FiJournalEntry
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $existing = FiJournalEntry::where('reference_type', 'SPK_GI')
            ->where('reference_number', $spk->spk_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        $entry = $this->postJournal(
            interfaceCode: 'IF-07',
            referenceType: 'SPK_GI',
            referenceNumber: $spk->spk_number,
            description: "GI Bahan Baku {$spk->spk_number} — RM/SC masuk ke Persediaan WIP",
            lines: [
                ['code' => '1310', 'debit' => $amount, 'memo' => "WIP Material {$spk->spk_number}"],
                ['code' => '1300', 'credit' => $amount, 'memo' => "Pemakaian RM {$spk->spk_number}"],
            ]
        );

        $this->logIntegration(
            'IF-07',
            'PP',
            'FI',
            $spk->spk_number,
            "GI Bahan Baku {$spk->spk_number} → Jurnal {$entry->entry_number} (Dr 1310 WIP / Cr 1300 RM) Rp ".number_format($amount, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'amount' => $amount]
        );

        return $entry;
    }

    /**
     * IF-07: PP Stage Labor Cost (R&D, Molding, Produksi) -> WIP & Utang Upah
     */
    public function postSpkLabor(PpProductionOrder $spk, string $stageCode, string $stageName, float $amount): ?FiJournalEntry
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $refType = 'SPK_LABOR_'.$stageCode;
        $existing = FiJournalEntry::where('reference_type', $refType)
            ->where('reference_number', $spk->spk_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        $entry = $this->postJournal(
            interfaceCode: 'IF-07',
            referenceType: $refType,
            referenceNumber: $spk->spk_number,
            description: "Biaya Tenaga Kerja {$stageName} {$spk->spk_number} — WIP & Utang Upah",
            lines: [
                ['code' => '1310', 'debit' => $amount, 'memo' => "Upah {$stageName} {$spk->spk_number}"],
                ['code' => '2300', 'credit' => $amount, 'memo' => "Utang Upah {$stageName} {$spk->spk_number}"],
            ]
        );

        $this->logIntegration(
            'IF-07',
            'PP',
            'FI',
            $spk->spk_number,
            "Tahap {$stageName} {$spk->spk_number} → Jurnal {$entry->entry_number} (Dr 1310 WIP / Cr 2300 Upah) Rp ".number_format($amount, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'stage' => $stageName, 'amount' => $amount]
        );

        return $entry;
    }

    /**
     * IF-07: PP Goods Receipt Finished Goods -> Persediaan FG & Kliring WIP
     */
    public function postSpkGoodsReceiptFg(PpProductionOrder $spk, float $totalCost, string $serialNumber): ?FiJournalEntry
    {
        $totalCost = round($totalCost, 2);
        if ($totalCost <= 0) {
            return null;
        }

        $existing = FiJournalEntry::where('reference_type', 'SPK_GR_FG')
            ->where('reference_number', $spk->spk_number)
            ->first();
        if ($existing) {
            return $existing;
        }

        $entry = $this->postJournal(
            interfaceCode: 'IF-07',
            referenceType: 'SPK_GR_FG',
            referenceNumber: $spk->spk_number,
            description: "GR Barang Jadi {$spk->spk_number} ({$serialNumber}) — WIP masuk ke Persediaan FG",
            lines: [
                ['code' => '1320', 'debit' => $totalCost, 'memo' => "Barang Jadi {$serialNumber}"],
                ['code' => '1310', 'credit' => $totalCost, 'memo' => "Kliring WIP {$spk->spk_number}"],
            ]
        );

        $this->logIntegration(
            'IF-07',
            'PP',
            'FI',
            $spk->spk_number,
            "GR FG {$spk->spk_number} ({$serialNumber}) → Jurnal {$entry->entry_number} (Dr 1320 FG / Cr 1310 WIP) Rp ".number_format($totalCost, 0, ',', '.'),
            ['journal_number' => $entry->entry_number, 'serial_number' => $serialNumber, 'amount' => $totalCost]
        );

        return $entry;
    }

    /**
     * Single aggregate query for all account balances (Trial Balance).
     */
    public function getTrialBalance(): array
    {
        $rows = DB::table('fi_accounts as a')
            ->leftJoin('fi_journal_lines as l', 'l.account_id', '=', 'a.id')
            ->select(
                'a.id',
                'a.code',
                'a.name',
                'a.type',
                'a.normal_balance',
                DB::raw('COALESCE(SUM(l.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(l.credit), 0) as total_credit')
            )
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type', 'a.normal_balance')
            ->orderBy('a.code')
            ->get();

        $accounts = [];
        $sumDebit = 0.0;
        $sumCredit = 0.0;
        $byCode = [];

        foreach ($rows as $row) {
            $debit = round((float) $row->total_debit, 2);
            $credit = round((float) $row->total_credit, 2);
            $balance = $row->normal_balance === 'DEBIT'
                ? round($debit - $credit, 2)
                : round($credit - $debit, 2);

            $sumDebit = round($sumDebit + $debit, 2);
            $sumCredit = round($sumCredit + $credit, 2);

            $item = [
                'id' => $row->id,
                'code' => $row->code,
                'name' => $row->name,
                'type' => $row->type,
                'normal_balance' => $row->normal_balance,
                'total_debit' => $debit,
                'total_credit' => $credit,
                'balance' => $balance,
            ];
            $accounts[] = $item;
            $byCode[$row->code] = $item;
        }

        return [
            'accounts' => $accounts,
            'by_code' => $byCode,
            'sum_debit' => $sumDebit,
            'sum_credit' => $sumCredit,
            'is_balanced' => abs($sumDebit - $sumCredit) < 0.01,
        ];
    }

    public function getFinancialStatements(): array
    {
        $tb = $this->getTrialBalance();
        $accounts = collect($tb['accounts']);

        $revenues = $accounts->where('type', 'REVENUE')->values();
        $expenses = $accounts->where('type', 'EXPENSE')->values();
        $totalRevenue = round((float) $revenues->sum('balance'), 2);
        $totalExpense = round((float) $expenses->sum('balance'), 2);
        $netProfit = round($totalRevenue - $totalExpense, 2);

        $assets = $accounts->where('type', 'ASSET')->values();
        $liabilities = $accounts->where('type', 'LIABILITY')->values();
        $equities = $accounts->where('type', 'EQUITY')->values();

        $totalAssets = round((float) $assets->sum('balance'), 2);
        $totalLiabilities = round((float) $liabilities->sum('balance'), 2);
        $totalEquityBase = round((float) $equities->sum('balance'), 2);
        $totalEquityWithProfit = round($totalEquityBase + $netProfit, 2);
        $totalLiabEquity = round($totalLiabilities + $totalEquityWithProfit, 2);

        return [
            'trial_balance' => $tb,
            'pnl' => [
                'revenues' => $revenues,
                'expenses' => $expenses,
                'total_revenue' => $totalRevenue,
                'total_expense' => $totalExpense,
                'net_profit' => $netProfit,
            ],
            'balance_sheet' => [
                'assets' => $assets,
                'liabilities' => $liabilities,
                'equities' => $equities,
                'total_assets' => $totalAssets,
                'total_liabilities' => $totalLiabilities,
                'total_equity_base' => $totalEquityBase,
                'current_earnings' => $netProfit,
                'total_equity' => $totalEquityWithProfit,
                'total_liab_equity' => $totalLiabEquity,
                'is_balanced' => abs($totalAssets - $totalLiabEquity) < 0.01,
            ],
        ];
    }

    public function getArAging(): array
    {
        $openInvoices = BillingInvoice::with(['customer', 'salesOrder'])
            ->where('ar_status', '!=', 'PAID')
            ->orderBy('due_date')
            ->get();

        $buckets = [
            '0_30' => ['label' => '0–30 Hari (Belum Jatuh Tempo / Baru)', 'amount' => 0.0, 'count' => 0],
            '31_60' => ['label' => '31–60 Hari', 'amount' => 0.0, 'count' => 0],
            '61_90' => ['label' => '61–90 Hari', 'amount' => 0.0, 'count' => 0],
            'gt_90' => ['label' => '> 90 Hari', 'amount' => 0.0, 'count' => 0],
        ];

        $today = now()->startOfDay();
        foreach ($openInvoices as $inv) {
            $outstanding = $inv->outstandingAmount();
            if ($outstanding <= 0) {
                continue;
            }
            $days = $inv->invoice_date ? max(0, (int) $inv->invoice_date->diffInDays($today)) : 0;
            if ($days <= 30) {
                $key = '0_30';
            } elseif ($days <= 60) {
                $key = '31_60';
            } elseif ($days <= 90) {
                $key = '61_90';
            } else {
                $key = 'gt_90';
            }
            $buckets[$key]['amount'] = round($buckets[$key]['amount'] + $outstanding, 2);
            $buckets[$key]['count']++;
        }

        return [
            'buckets' => $buckets,
            'total_outstanding' => round(collect($buckets)->sum('amount'), 2),
            'open_invoices' => $openInvoices,
        ];
    }
}
