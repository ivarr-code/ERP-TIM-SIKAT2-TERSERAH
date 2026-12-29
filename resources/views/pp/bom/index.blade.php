@extends('layouts.erp')

@section('title', 'BOM & Routing Produksi')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Production Planning (PP)</span>
    <span>/</span>
    <span>BOM &amp; Routing</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">BOM &amp; Routing</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('pp.mrp.index') }}" class="erp-btn-pp">Lanjut ke MRP (MD02) →</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6" x-data="{ showCreate: false, rows: [{ component_material_id: '{{ $componentMaterials->first()?->id }}', qty_per_unit: '3.2' }] }">
        {{-- WORK CENTERS CAPACITY CARDS --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($workCenters as $wc)
                <div class="erp-card p-5 border-t-4 border-t-violet-600">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-violet-100 text-violet-800">{{ $wc->code }}</span>
                            <h3 class="text-sm font-bold text-slate-900 mt-1">{{ $wc->name }}</h3>
                        </div>
                        <span class="text-xs font-mono text-slate-500">LT {{ $wc->lead_time_days }} hr</span>
                    </div>
                    <form action="{{ route('pp.wc.update', $wc) }}" method="POST" class="grid grid-cols-3 gap-2 text-xs">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="text-[10.5px] text-slate-500">Jam/Minggu</label>
                            <input type="number" step="1" name="weekly_capacity_hours" value="{{ (float) $wc->weekly_capacity_hours }}" class="erp-input py-1.5 text-xs font-mono">
                        </div>
                        <div>
                            <label class="text-[10.5px] text-slate-500">Tarif/Jam</label>
                            <input type="number" step="1000" name="hourly_rate" value="{{ (float) $wc->hourly_rate }}" class="erp-input py-1.5 text-xs font-mono">
                        </div>
                        <div>
                            <label class="text-[10.5px] text-slate-500">Lead (Hr)</label>
                            <div class="flex gap-1">
                                <input type="number" name="lead_time_days" value="{{ $wc->lead_time_days }}" class="erp-input py-1.5 text-xs font-mono">
                                <button type="submit" class="px-2 py-1 rounded-lg bg-violet-600 text-white font-semibold hover:bg-violet-700" title="Simpan">✓</button>
                            </div>
                        </div>
                    </form>
                </div>
            @endforeach
        </section>

        {{-- BOM LIST TABLE --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900">Daftar Bill of Materials (BOM)</h2>
                <button type="button" @click="showCreate = !showCreate" class="erp-btn-pp">
                    + Buat BOM Baru
                </button>
            </div>

            {{-- Collapsible Create BOM Form --}}
            <div x-show="showCreate" x-cloak class="p-6 bg-violet-50/40 border-b border-violet-200">
                <form action="{{ route('pp.bom.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Produk Jadi (FG)</label>
                            <select name="finished_material_id" required class="erp-input">
                                @foreach($fgMaterials as $fg)
                                    <option value="{{ $fg->id }}">{{ $fg->code }} — {{ $fg->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Versi BOM</label>
                            <input type="text" name="version" value="v1" required class="erp-input">
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="activate_now" value="1" checked class="rounded border-slate-300 text-violet-600">
                                Aktifkan langsung
                            </label>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700">Komponen Bahan Baku (dari Material Master MM)</span>
                            <button type="button" @click="rows.push({ component_material_id: '{{ $componentMaterials->first()?->id }}', qty_per_unit: '1' })"
                                    class="text-xs font-semibold text-violet-700 hover:underline">+ Tambah Komponen</button>
                        </div>
                        <template x-for="(row, i) in rows" :key="i">
                            <div class="grid grid-cols-12 gap-3 items-center">
                                <div class="col-span-7">
                                    <select :name="`items[${i}][component_material_id]`" x-model="row.component_material_id" required class="erp-input">
                                        @foreach($componentMaterials as $comp)
                                            <option value="{{ $comp->id }}">{{ $comp->code }} — {{ $comp->name }} ({{ $comp->base_uom }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-4">
                                    <input type="number" step="0.001" min="0.001" :name="`items[${i}][qty_per_unit]`" x-model="row.qty_per_unit" required placeholder="Qty / unit" class="erp-input font-mono">
                                </div>
                                <div class="col-span-1 text-right">
                                    <button type="button" @click="if(rows.length > 1) rows.splice(i, 1)" class="text-rose-600 text-xs font-bold hover:text-rose-800">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showCreate = false" class="erp-btn-secondary">Batal</button>
                        <button type="submit" class="erp-btn-pp">Simpan BOM</button>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full erp-table text-left">
                    <thead>
                        <tr>
                            <th>Kode BOM</th>
                            <th>Produk Jadi (FG)</th>
                            <th>Komponen Bahan Baku (per 1 unit)</th>
                            <th class="text-right">Berat Otomatis</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($boms as $bom)
                            <tr>
                                <td class="font-mono font-semibold text-slate-900">
                                    {{ $bom->code }}
                                    <div class="text-[11px] font-normal text-slate-400">{{ $bom->version }}</div>
                                </td>
                                <td>
                                    <div class="font-semibold text-slate-900">{{ $bom->finishedMaterial->name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $bom->finishedMaterial->code }}</div>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($bom->items as $item)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-mono">
                                                <strong>{{ $item->component->code }}</strong>: {{ \App\Support\ErpFormat::qty($item->qty_per_unit) }} {{ $item->uom }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-right font-mono font-semibold tabular-nums text-slate-900">
                                    {{ number_format((float) $bom->total_weight_gram, 3) }} g
                                </td>
                                <td>
                                    @if($bom->is_active)
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Non-Aktif</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <form action="{{ route('pp.bom.toggle', $bom) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="{{ $bom->is_active ? 'erp-btn-secondary' : 'erp-btn-pp' }} text-xs py-1.5 px-3">
                                            {{ $bom->is_active ? 'Nonaktifkan' : 'Aktifkan BOM' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ROUTING STEPS PER FG --}}
        <section class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Routing Operasi &amp; Biaya Upah per Unit</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table text-left">
                    <thead>
                        <tr>
                            <th>Produk FG</th>
                            <th>Urutan</th>
                            <th>Work Center</th>
                            <th>Operasi</th>
                            <th class="text-right">Jam / Unit</th>
                            <th class="text-right">Upah / Unit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($routings as $fgId => $steps)
                            @foreach($steps as $idx => $step)
                                <tr>
                                    <td class="font-mono text-xs font-semibold text-slate-800">
                                        {{ $idx === 0 ? $step->finishedMaterial->code : '' }}
                                    </td>
                                    <td class="font-mono text-xs text-slate-500">#{{ $step->step_order }}</td>
                                    <td class="font-semibold text-violet-700 text-xs">{{ $step->workCenter->name }}</td>
                                    <td class="text-slate-700">{{ $step->operation_name }}</td>
                                    <td class="text-right font-mono tabular-nums">{{ number_format((float) $step->hours_per_unit, 2) }} jam</td>
                                    <td class="text-right font-mono tabular-nums font-semibold">{{ \App\Support\ErpFormat::rupiah($step->labor_cost_per_unit) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
