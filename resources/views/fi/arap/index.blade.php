@extends('layouts.erp')

@section('title', 'Piutang (AR) & Utang (AP)')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Finance (FI)</span>
    <span>/</span>
    <span>Piutang AR &amp; Utang AP</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-slate-900">Piutang (AR) &amp; Utang (AP)</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('fi.journals.index') }}" class="erp-btn-secondary">Jurnal (FB03)</a>
            <a href="{{ route('fi.reports.index') }}" class="erp-btn-fi">Laporan Keuangan (F.01) →</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- FI LIQUIDITY KPI STRIP --}}
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="erp-card p-4 border-t-4 border-t-teal-600">
                <div class="text-[11px] font-semibold text-slate-500">Kas &amp; Bank (1100)</div>
                <div class="mt-2 font-display text-lg font-bold text-teal-700 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['cash']) }}</div>
            </div>
            <div class="erp-card p-4 border-t-4 border-t-blue-600">
                <div class="text-[11px] font-semibold text-slate-500">Piutang AR (1200)</div>
                <div class="mt-2 font-display text-lg font-bold text-blue-700 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['ar']) }}</div>
            </div>
            <div class="erp-card p-4 border-t-4 border-t-rose-500">
                <div class="text-[11px] font-semibold text-slate-500">Utang Usaha AP (2100)</div>
                <div class="mt-2 font-display text-lg font-bold text-rose-700 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['ap']) }}</div>
            </div>
            <div class="erp-card p-4 border-t-4 border-t-amber-500">
                <div class="text-[11px] font-semibold text-slate-500">GR/IR Clearing (2110)</div>
                <div class="mt-2 font-display text-lg font-bold text-amber-700 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['gr_ir']) }}</div>
            </div>
            <div class="erp-card p-4 border-t-4 border-t-violet-600">
                <div class="text-[11px] font-semibold text-slate-500">Utang Upah (2300)</div>
                <div class="mt-2 font-display text-lg font-bold text-violet-700 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['wages_payable']) }}</div>
            </div>
        </section>

        {{-- SECTION 1: ACCOUNTS RECEIVABLE (IF-08 SD <-> FI) --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Piutang Pelanggan — AR (IF-08 SD ↔ FI)</h2>
                <a href="{{ route('sd.billing.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Buka Billing SD (VF01)</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table text-left">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Sales Order</th>
                            <th>Pelanggan</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">Sisa Piutang</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($arInvoices as $inv)
                            <tr>
                                <td class="font-mono font-semibold text-blue-700">
                                    <a href="{{ route('sd.billing.show', $inv) }}" class="hover:underline">{{ $inv->invoice_number }}</a>
                                </td>
                                <td class="font-mono text-xs text-slate-600">{{ $inv->salesOrder?->so_number ?? '-' }}</td>
                                <td class="font-medium text-slate-900">{{ $inv->customer?->name ?? '-' }}</td>
                                <td class="font-mono text-xs text-slate-500">{{ $inv->due_date?->format('d M Y') }}</td>
                                <td class="text-right font-mono tabular-nums">{{ \App\Support\ErpFormat::rupiah($inv->total_amount) }}</td>
                                <td class="text-right font-mono tabular-nums font-bold {{ $inv->outstandingAmount() > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    {{ \App\Support\ErpFormat::rupiah($inv->outstandingAmount()) }}
                                </td>
                                <td>
                                    @if($inv->ar_status === 'PAID')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Lunas (PAID)</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">{{ $inv->ar_status }}</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($inv->ar_status !== 'PAID')
                                        <form action="{{ route('fi.arap.receive-ar', $inv) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="erp-btn-fi text-xs py-1.5 px-3">
                                                Terima Pembayaran
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Terbayar</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-8 text-slate-400">Belum ada tagihan piutang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-3 border-t border-slate-100">{{ $arInvoices->links() }}</div>
        </section>

        {{-- SECTION 2: UNMATCHED GR PO -> 3-WAY MATCH (IF-06 MM -> FI) --}}
        @if($unmatchedGrs->isNotEmpty())
            <section class="erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-amber-50/50">
                    <h2 class="text-sm font-bold text-slate-900">GR PO Menunggu 3-Way Match (IF-06)</h2>
                    <span class="text-xs font-semibold text-amber-800">{{ $unmatchedGrs->count() }} GR siap kliring GR/IR → AP</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full erp-table text-left">
                        <thead>
                            <tr>
                                <th>No. GR</th>
                                <th>No. PO</th>
                                <th>Pemasok</th>
                                <th>Surat Jalan</th>
                                <th class="text-right">Nilai GR/IR</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($unmatchedGrs as $gr)
                                @php
                                    $po = $poMap->get($gr->reference_id);
                                    $grVal = $gr->items->where('qc_status', 'PASSED')->sum(fn ($i) => $i->qty_received * ($i->poItem?->unit_price ?? 0));
                                @endphp
                                <tr>
                                    <td class="font-mono font-semibold text-slate-900">{{ $gr->gr_number }}</td>
                                    <td class="font-mono text-xs text-slate-600">{{ $po?->po_number ?? '-' }}</td>
                                    <td class="font-medium text-slate-800">{{ $po?->supplier?->name ?? '-' }}</td>
                                    <td class="font-mono text-xs text-slate-500">{{ $gr->delivery_note_ref }}</td>
                                    <td class="text-right font-mono font-bold tabular-nums">{{ \App\Support\ErpFormat::rupiah($grVal) }}</td>
                                    <td class="text-right">
                                        <form action="{{ route('fi.arap.match-gr', $gr) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="erp-btn-amber text-xs py-1.5 px-3">
                                                3-Way Match → AP
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- SECTION 3: ACCOUNTS PAYABLE (IF-06 MM <-> FI) --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Utang Pemasok — AP (IF-06 MM ↔ FI)</h2>
                <a href="{{ route('mm.miro.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Buka Verifikasi MIRO (MM)</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table text-left">
                    <thead>
                        <tr>
                            <th>No. MIRO</th>
                            <th>Faktur Supplier</th>
                            <th>PO / GR</th>
                            <th>Pemasok</th>
                            <th class="text-right">Nominal</th>
                            <th>3-Way Match</th>
                            <th>Status AP</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($apInvoices as $ap)
                            <tr>
                                <td class="font-mono font-semibold text-slate-900">{{ $ap->invoice_number }}</td>
                                <td class="font-mono text-xs text-slate-600">{{ $ap->supplier_invoice_no }}</td>
                                <td class="font-mono text-xs text-slate-500">{{ $ap->purchaseOrder?->po_number }} / {{ $ap->goodsReceipt?->gr_number }}</td>
                                <td class="font-medium text-slate-800">{{ $ap->supplier?->name }}</td>
                                <td class="text-right font-mono font-bold tabular-nums">{{ \App\Support\ErpFormat::rupiah($ap->invoiced_amount) }}</td>
                                <td>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $ap->three_way_match_status === 'MATCHED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $ap->three_way_match_status }}
                                    </span>
                                </td>
                                <td>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $ap->fi_ap_status === 'PAID' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $ap->fi_ap_status }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    @if($ap->three_way_match_status === 'MATCHED' && $ap->fi_ap_status !== 'PAID')
                                        <form action="{{ route('fi.arap.pay-ap', $ap) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="erp-btn-fi text-xs py-1.5 px-3">
                                                Bayar AP
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">{{ $ap->fi_ap_status === 'PAID' ? 'Lunas' : 'Diblokir' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-8 text-slate-400">Belum ada invoice AP pemasok. Klik "3-Way Match → AP" di atas atau verifikasi di MIRO.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-3 border-t border-slate-100">{{ $apInvoices->links() }}</div>
        </section>
    </div>
@endsection
