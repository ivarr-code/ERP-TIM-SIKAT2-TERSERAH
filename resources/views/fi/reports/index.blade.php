@extends('layouts.erp')

@section('title', 'Laporan Keuangan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Finance (FI)</span>
    <span>/</span>
    <span>Laporan Keuangan (F.01)</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-slate-900">Laporan Keuangan (F.01)</h1>
        <div class="flex items-center gap-2">
            @if($statements['trial_balance']['is_balanced'] && $statements['balance_sheet']['is_balanced'])
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                    ✓ Neraca &amp; Trial Balance Seimbang 100%
                </span>
            @else
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                    ! Selisih Terdeteksi
                </span>
            @endif
            <button type="button" onclick="window.print()" class="erp-btn-pdf no-print">Cetak Laporan</button>
        </div>
    </div>
@endsection

@section('content')
    @php
        $tb = $statements['trial_balance'];
        $pnl = $statements['pnl'];
        $bs = $statements['balance_sheet'];
    @endphp
    <div class="space-y-6">
        {{-- ROW 1: PROFIT & LOSS + BALANCE SHEET SIDE BY SIDE --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- LABA RUGI (P&L) --}}
            <div class="erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Laporan Laba Rugi (Profit &amp; Loss)</h2>
                    <span class="font-mono text-xs text-slate-400">Periode Berjalan</span>
                </div>
                <div class="p-5 space-y-4 text-sm">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pendapatan</div>
                        @foreach($pnl['revenues'] as $acc)
                            <div class="flex justify-between py-1.5 border-b border-slate-100">
                                <span class="text-slate-700"><span class="font-mono text-xs text-slate-400 mr-1.5">{{ $acc['code'] }}</span>{{ $acc['name'] }}</span>
                                <span class="font-mono font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($acc['balance']) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Beban / Harga Pokok</div>
                        @foreach($pnl['expenses'] as $acc)
                            <div class="flex justify-between py-1.5 border-b border-slate-100">
                                <span class="text-slate-700"><span class="font-mono text-xs text-slate-400 mr-1.5">{{ $acc['code'] }}</span>{{ $acc['name'] }}</span>
                                <span class="font-mono font-semibold tabular-nums text-rose-700">({{ \App\Support\ErpFormat::rupiah($acc['balance']) }})</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t-2 border-slate-200 flex items-center justify-between">
                        <span class="font-bold text-slate-900">Laba Bersih Berjalan</span>
                        <span class="font-display text-lg font-bold font-mono tabular-nums {{ $pnl['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ \App\Support\ErpFormat::rupiah($pnl['net_profit']) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- NERACA (BALANCE SHEET) --}}
            <div class="erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Neraca (Balance Sheet)</h2>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $bs['is_balanced'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $bs['is_balanced'] ? 'Aset = Kewajiban + Ekuitas' : 'Tidak Seimbang' }}
                    </span>
                </div>
                <div class="p-5 space-y-4 text-sm">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-teal-700 mb-1.5">Aset</div>
                        @foreach($bs['assets'] as $acc)
                            <div class="flex justify-between py-1 border-b border-slate-100 text-xs">
                                <span class="text-slate-700"><span class="font-mono text-slate-400 mr-1.5">{{ $acc['code'] }}</span>{{ $acc['name'] }}</span>
                                <span class="font-mono font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($acc['balance']) }}</span>
                            </div>
                        @endforeach
                        <div class="flex justify-between pt-2 font-bold text-slate-900 text-xs">
                            <span>Total Aset</span>
                            <span class="font-mono tabular-nums text-teal-700">{{ \App\Support\ErpFormat::rupiah($bs['total_assets']) }}</span>
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-rose-700 mb-1.5">Kewajiban</div>
                        @foreach($bs['liabilities'] as $acc)
                            <div class="flex justify-between py-1 border-b border-slate-100 text-xs">
                                <span class="text-slate-700"><span class="font-mono text-slate-400 mr-1.5">{{ $acc['code'] }}</span>{{ $acc['name'] }}</span>
                                <span class="font-mono font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($acc['balance']) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-blue-700 mb-1.5">Ekuitas</div>
                        @foreach($bs['equities'] as $acc)
                            <div class="flex justify-between py-1 border-b border-slate-100 text-xs">
                                <span class="text-slate-700"><span class="font-mono text-slate-400 mr-1.5">{{ $acc['code'] }}</span>{{ $acc['name'] }}</span>
                                <span class="font-mono font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($acc['balance']) }}</span>
                            </div>
                        @endforeach
                        <div class="flex justify-between py-1 border-b border-slate-100 text-xs">
                            <span class="text-slate-700">Laba Tahun Berjalan</span>
                            <span class="font-mono font-semibold tabular-nums text-emerald-700">{{ \App\Support\ErpFormat::rupiah($bs['current_earnings']) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 font-bold text-slate-900 text-xs">
                            <span>Total Kewajiban + Ekuitas</span>
                            <span class="font-mono tabular-nums text-teal-700">{{ \App\Support\ErpFormat::rupiah($bs['total_liab_equity']) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ROW 2: TRIAL BALANCE (NERACA SALDO) --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Neraca Saldo (Trial Balance)</h2>
                <span class="font-mono text-xs text-slate-500">{{ count($tb['accounts']) }} Akun Chart of Accounts</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table text-left">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Akun</th>
                            <th>Kategori</th>
                            <th class="text-right">Mutasi Debit</th>
                            <th class="text-right">Mutasi Kredit</th>
                            <th class="text-right">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tb['accounts'] as $acc)
                            <tr>
                                <td class="font-mono font-bold text-slate-900">{{ $acc['code'] }}</td>
                                <td class="font-medium text-slate-800">{{ $acc['name'] }}</td>
                                <td><span class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-600">{{ $acc['type'] }}</span></td>
                                <td class="text-right font-mono tabular-nums">{{ \App\Support\ErpFormat::rupiah($acc['total_debit']) }}</td>
                                <td class="text-right font-mono tabular-nums">{{ \App\Support\ErpFormat::rupiah($acc['total_credit']) }}</td>
                                <td class="text-right font-mono font-bold tabular-nums text-slate-900">{{ \App\Support\ErpFormat::rupiah($acc['balance']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200 text-sm">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-slate-900">TOTAL NERACA SALDO</td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-teal-800">{{ \App\Support\ErpFormat::rupiah($tb['sum_debit']) }}</td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-teal-800">{{ \App\Support\ErpFormat::rupiah($tb['sum_credit']) }}</td>
                            <td class="px-4 py-3 text-right">
                                <span class="px-2.5 py-0.5 rounded-full text-xs {{ $tb['is_balanced'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $tb['is_balanced'] ? 'SEIMBANG' : 'SELISIH' }}
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- ROW 3: AR AGING --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Analisis Umur Piutang (AR Aging)</h2>
                <span class="font-mono text-xs font-bold text-amber-700">Total Belum Lunas: {{ \App\Support\ErpFormat::rupiah($arAging['total_outstanding']) }}</span>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                @foreach($arAging['buckets'] as $b)
                    <div class="p-4">
                        <div class="text-xs text-slate-500">{{ $b['label'] }}</div>
                        <div class="mt-1.5 font-display text-lg font-bold font-mono tabular-nums text-slate-900">{{ \App\Support\ErpFormat::rupiah($b['amount']) }}</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">{{ $b['count'] }} invoice</div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
