<?php

namespace App\Http\Controllers\PP;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\PpBom;
use App\Models\PpBomItem;
use App\Models\PpRouting;
use App\Models\PpWorkCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BomRoutingController extends Controller
{
    public function index(): View
    {
        $boms = PpBom::with(['finishedMaterial', 'items.component'])
            ->orderByDesc('is_active')
            ->orderBy('code')
            ->get();

        $workCenters = PpWorkCenter::orderBy('id')->get();

        $routings = PpRouting::with(['finishedMaterial', 'workCenter'])
            ->orderBy('finished_material_id')
            ->orderBy('step_order')
            ->get()
            ->groupBy('finished_material_id');

        $fgMaterials = Material::where('type', 'FG')->orderBy('code')->get();
        $componentMaterials = Material::whereIn('type', ['RM', 'SC'])->orderBy('code')->get();

        return view('pp.bom.index', compact('boms', 'workCenters', 'routings', 'fgMaterials', 'componentMaterials'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'finished_material_id' => ['required', 'exists:materials,id'],
            'version' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:255'],
            'activate_now' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.component_material_id' => ['required', 'exists:materials,id'],
            'items.*.qty_per_unit' => ['required', 'numeric', 'gt:0'],
        ]);

        $bom = DB::transaction(function () use ($data, $request) {
            $fg = Material::findOrFail($data['finished_material_id']);
            $activate = $request->boolean('activate_now', true);

            if ($activate) {
                PpBom::where('finished_material_id', $fg->id)->update(['is_active' => false]);
            }

            $seq = PpBom::where('finished_material_id', $fg->id)->count() + 1;
            $code = sprintf('BOM-%s-%03d', strtoupper($fg->category_code), $seq);
            while (PpBom::where('code', $code)->exists()) {
                $seq++;
                $code = sprintf('BOM-%s-%03d', strtoupper($fg->category_code), $seq);
            }

            $bom = PpBom::create([
                'code' => $code,
                'finished_material_id' => $fg->id,
                'version' => trim($data['version']),
                'is_active' => $activate,
                'total_weight_gram' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $row) {
                $comp = Material::findOrFail($row['component_material_id']);
                PpBomItem::create([
                    'bom_id' => $bom->id,
                    'component_material_id' => $comp->id,
                    'qty_per_unit' => (float) $row['qty_per_unit'],
                    'uom' => $comp->base_uom,
                ]);
            }

            $bom->recalculateTotalWeight();

            return $bom;
        });

        return redirect()->route('pp.bom.index')
            ->with('success', "BOM <strong>{$bom->code}</strong> ({$bom->version}) berhasil disimpan — Total berat otomatis: <strong>".number_format($bom->total_weight_gram, 3).' g</strong>.');
    }

    public function toggleActive(PpBom $bom): RedirectResponse
    {
        DB::transaction(function () use ($bom) {
            if (! $bom->is_active) {
                PpBom::where('finished_material_id', $bom->finished_material_id)
                    ->where('id', '!=', $bom->id)
                    ->update(['is_active' => false]);
                $bom->is_active = true;
                if ($bom->version === 'v0-sample') {
                    $bom->version = 'v1';
                }
            } else {
                $bom->is_active = false;
            }
            $bom->save();
        });

        $state = $bom->is_active ? 'DIAKTIFKAN' : 'DINONAKTIFKAN';

        return back()->with('success', "BOM <strong>{$bom->code}</strong> ({$bom->finishedMaterial->code}) berhasil {$state}.");
    }

    public function updateWorkCenter(Request $request, PpWorkCenter $workCenter): RedirectResponse
    {
        $data = $request->validate([
            'weekly_capacity_hours' => ['required', 'numeric', 'gt:0'],
            'hourly_rate' => ['required', 'numeric', 'gte:0'],
            'lead_time_days' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $workCenter->update($data);

        return back()->with('success', "Kapasitas Work Center <strong>{$workCenter->name}</strong> diperbarui ({$workCenter->weekly_capacity_hours} jam/minggu).");
    }
}
