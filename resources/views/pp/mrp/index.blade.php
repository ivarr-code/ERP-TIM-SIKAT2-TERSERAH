@extends('layouts.erp')

@section('title', 'MRP & Jadwal Produksi')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Production Planning (PP)</span>
    <span>/</span>
    <span>MRP &amp; Jadwal</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-slate-900">MRP &amp; Jadwal Produksi</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('pp.bom.index') }}" class="erp-btn-secondary">BOM &amp; Routing</a>
            <a href="{{ route('pp.spk.index') }}" class="erp-btn-pp">Lihat SPK (CO01) →</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-5">
        @forelse($salesOrders as $so)
            @php
                $primaryItem = $so->items->first();
                $fgMat = $primaryItem?->material;
                $fgStock = $fgMat ? (float) ($liveStockByMaterial[$fgMat->id] ?? 0) : 0;
                $hasBom = $fgMat && $activeBomByFg->has($fgMat->id);
                $plan = $so->pp_mrp_plan_json;
                $existingSpk = $so->productionOrders->first();
            @endphp
            <div class="erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('sd.so.show', $so) }}" class="font-mono text-sm font-bold text-blue-700 hover:underline">{{ $so->so_number }}</a>
                        <span class="text-sm font-semibold text-slate-800">{{ $so->customer->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $so->status === 'PAID' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">{{ $so->status }}</span>
                        @if($so->pp_promise_date)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-violet-100 text-violet-800 font-mono">
                                Promise: {{ $so->pp_promise_date->format('d M Y') }}
                            </span>
                        @endif
                        @if($so->pp_status)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-100 text-amber-800">{{ $so->pp_status }}</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if($so->status === 'OPEN')
                            <form action="{{ route('pp.mrp.run', $so) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="auto_create_pr" value="1">
                                <button type="submit" class="erp-btn-pp text-xs py-1.5 px-3" @disabled(! $hasBom)>
                                    {{ $plan ? 'Hitung Ulang MRP' : 'Jalankan MRP' }}
                                </button>
                            </form>

                            @if($plan && ! $existingSpk && ($plan['need_qty'] ?? 0) > 0)
                                <form action="{{ route('pp.mrp.create-spk', $so) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="erp-btn-mm text-xs py-1.5 px-3">
                                        + Buat SPK ({{ \App\Support\ErpFormat::qty($plan['need_qty']) }} pcs)
                                    </button>
                                </form>
                            @endif
                        @endif

                        @if($existingSpk)
                            <a href="{{ route('pp.spk.index') }}" class="erp-btn-secondary text-xs py-1.5 px-3 font-mono">
                                {{ $existingSpk->spk_number }} ({{ $existingSpk->statusLabel() }})
                            </a>
                        @endif
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <div class="text-slate-500">Produk Diminta (IF-01)</div>
                            <div class="font-semibold text-slate-900 mt-0.5">{{ $fgMat?->code }} · {{ \App\Support\ErpFormat::qty($primaryItem?->qty ?? 0) }} {{ $fgMat?->base_uom }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <div class="text-slate-500">Stok FG Live MMBE (IF-03)</div>
                            <div class="font-mono font-bold text-emerald-700 mt-0.5">{{ \App\Support\ErpFormat::qty($fgStock) }} {{ $fgMat?->base_uom }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <div class="text-slate-500">BOM Aktif</div>
                            <div class="font-mono font-semibold mt-0.5 {{ $hasBom ? 'text-violet-700' : 'text-rose-600' }}">
                                {{ $hasBom ? $activeBomByFg[$fgMat->id] : 'Belum aktif (CS01)' }}
                            </div>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <div class="text-slate-500">Kebutuhan Produksi</div>
                            <div class="font-mono font-bold text-slate-900 mt-0.5">
                                {{ \App\Support\ErpFormat::qty($plan['need_qty'] ?? max(0, ($primaryItem?->qty ?? 0) - $fgStock)) }} {{ $fgMat?->base_uom }}
                            </div>
                        </div>
                    </div>

                    @if($plan && ! empty($plan['materials']))
                        <div class="overflow-x-auto border border-slate-200 rounded-lg">
                            <table class="w-full erp-table text-left">
                                <thead>
                                    <tr>
                                        <th>Komponen RM/SC</th>
                                        <th class="text-right">Butuh</th>
                                        <th class="text-right">On-Hand MMBE</th>
                                        <th class="text-right">Reserved SPK</th>
                                        <th class="text-right">Tersedia</th>
                                        <th class="text-right">Shortage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($plan['materials'] as $m)
                                        <tr>
                                            <td>
                                                <span class="font-mono font-semibold text-slate-800">{{ $m['material_code'] }}</span>
                                                <span class="text-xs text-slate-500 ml-1">{{ $m['material_name'] }}</span>
                                            </td>
                                            <td class="text-right font-mono tabular-nums">{{ \App\Support\ErpFormat::qty($m['required']) }} {{ $m['uom'] }}</td>
                                            <td class="text-right font-mono tabular-nums">{{ \App\Support\ErpFormat::qty($m['on_hand']) }}</td>
                                            <td class="text-right font-mono tabular-nums text-slate-400">{{ \App\Support\ErpFormat::qty($m['reserved']) }}</td>
                                            <td class="text-right font-mono tabular-nums text-emerald-700 font-semibold">{{ \App\Support\ErpFormat::qty($m['available']) }}</td>
                                            <td class="text-right font-mono tabular-nums font-bold {{ $m['shortage'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                                {{ $m['shortage'] > 0 ? \App\Support\ErpFormat::qty($m['shortage']).' '.$m['uom'] : 'Cukup' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if(! empty($plan['pr_number']))
                            <div class="flex items-center justify-between px-4 py-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                <span><strong>IF-04 PP→MM:</strong> Auto PR <strong class="font-mono">{{ $plan['pr_number'] }}</strong> telah dibuat untuk menutup shortage bahan baku.</span>
                                <a href="{{ route('mm.pr.index') }}" class="font-semibold text-amber-800 underline">Buka PR di MM →</a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="erp-card p-10 text-center text-sm text-slate-400">Belum ada Sales Order aktif untuk dijalankan MRP.</div>
        @endforelse

        <div>{{ $salesOrders->links() }}</div>
    </div>
@endsection
