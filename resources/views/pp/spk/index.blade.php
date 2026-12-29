@extends('layouts.erp')

@section('title', 'SPK / Production Order')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Production Planning (PP)</span>
    <span>/</span>
    <span>SPK / Produksi</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-slate-900">SPK / Production Order</h1>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-violet-100 text-violet-800">{{ $activeCount }} Aktif</span>
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">{{ $completedCount }} Selesai</span>
            <a href="{{ route('pp.mrp.index') }}" class="erp-btn-pp">+ Buat SPK dari MRP</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-5">
        @php
            $stepLabels = [
                'DRAFT' => 'Draft',
                'RELEASED' => 'Released',
                'GI_DONE' => 'GI RM',
                'RD_DONE' => 'R&D',
                'MOLDING_DONE' => 'Molding',
                'PROD_DONE' => 'Produksi',
                'COMPLETED' => 'GR FG',
            ];
        @endphp

        @forelse($orders as $spk)
            @php $currentIdx = $spk->stepIndex(); @endphp
            <div class="erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-mono text-sm font-bold text-violet-800">{{ $spk->spk_number }}</span>
                        <span class="font-semibold text-slate-900 text-sm">{{ $spk->finishedMaterial->name }}</span>
                        <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-200 text-slate-700">{{ \App\Support\ErpFormat::qty($spk->qty_planned) }} {{ $spk->finishedMaterial->base_uom }}</span>
                        @if($spk->salesOrder)
                            <a href="{{ route('sd.so.show', $spk->salesOrder) }}" class="font-mono text-xs text-blue-600 hover:underline">
                                {{ $spk->salesOrder->so_number }} · {{ $spk->salesOrder->customer->name }}
                            </a>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if($spk->status !== 'COMPLETED')
                            <form action="{{ route('pp.spk.advance', $spk) }}" method="POST">
                                @csrf
                                <button type="submit" class="{{ $spk->status === 'PROD_DONE' ? 'erp-btn-mm' : 'erp-btn-pp' }} text-xs py-2 px-4">
                                    {{ $spk->nextActionLabel() }} →
                                </button>
                            </form>
                        @else
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">COMPLETED</span>
                            @if($spk->producedBatch)
                                <a href="{{ route('pdf.barcode.batch', $spk->producedBatch) }}" target="_blank" class="erp-btn-pdf text-xs py-1.5 px-3">
                                    Label {{ $spk->producedBatch->serial_number }}
                                </a>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    {{-- 7-Step Visual Stepper --}}
                    <div class="grid grid-cols-7 gap-1.5">
                        @foreach($stepLabels as $code => $label)
                            @php
                                $idx = array_search($code, \App\Models\PpProductionOrder::STATUS_STEPS, true);
                                $done = $idx <= $currentIdx;
                                $isCurrent = $idx === $currentIdx;
                            @endphp
                            <div class="text-center">
                                <div class="h-2 rounded-full {{ $done ? ($spk->status === 'COMPLETED' ? 'bg-emerald-500' : 'bg-violet-600') : 'bg-slate-200' }}"></div>
                                <div class="text-[11px] mt-1.5 {{ $isCurrent ? 'font-bold text-slate-900' : ($done ? 'font-medium text-slate-600' : 'text-slate-400') }}">
                                    {{ $label }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Cost & Batch Traceability Row --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs pt-2 border-t border-slate-100">
                        <div>
                            <span class="text-slate-500">Biaya Bahan Baku (GI)</span>
                            <div class="font-mono font-semibold text-slate-900 mt-0.5">{{ \App\Support\ErpFormat::rupiah($spk->gi_material_cost) }}</div>
                        </div>
                        <div>
                            <span class="text-slate-500">Biaya Upah Produksi</span>
                            <div class="font-mono font-semibold text-slate-900 mt-0.5">{{ \App\Support\ErpFormat::rupiah($spk->labor_cost_total) }}</div>
                        </div>
                        <div>
                            <span class="text-slate-500">Total Nilai WIP / FG</span>
                            <div class="font-mono font-bold text-violet-700 mt-0.5">{{ \App\Support\ErpFormat::rupiah($spk->totalProductionCost()) }}</div>
                        </div>
                        <div>
                            <span class="text-slate-500">Batch FG Hasil Produksi</span>
                            <div class="font-mono font-semibold mt-0.5 {{ $spk->producedBatch ? 'text-emerald-700' : 'text-slate-400' }}">
                                {{ $spk->producedBatch?->serial_number ?? 'Belum GR FG' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="erp-card p-10 text-center text-sm text-slate-400">
                Belum ada SPK produksi. Jalankan MRP di <a href="{{ route('pp.mrp.index') }}" class="text-violet-700 font-semibold underline">MRP &amp; Jadwal (MD02)</a> untuk membuat SPK pertama.
            </div>
        @endforelse

        <div>{{ $orders->links() }}</div>
    </div>
@endsection
