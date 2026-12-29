<?php

namespace Database\Seeders;

use App\Models\BillingInvoice;
use App\Models\FiAccount;
use App\Models\GoodsReceipt;
use App\Models\Material;
use App\Models\PpBom;
use App\Models\PpBomItem;
use App\Models\PpRouting;
use App\Models\PpWorkCenter;
use App\Models\SalesOrder;
use App\Models\User;
use App\Services\FiAccountingService;
use Illuminate\Database\Seeder;

class PpFiSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $fiService = app(FiAccountingService::class);

        // 1. PP WORK CENTERS (exact specs from PP module)
        $wcRd = PpWorkCenter::create([
            'code' => 'WC-RD',
            'name' => 'R&D (Desain & CAD)',
            'weekly_capacity_hours' => 80,
            'hourly_rate' => 60000,
            'lead_time_days' => 1,
            'is_active' => true,
        ]);
        $wcMld = PpWorkCenter::create([
            'code' => 'WC-MLD',
            'name' => 'Molding (Casting & Wax)',
            'weekly_capacity_hours' => 120,
            'hourly_rate' => 50000,
            'lead_time_days' => 2,
            'is_active' => true,
        ]);
        $wcPrd = PpWorkCenter::create([
            'code' => 'WC-PRD',
            'name' => 'Produksi (Setting & Finishing)',
            'weekly_capacity_hours' => 200,
            'hourly_rate' => 45000,
            'lead_time_days' => 3,
            'is_active' => true,
        ]);

        // 2. PP BOMs linked directly to existing MM Materials
        $materials = Material::all()->keyBy('code');

        if (isset($materials['FG-CNC-750'], $materials['RM-EMS-999'], $materials['RM-PRK-999'], $materials['RM-BTU-ZRC'])) {
            $bomCnc = PpBom::create([
                'code' => 'BOM-CNC-001',
                'finished_material_id' => $materials['FG-CNC-750']->id,
                'version' => 'v1',
                'is_active' => true,
                'total_weight_gram' => 3.650,
                'notes' => 'Resep standar Cincin Berlian Solitaire 18K (Emas 24K + Perak + Batu Zirkon).',
            ]);
            PpBomItem::create(['bom_id' => $bomCnc->id, 'component_material_id' => $materials['RM-EMS-999']->id, 'qty_per_unit' => 3.2, 'uom' => 'gram']);
            PpBomItem::create(['bom_id' => $bomCnc->id, 'component_material_id' => $materials['RM-PRK-999']->id, 'qty_per_unit' => 0.4, 'uom' => 'gram']);
            PpBomItem::create(['bom_id' => $bomCnc->id, 'component_material_id' => $materials['RM-BTU-ZRC']->id, 'qty_per_unit' => 1.0, 'uom' => 'butir']);
            $bomCnc->recalculateTotalWeight();

            $this->seedDefaultRoutings($materials['FG-CNC-750']->id, $wcRd, $wcMld, $wcPrd);
        }

        if (isset($materials['FG-GLG-700'], $materials['RM-PRK-999'], $materials['RM-EMS-999'])) {
            $bomGlg = PpBom::create([
                'code' => 'BOM-GLG-001',
                'finished_material_id' => $materials['FG-GLG-700']->id,
                'version' => 'v0-sample',
                'is_active' => false,
                'total_weight_gram' => 18.500,
                'notes' => 'Contoh BOM non-aktif Gelang Bangle 16K — dapat diaktifkan dengan 1 klik di menu BOM.',
            ]);
            PpBomItem::create(['bom_id' => $bomGlg->id, 'component_material_id' => $materials['RM-PRK-999']->id, 'qty_per_unit' => 18.0, 'uom' => 'gram']);
            PpBomItem::create(['bom_id' => $bomGlg->id, 'component_material_id' => $materials['RM-EMS-999']->id, 'qty_per_unit' => 0.5, 'uom' => 'gram']);
            $bomGlg->recalculateTotalWeight();

            $this->seedDefaultRoutings($materials['FG-GLG-700']->id, $wcRd, $wcMld, $wcPrd);
        }

        if (isset($materials['FG-KLG-750'], $materials['RM-EMS-999'], $materials['SC-KAI-750'])) {
            $bomKlg = PpBom::create([
                'code' => 'BOM-KLG-001',
                'finished_material_id' => $materials['FG-KLG-750']->id,
                'version' => 'v1',
                'is_active' => true,
                'total_weight_gram' => 8.200,
                'notes' => 'Resep Kalung Rantai Italia 18K (Emas 24K + Pengait Kalung 18K).',
            ]);
            PpBomItem::create(['bom_id' => $bomKlg->id, 'component_material_id' => $materials['RM-EMS-999']->id, 'qty_per_unit' => 7.0, 'uom' => 'gram']);
            PpBomItem::create(['bom_id' => $bomKlg->id, 'component_material_id' => $materials['SC-KAI-750']->id, 'qty_per_unit' => 1.0, 'uom' => 'pcs']);
            $bomKlg->recalculateTotalWeight();

            $this->seedDefaultRoutings($materials['FG-KLG-750']->id, $wcRd, $wcMld, $wcPrd);
        }

        if (isset($materials['FG-ANT-925'], $materials['RM-PRK-999'], $materials['RM-BTU-ZRC'])) {
            $bomAnt = PpBom::create([
                'code' => 'BOM-ANT-001',
                'finished_material_id' => $materials['FG-ANT-925']->id,
                'version' => 'v1',
                'is_active' => true,
                'total_weight_gram' => 5.100,
                'notes' => 'Resep Anting Perak Zirkon 925.',
            ]);
            PpBomItem::create(['bom_id' => $bomAnt->id, 'component_material_id' => $materials['RM-PRK-999']->id, 'qty_per_unit' => 5.0, 'uom' => 'gram']);
            PpBomItem::create(['bom_id' => $bomAnt->id, 'component_material_id' => $materials['RM-BTU-ZRC']->id, 'qty_per_unit' => 2.0, 'uom' => 'butir']);
            $bomAnt->recalculateTotalWeight();

            $this->seedDefaultRoutings($materials['FG-ANT-925']->id, $wcRd, $wcMld, $wcPrd);
        }

        // 3. FI CHART OF ACCOUNTS (Exact 11 CoA)
        $coa = [
            ['code' => '1100', 'name' => 'Kas & Bank', 'type' => 'ASSET', 'normal_balance' => 'DEBIT'],
            ['code' => '1200', 'name' => 'Piutang Usaha (AR)', 'type' => 'ASSET', 'normal_balance' => 'DEBIT'],
            ['code' => '1300', 'name' => 'Persediaan RM/SC', 'type' => 'ASSET', 'normal_balance' => 'DEBIT'],
            ['code' => '1310', 'name' => 'Persediaan WIP', 'type' => 'ASSET', 'normal_balance' => 'DEBIT'],
            ['code' => '1320', 'name' => 'Persediaan FG', 'type' => 'ASSET', 'normal_balance' => 'DEBIT'],
            ['code' => '2100', 'name' => 'Utang Usaha (AP)', 'type' => 'LIABILITY', 'normal_balance' => 'CREDIT'],
            ['code' => '2110', 'name' => 'GR/IR Clearing', 'type' => 'LIABILITY', 'normal_balance' => 'CREDIT'],
            ['code' => '2300', 'name' => 'Utang Upah Produksi', 'type' => 'LIABILITY', 'normal_balance' => 'CREDIT'],
            ['code' => '3100', 'name' => 'Modal Disetor', 'type' => 'EQUITY', 'normal_balance' => 'CREDIT'],
            ['code' => '4100', 'name' => 'Pendapatan Penjualan', 'type' => 'REVENUE', 'normal_balance' => 'CREDIT'],
            ['code' => '5100', 'name' => 'Harga Pokok Penjualan (HPP)', 'type' => 'EXPENSE', 'normal_balance' => 'DEBIT'],
            ['code' => '5200', 'name' => 'Selisih Penyesuaian Stok (Opname)', 'type' => 'EXPENSE', 'normal_balance' => 'DEBIT'],
        ];
        foreach ($coa as $acc) {
            FiAccount::create($acc);
        }

        // 4. BALANCED OPENING & SEEDED TRANSACTION JOURNALS
        // Opening balance matches seeded inventory before GR-2612-0001 and SO-2612-0001
        // RM/SC opening (ex GR-2612-0001): 40*1.750.000 + 800*21.000 + 200*150.000 = 116.800.000
        // FG opening (incl. 1 CNC & 2 ANT sold in SO-2612-0001): 7*8.650.000 + 7*9.800.000 + 5*10.900.000 + 17*510.000 = 192.320.000
        // Cash opening: 1.000.000.000 -> Total Modal = 1.309.120.000
        $fiService->postJournal(
            interfaceCode: 'INIT',
            referenceType: 'OPENING',
            referenceNumber: 'OPEN-BAL-2026',
            description: 'Saldo Awal Neraca PT Megah Abadi (Kas, Persediaan Awal RM/SC & FG, Modal Disetor)',
            lines: [
                ['code' => '1100', 'debit' => 1000000000, 'memo' => 'Saldo awal Kas & Bank'],
                ['code' => '1300', 'debit' => 116800000, 'memo' => 'Saldo awal Persediaan RM/SC'],
                ['code' => '1320', 'debit' => 192320000, 'memo' => 'Saldo awal Persediaan FG'],
                ['code' => '3100', 'credit' => 1309120000, 'memo' => 'Modal Disetor PT Megah Abadi'],
            ],
            entryDate: now()->subDays(10)->toDateString(),
            userId: $admin?->id
        );

        // Seeded GR-2612-0001 (IF-06: 250g Emas 24K @ 1.480.000 = 370.000.000)
        $grEms = GoodsReceipt::where('gr_number', 'GR-2612-0001')->first();
        if ($grEms) {
            $fiService->postGrIr($grEms, 370000000);
        }

        // Seeded Paid Billing Invoice INV-2612-0001 (IF-08: AR + Revenue + HPP + Cash Payment)
        $invPaid = BillingInvoice::with('salesOrder.items.material')->where('invoice_number', 'INV-2612-0001')->first();
        if ($invPaid) {
            $fiService->postBillingInvoice($invPaid);
            $fiService->postArPayment($invPaid, (float) $invPaid->paid_amount, $invPaid->payment_method);
        }

        // Initial IF-01 & IF-03 integration logs for seeded open SO-2612-0002
        $soOpen = SalesOrder::where('so_number', 'SO-2612-0002')->first();
        if ($soOpen) {
            $fiService->logIntegration(
                'IF-01',
                'SD',
                'PP',
                $soOpen->so_number,
                "Sales Order {$soOpen->so_number} (10 pcs FG-CNC-750 — Butik Aura Jewels) siap dijalankan MRP",
                ['so_number' => $soOpen->so_number, 'total_amount' => $soOpen->total_amount]
            );
        }

        $fiService->logIntegration(
            'IF-03',
            'MM',
            'PP',
            'MMBE-SYNC',
            'Sinkronisasi native 12 lot stok MMBE & 4 BOM aktif siap dipakai langsung oleh modul PP & FI',
            ['mode' => 'native-laravel-postgres']
        );
    }

    private function seedDefaultRoutings(int $fgMaterialId, PpWorkCenter $wcRd, PpWorkCenter $wcMld, PpWorkCenter $wcPrd): void
    {
        PpRouting::create([
            'finished_material_id' => $fgMaterialId,
            'step_order' => 1,
            'work_center_id' => $wcRd->id,
            'operation_name' => 'R&D — Desain 3D CAD & Validasi Kadar',
            'hours_per_unit' => 0.300,
            'labor_cost_per_unit' => 18000,
        ]);
        PpRouting::create([
            'finished_material_id' => $fgMaterialId,
            'step_order' => 2,
            'work_center_id' => $wcMld->id,
            'operation_name' => 'Molding — Pembuatan Lilin & Casting Logam',
            'hours_per_unit' => 0.400,
            'labor_cost_per_unit' => 20000,
        ]);
        PpRouting::create([
            'finished_material_id' => $fgMaterialId,
            'step_order' => 3,
            'work_center_id' => $wcPrd->id,
            'operation_name' => 'Produksi — Pasang Batu, Polishing & QC XRF',
            'hours_per_unit' => 0.600,
            'labor_cost_per_unit' => 27000,
        ]);
    }
}
