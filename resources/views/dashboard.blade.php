@extends('layouts.erp')

@section('title', 'Beranda')

@section('breadcrumb')
    <span class="font-semibold text-white">Beranda</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 tracking-tight">Halo, {{ explode(' ', auth()->user()->name)[0] }}</h1>
        </div>

        {{-- Both Daily Metal Prices Side-by-Side --}}
        <a href="{{ route('sd.pricing.index') }}"
           class="inline-flex flex-wrap items-center gap-3 px-4 py-2 rounded-full bg-white border border-slate-200/90 shadow-sm hover:border-amber-400 transition text-xs">
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                <span class="text-slate-600 font-medium">Emas 999:</span>
                <strong class="font-mono text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($metalPrices['gold']->price_per_gram ?? 0) }}/g</strong>
            </span>
            <span class="h-3.5 w-px bg-slate-200"></span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                <span class="text-slate-600 font-medium">Perak 999:</span>
                <strong class="font-mono text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($metalPrices['silver']->price_per_gram ?? 0) }}/g</strong>
            </span>
        </a>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- ROW 1 — 4-MODULE EXECUTIVE KPI GRID (MM, SD, PP, FI) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
            {{-- MM: Nilai Stok --}}
            <a href="{{ route('mm.stock.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-emerald-500 p-4 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-500">Nilai Stok (MM)</span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700">MM</span>
                </div>
                <div class="mt-2.5 font-display text-lg font-bold text-slate-900 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($totalStockValue) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $openPoCount }} PO Aktif · <span class="text-rose-600 font-semibold">{{ $overduePos->count() }} Telat</span></div>
            </a>

            {{-- SD: Penjualan Hari Ini --}}
            <a href="{{ route('sd.so.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-blue-600 p-4 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-500">Penjualan Hari Ini</span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700">SD</span>
                </div>
                <div class="mt-2.5 font-display text-lg font-bold text-slate-900 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($todaySales) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $pendingDeliveryCount }} Delivery menunggu PGI</div>
            </a>

            {{-- PP: SPK Aktif & MRP --}}
            <a href="{{ route('pp.spk.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-violet-600 p-4 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-500">SPK Aktif / MRP</span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-violet-50 text-violet-700">PP</span>
                </div>
                <div class="mt-2.5 font-display text-lg font-bold text-slate-900 tabular-nums tracking-tight">
                    {{ $spkActiveCount }} <span class="text-xs font-normal text-slate-400">SPK</span>
                </div>
                <div class="text-[11px] text-violet-700 font-medium mt-1">{{ $mrpUnplannedCount }} SO belum MRP</div>
            </a>

            {{-- FI: Saldo Kas & Bank --}}
            <a href="{{ route('fi.reports.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-teal-600 p-4 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-500">Kas &amp; Bank (1100)</span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-teal-50 text-teal-700">FI</span>
                </div>
                <div class="mt-2.5 font-display text-lg font-bold text-teal-700 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($cashBalance) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $journalCount }} Jurnal otomatis</div>
            </a>

            {{-- FI/SD: Piutang AR --}}
            <a href="{{ route('fi.arap.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-amber-500 p-4 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-500">Piutang AR Terbuka</span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">AR</span>
                </div>
                <div class="mt-2.5 font-display text-lg font-bold text-slate-900 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($totalArOutstanding) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $arUnpaidCount }} Invoice belum lunas</div>
            </a>

            {{-- FI/MM: Utang AP & GR/IR --}}
            <a href="{{ route('fi.arap.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-rose-500 p-4 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-500">Utang AP &amp; GR/IR</span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-50 text-rose-700">AP</span>
                </div>
                <div class="mt-2.5 font-display text-lg font-bold text-slate-900 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($apGrirBalance) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Akun 2100 + 2110</div>
            </a>
        </section>

        {{-- ROW 2 — MULAI TRANSAKSI (4-MODULE SHORTCUTS) --}}
        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Mulai Transaksi</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- SD: Penjualan / POS --}}
                <a href="{{ route('sd.so.create') }}"
                   class="group bg-blue-50/50 hover:bg-blue-50 border border-blue-200/80 border-t-4 border-t-blue-600 rounded-xl p-4 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-lg bg-blue-600 text-white flex items-center justify-center shadow-xs shrink-0 font-mono text-xs font-bold">SD</span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-blue-700 truncate">Penjualan / POS</div>
                            <div class="text-xs text-slate-600 truncate">Sales Order (VA01)</div>
                        </div>
                    </div>
                </a>

                {{-- MM: Terima Barang --}}
                <a href="{{ route('mm.migo.index') }}"
                   class="group bg-emerald-50/50 hover:bg-emerald-50 border border-emerald-200/80 border-t-4 border-t-emerald-500 rounded-xl p-4 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shadow-xs shrink-0 font-mono text-xs font-bold">MM</span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-emerald-700 truncate">Terima Barang (GR)</div>
                            <div class="text-xs text-slate-600 truncate">PO &amp; STO (MIGO)</div>
                        </div>
                    </div>
                </a>

                {{-- PP: MRP & SPK --}}
                <a href="{{ route('pp.mrp.index') }}"
                   class="group bg-violet-50/50 hover:bg-violet-50 border border-violet-200/80 border-t-4 border-t-violet-600 rounded-xl p-4 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-lg bg-violet-600 text-white flex items-center justify-center shadow-xs shrink-0 font-mono text-xs font-bold">PP</span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-violet-700 truncate">MRP &amp; Produksi</div>
                            <div class="text-xs text-slate-600 truncate">Hitung MRP &amp; SPK</div>
                        </div>
                    </div>
                </a>

                {{-- FI: Laporan Keuangan --}}
                <a href="{{ route('fi.reports.index') }}"
                   class="group bg-teal-50/50 hover:bg-teal-50 border border-teal-200/80 border-t-4 border-t-teal-600 rounded-xl p-4 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-lg bg-teal-600 text-white flex items-center justify-center shadow-xs shrink-0 font-mono text-xs font-bold">FI</span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-teal-700 truncate">Laporan Keuangan</div>
                            <div class="text-xs text-slate-600 truncate">Neraca, L/R &amp; Jurnal</div>
                        </div>
                    </div>
                </a>
            </div>
        </section>

        {{-- ROW 3 — WORK CENTER UTILIZATION + LATEST INTEGRATION LOGS --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Left: Work Center Weekly Utilization --}}
            <div class="lg:col-span-5 erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Utilisasi Work Center (PP)</h2>
                    <a href="{{ route('pp.bom.index') }}" class="text-xs font-semibold text-violet-700 hover:underline">Kelola</a>
                </div>
                <div class="p-5 space-y-4">
                    @foreach($wcLoads as $wc)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-slate-800">{{ $wc['name'] }}</span>
                                <span class="font-mono text-slate-500">{{ $wc['load_hours'] }} / {{ $wc['capacity_hours'] }} jam ({{ $wc['pct'] }}%)</span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $wc['pct'] > 85 ? 'bg-rose-500' : 'bg-violet-600' }}" style="width: {{ max(3, $wc['pct']) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Right: Latest Live Cross-Module Integration Logs --}}
            <div class="lg:col-span-7 erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Log Integrasi Real-Time (IF-01..IF-08)</h2>
                    <a href="{{ route('integration.monitor') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Semua</a>
                </div>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
                    @forelse($latestLogs as $log)
                        <div class="px-5 py-3 flex items-start justify-between gap-3 text-xs hover:bg-slate-50/70">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <span class="font-mono text-[10.5px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800 shrink-0">{{ $log->interface_code }}</span>
                                <div class="min-w-0">
                                    <div class="font-medium text-slate-800 truncate">{{ $log->summary }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $log->source_module }} → {{ $log->target_module }} · {{ $log->reference_number }}</div>
                                </div>
                            </div>
                            <span class="text-[10.5px] text-slate-400 font-mono shrink-0">{{ $log->created_at?->format('H:i') }}</span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-400">Belum ada log integrasi.</div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- ROW 4 — PERLU TINDAKAN & STOK KRITIS --}}
        @php
            $todos = [];

            if ($mrpUnplannedCount > 0) {
                $todos[] = [
                    'dot' => 'bg-violet-600',
                    'btnClass' => 'bg-violet-600 hover:bg-violet-700 text-white',
                    'title' => "{$mrpUnplannedCount} Sales Order Belum Dijalankan MRP",
                    'sub' => 'Hitung kebutuhan RM, Auto PR & Promise Date (MD02)',
                    'btn' => 'Jalankan MRP',
                    'url' => route('pp.mrp.index'),
                ];
            }

            if ($pendingPrCount > 0) {
                $todos[] = [
                    'dot' => 'bg-amber-500',
                    'btnClass' => 'bg-amber-500 hover:bg-amber-600 text-white',
                    'title' => "{$pendingPrCount} PR Menunggu Persetujuan",
                    'sub' => 'Perlu disetujui Manager sebelum menjadi PO',
                    'btn' => 'Review',
                    'url' => route('mm.pr.index', ['status' => 'PENDING_APPROVAL']),
                ];
            }

            if ($overduePos->isNotEmpty()) {
                $firstOverdue = $overduePos->first();
                $todos[] = [
                    'dot' => 'bg-rose-500',
                    'btnClass' => 'bg-rose-500 hover:bg-rose-600 text-white',
                    'title' => "{$overduePos->count()} PO Terlambat",
                    'sub' => "{$firstOverdue->po_number} • {$firstOverdue->supplier->name} (telat {$firstOverdue->daysOverdue()} hari)",
                    'btn' => 'Lihat',
                    'url' => route('mm.po.index', ['filter' => 'overdue']),
                ];
            }

            foreach ($stoInTransit as $sto) {
                $todos[] = [
                    'dot' => 'bg-blue-600',
                    'btnClass' => 'bg-blue-600 hover:bg-blue-700 text-white',
                    'title' => "STO Dalam Perjalanan ke {$sto->toLocation->name}",
                    'sub' => "{$sto->sto_number} • {$sto->fromLocation->code} → {$sto->toLocation->code}",
                    'btn' => 'Terima Barang',
                    'url' => route('mm.migo.index', ['tab' => 'gr_sto', 'sto_id' => $sto->id]),
                ];
            }

            if ($pendingDeliveryCount > 0) {
                $todos[] = [
                    'dot' => 'bg-blue-600',
                    'btnClass' => 'bg-blue-600 hover:bg-blue-700 text-white',
                    'title' => "{$pendingDeliveryCount} Pengiriman Menunggu PGI",
                    'sub' => 'Picking barcode & Post Goods Issue',
                    'btn' => 'Proses',
                    'url' => route('sd.delivery.index'),
                ];
            }

            if ($pendingOpnameCount > 0) {
                $todos[] = [
                    'dot' => 'bg-amber-500',
                    'btnClass' => 'bg-amber-500 hover:bg-amber-600 text-white',
                    'title' => "{$pendingOpnameCount} Stock Opname Perlu Approval",
                    'sub' => 'Persetujuan penyesuaian stok',
                    'btn' => 'Review',
                    'url' => route('mm.opname.index'),
                ];
            }

            if ($arUnpaidCount > 0) {
                $todos[] = [
                    'dot' => 'bg-teal-600',
                    'btnClass' => 'bg-teal-600 hover:bg-teal-700 text-white',
                    'title' => "{$arUnpaidCount} Invoice Belum Lunas",
                    'sub' => 'Total piutang '.\App\Support\ErpFormat::rupiah($totalArOutstanding),
                    'btn' => 'Catat Bayar',
                    'url' => route('fi.arap.index'),
                ];
            }
        @endphp

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Left Panel: Perlu Tindakan --}}
            <div class="{{ $lowStockMaterials->isNotEmpty() ? 'lg:col-span-7' : 'lg:col-span-12' }} erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Perlu Tindakan</h2>
                    <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full">{{ count($todos) }} Tugas</span>
                </div>

                @if(empty($todos))
                    <div class="p-10 text-center text-sm text-slate-400">
                        Semua tugas selesai — tidak ada item tertunda.
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($todos as $todo)
                            <div class="px-6 py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50/70 transition">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $todo['dot'] }} mt-1.5 shrink-0"></span>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $todo['title'] }}</div>
                                        <div class="text-xs text-slate-500 truncate mt-0.5">{{ $todo['sub'] }}</div>
                                    </div>
                                </div>
                                <a href="{{ $todo['url'] }}"
                                   class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold shadow-xs transition shrink-0 {{ $todo['btnClass'] }}">
                                    {{ $todo['btn'] }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Panel: Stok Di Bawah Minimum --}}
            @if($lowStockMaterials->isNotEmpty())
                <div class="lg:col-span-5 erp-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Stok Di Bawah Minimum</h2>
                        <span class="text-xs font-semibold text-rose-600 bg-rose-50 px-2.5 py-0.5 rounded-full">! Kritis</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($lowStockMaterials->take(6) as $m)
                            <div class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-900 truncate">{{ $m->name }}</div>
                                    <div class="text-[11.5px] text-slate-500 font-mono mt-0.5">
                                        Stok <span class="text-rose-600 font-semibold">{{ \App\Support\ErpFormat::qty($m->total_available) }}</span>
                                        <span class="text-slate-400">/ Min {{ \App\Support\ErpFormat::qty($m->min_stock) }} {{ $m->base_uom }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('mm.pr.create', ['material_id' => $m->id, 'source_type' => 'LOW_STOCK']) }}"
                                   class="text-xs font-semibold text-blue-600 hover:underline shrink-0">
                                    + PR
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection
