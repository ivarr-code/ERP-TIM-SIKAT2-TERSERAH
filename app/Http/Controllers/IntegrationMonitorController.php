<?php

namespace App\Http\Controllers;

use App\Models\IntegrationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IntegrationMonitorController extends Controller
{
    public function index(Request $request): View
    {
        $interfaces = [
            'IF-01' => ['name' => 'Sales Order → MRP Demand', 'from' => 'SD', 'to' => 'PP', 'desc' => 'Pesanan pelanggan di VA01 otomatis terbaca sebagai permintaan produksi di MRP (MD02).'],
            'IF-02' => ['name' => 'Promise Date & Status SPK', 'from' => 'PP', 'to' => 'SD', 'desc' => 'Hasil MRP & progres SPK menyinkronkan Promise Date dan status produksi ke Sales Order & Document Flow.'],
            'IF-03' => ['name' => 'Cek Stok MMBE Real-Time', 'from' => 'MM', 'to' => 'PP', 'desc' => 'MRP membaca stok FG & bahan baku secara langsung dari tabel stock_balances (MMBE).'],
            'IF-04' => ['name' => 'Auto Purchase Requisition', 'from' => 'PP', 'to' => 'MM', 'desc' => 'Kekurangan bahan baku hasil MRP otomatis menerbitkan PR (PP_MRP) di antrean Approval MM.'],
            'IF-05' => ['name' => 'GI Bahan Baku & GR FG', 'from' => 'PP', 'to' => 'MM', 'desc' => 'Eksekusi SPK memotong stok RM (GI_PP) dan menerbitkan batch/serial Barang Jadi (GR_PP_FG) di MMBE.'],
            'IF-06' => ['name' => 'GR/IR, 3-Way Match & AP', 'from' => 'MM', 'to' => 'FI', 'desc' => 'GR PO mencatat GR/IR Clearing, MIRO membentuk Utang Usaha (AP), dan pembayaran AP memotong Kas.'],
            'IF-07' => ['name' => 'WIP, Upah & Nilai FG', 'from' => 'PP', 'to' => 'FI', 'desc' => 'GI bahan baku, upah R&D/Molding/Produksi, dan GR barang jadi langsung membentuk jurnal WIP & Persediaan FG.'],
            'IF-08' => ['name' => 'Billing AR, HPP & Pelunasan', 'from' => 'SD', 'to' => 'FI', 'desc' => 'VF01 menerbitkan jurnal Piutang/Pendapatan/HPP; pelunasan AR memperbarui Kas & status Lunas di SD.'],
        ];

        $counts = DB::table('integration_logs')
            ->select('interface_code', DB::raw('COUNT(*) as total'))
            ->groupBy('interface_code')
            ->pluck('total', 'interface_code');

        $query = IntegrationLog::query();
        if ($request->filled('interface') && $request->interface !== 'ALL') {
            $query->where('interface_code', $request->interface);
        }

        $logs = $query->orderByDesc('id')->paginate(25)->withQueryString();

        return view('integration.monitor', compact('interfaces', 'counts', 'logs'));
    }
}
