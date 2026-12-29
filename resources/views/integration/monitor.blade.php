@extends('layouts.erp')

@section('title', 'Monitor Integrasi')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Monitor Integrasi (IF-01..IF-08)</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-slate-900">Monitor Integrasi 4 Modul</h1>
        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
            Native PostgreSQL · Real-Time Atomic
        </span>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- 8 INTERFACE STATUS CARDS (IF-01 .. IF-08) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            @foreach($interfaces as $code => $meta)
                @php $cnt = (int) ($counts[$code] ?? 0); @endphp
                <a href="{{ route('integration.monitor', ['interface' => $code]) }}"
                   class="erp-card p-4 hover:border-amber-400 transition block {{ request('interface') === $code ? 'ring-2 ring-amber-400' : '' }}">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-900">{{ $code }}</span>
                        <span class="font-mono text-[11px] font-semibold text-slate-500">{{ $meta['from'] }} → {{ $meta['to'] }}</span>
                    </div>
                    <div class="text-xs font-bold text-slate-900">{{ $meta['name'] }}</div>
                    <div class="mt-2 flex items-center justify-between text-[11px]">
                        <span class="text-emerald-700 font-semibold">● Aktif</span>
                        <span class="font-mono text-slate-500">{{ $cnt }} event</span>
                    </div>
                </a>
            @endforeach
        </section>

        {{-- LIVE AUDIT LOG TABLE --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Event Integrasi Real-Time</h2>
                @if(request('interface') && request('interface') !== 'ALL')
                    <a href="{{ route('integration.monitor') }}" class="text-xs font-semibold text-blue-600 hover:underline">Tampilkan Semua Interface</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table text-left">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Interface</th>
                            <th>Alur</th>
                            <th>Dokumen Ref</th>
                            <th>Ringkasan Event</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="font-mono text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                                <td><span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-900">{{ $log->interface_code }}</span></td>
                                <td class="font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">{{ $log->source_module }} → {{ $log->target_module }}</td>
                                <td class="font-mono text-xs font-semibold text-blue-700">{{ $log->reference_number ?? '-' }}</td>
                                <td class="text-slate-800">{{ $log->summary }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-8 text-slate-400">Belum ada catatan integrasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
        </section>
    </div>
@endsection
