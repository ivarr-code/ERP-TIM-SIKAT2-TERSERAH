@extends('layouts.erp')

@section('title', 'Jurnal & Buku Besar')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Finance (FI)</span>
    <span>/</span>
    <span>Jurnal &amp; Buku Besar</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-slate-900">Jurnal &amp; Buku Besar (FB03)</h1>
        <div class="flex items-center gap-2">
            @if($trialBalance['is_balanced'])
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                    ✓ Double-Entry Seimbang
                </span>
            @else
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                    ! Tidak Seimbang
                </span>
            @endif
            <a href="{{ route('fi.reports.index') }}" class="erp-btn-fi">Laporan Keuangan (F.01) →</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- FILTER BAR --}}
        <form method="GET" class="erp-card p-4 flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Interface</label>
                <select name="interface" class="erp-input py-1.5 text-xs w-40">
                    <option value="ALL">Semua Interface</option>
                    @foreach(['INIT', 'IF-06', 'IF-07', 'IF-08'] as $ifc)
                        <option value="{{ $ifc }}" @selected(request('interface') === $ifc)>{{ $ifc }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Akun CoA</label>
                <select name="account_code" class="erp-input py-1.5 text-xs w-64">
                    <option value="ALL">Semua Akun (1100–5100)</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->code }}" @selected(request('account_code') === $acc->code)>{{ $acc->code }} — {{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="erp-btn-fi py-1.5 px-4 text-xs">Filter</button>
            @if(request()->hasAny(['interface', 'account_code']))
                <a href="{{ route('fi.journals.index') }}" class="erp-btn-secondary py-1.5 px-3 text-xs">Reset</a>
            @endif
        </form>

        {{-- JOURNAL ENTRIES LIST --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Jurnal Umum Otomatis</h2>
                <div class="text-xs font-mono text-slate-600">
                    Total Debit: <strong>{{ \App\Support\ErpFormat::rupiah($trialBalance['sum_debit']) }}</strong> ·
                    Total Kredit: <strong>{{ \App\Support\ErpFormat::rupiah($trialBalance['sum_credit']) }}</strong>
                </div>
            </div>

            <div class="divide-y divide-slate-200">
                @forelse($entries as $je)
                    <div class="p-5 hover:bg-slate-50/60 transition">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-teal-800 bg-teal-50 px-2 py-0.5 rounded">{{ $je->entry_number }}</span>
                                <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-900">{{ $je->interface_code }}</span>
                                <span class="font-mono text-xs text-slate-500">{{ $je->entry_date?->format('d M Y') }}</span>
                                @if($je->reference_number)
                                    <span class="font-mono text-xs font-semibold text-blue-700">{{ $je->reference_number }}</span>
                                @endif
                            </div>
                            <span class="text-xs text-slate-600 font-medium">{{ $je->description }}</span>
                        </div>
                        <div class="overflow-x-auto border border-slate-100 rounded-lg">
                            <table class="w-full text-xs">
                                <thead class="bg-slate-50 text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">Akun CoA</th>
                                        <th class="px-3 py-2 text-left font-semibold">Keterangan</th>
                                        <th class="px-3 py-2 text-right font-semibold">Debit</th>
                                        <th class="px-3 py-2 text-right font-semibold">Kredit</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($je->lines as $line)
                                        <tr>
                                            <td class="px-3 py-2 font-mono font-semibold text-slate-800 {{ (float) $line->credit > 0 ? 'pl-8' : '' }}">
                                                {{ $line->account->code }} — {{ $line->account->name }}
                                            </td>
                                            <td class="px-3 py-2 text-slate-500">{{ $line->memo ?? '-' }}</td>
                                            <td class="px-3 py-2 text-right font-mono tabular-nums {{ (float) $line->debit > 0 ? 'font-semibold text-slate-900' : 'text-slate-300' }}">
                                                {{ (float) $line->debit > 0 ? \App\Support\ErpFormat::rupiah($line->debit) : '-' }}
                                            </td>
                                            <td class="px-3 py-2 text-right font-mono tabular-nums {{ (float) $line->credit > 0 ? 'font-semibold text-slate-900' : 'text-slate-300' }}">
                                                {{ (float) $line->credit > 0 ? \App\Support\ErpFormat::rupiah($line->credit) : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-sm text-slate-400">Tidak ada jurnal yang cocok dengan filter.</div>
                @endforelse
            </div>
            <div class="px-6 py-3 border-t border-slate-100">{{ $entries->links() }}</div>
        </section>
    </div>
@endsection
