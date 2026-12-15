<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Item;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use App\Http\Requests\UpdateAssetRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class AssetController extends Controller
{
    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        Gate::authorize('delete', $asset);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'confirmation' => ['required', 'string', 'max:50'],
        ]);
        try {
            DB::transaction(function () use ($request, $asset, $data) {
                $locked = Asset::query()->lockForUpdate()->findOrFail($asset->id);
                Gate::authorize('delete', $locked);
                if ($data['confirmation'] !== $locked->patrimony) {
                    throw ValidationException::withMessages(['confirmation' => 'Digite o patrimônio exatamente como aparece no cadastro.']);
                }
                if ($locked->status !== 'available'
                    || $locked->movements()->where('type', '!=', 'entry')->exists()
                    || DB::table('asset_replacement_requests')->where('replacement_asset_id', $locked->id)->exists()
                    || DB::table('disposal_container_items')->where('asset_id', $locked->id)->exists()) {
                    throw ValidationException::withMessages(['asset' => 'Não é possível excluir: o equipamento já foi utilizado em movimentações, reposição ou descarte.']);
                }
                $locked->load(['item', 'unit']);
                DB::table('asset_deletions')->insert([
                    'original_asset_id' => $locked->id,
                    'user_id' => $request->user()->id,
                    'reason' => $data['reason'],
                    'snapshot' => json_encode([
                        'asset' => $locked->toArray(),
                        'movements' => $locked->movements()->get()->toArray(),
                        'edits' => DB::table('asset_edits')->where('asset_id', $locked->id)->get()->toArray(),
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
                DB::table('asset_edits')->where('asset_id', $locked->id)->delete();
                $locked->movements()->delete();
                $locked->delete();
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            if ($exception->getCode() !== '23503') {
                throw $exception;
            }
            throw ValidationException::withMessages(['asset' => 'Não é possível excluir: existem registros vinculados ao equipamento.']);
        }
        return redirect()->route('assets.index', ['item_id' => $asset->item_id, 'unit_id' => $asset->unit_id])
            ->with('status', 'Equipamento excluído. A exclusão foi registrada para auditoria.');
    }

    public function edit(Asset $asset): View
    {
        Gate::authorize('update', $asset);
        $asset->load(['item', 'unit']);
        return view('assets.edit', compact('asset'));
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $asset) {
                $locked = Asset::query()->lockForUpdate()->findOrFail($asset->id);
                Gate::authorize('update', $locked);
                $before = $locked->only(['patrimony', 'serial_number', 'notes']);
                foreach ($request->validated() as $field => $value) {
                    $locked->{$field} = $value;
                }
                if (! $locked->isDirty()) {
                    return;
                }
                $locked->save();
                DB::table('asset_edits')->insert([
                    'asset_id' => $locked->id, 'user_id' => $request->user()->id,
                    'before' => json_encode($before, JSON_THROW_ON_ERROR),
                    'after' => json_encode($locked->only(['patrimony', 'serial_number', 'notes']), JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['patrimony' => 'Já existe um equipamento com esse patrimônio.']);
        }
        return redirect()->route('assets.show', $asset)->with('status', 'Dados do equipamento atualizados com sucesso.');
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Asset::class);

        $filters = $request->validate([
            'status' => ['nullable', 'in:available,in_use,awaiting_disposal,in_container,disposed,maintenance'],
            'patrimony' => ['nullable', 'string', 'max:50'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'item_id' => ['nullable', 'integer', 'exists:items,id'],
            'search' => ['nullable', 'string', 'max:150'],
            'tracking_type' => ['nullable', 'in:individual,quantity'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sort' => ['nullable', 'in:name,tracking_type,available,in_use,maintenance,disposal,disposed'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        $query = Asset::query()
            ->with(['item', 'unit']);

        $patrimony = trim($filters['patrimony'] ?? '');

        if (empty($filters['item_id']) && $patrimony === '' && empty($filters['status'])) {
            return $this->models($filters);
        }
        $selectedItem = ! empty($filters['item_id']) ? Item::findOrFail($filters['item_id']) : null;
        if ($selectedItem) {
            $query->where('item_id', $selectedItem->id);
        }

        if ($patrimony !== '') {
            $query->where('patrimony', $patrimony);
        }

        if (! empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $assets = $query
            ->orderBy('patrimony')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $units = Unit::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $statuses = [
            'maintenance' => 'Em manutenção', 'available' => 'Disponível',
            'in_use' => 'Em uso',
            'awaiting_disposal' => 'Aguardando descarte',
            'in_container' => 'Na caçamba',
            'disposed' => 'Descartado',
        ];

        return view(
            'assets.index',
            compact('assets', 'units', 'statuses', 'filters', 'selectedItem')
        );
    }

    private function models(array $filters): View
    {
        $assetTotals = DB::table('assets')->select('item_id')
            ->when(! empty($filters['unit_id']), fn ($q) => $q->where('unit_id', $filters['unit_id']))
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'available') AS available,
                COUNT(*) FILTER (WHERE status = 'in_use') AS in_use,
                COUNT(*) FILTER (WHERE status = 'maintenance') AS maintenance,
                COUNT(*) FILTER (WHERE status IN ('awaiting_disposal', 'in_container')) AS disposal,
                COUNT(*) FILTER (WHERE status = 'disposed') AS disposed")
            ->groupBy('item_id');
        $stockTotals = DB::table('stock_balances')->select('item_id')->selectRaw('SUM(quantity) AS quantity')
            ->when(! empty($filters['unit_id']), fn ($q) => $q->where('unit_id', $filters['unit_id']))
            ->groupBy('item_id');
        $search = trim($filters['search'] ?? '');
        $models = DB::table('items as i')
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('i.category_id', $filters['category_id']))
            ->when(! empty($filters['tracking_type']), fn ($q) => $q->where('i.tracking_type', $filters['tracking_type']))
            ->leftJoinSub($assetTotals, 'a', 'a.item_id', '=', 'i.id')
            ->leftJoinSub($stockTotals, 's', 's.item_id', '=', 'i.id')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('i.name', 'ilike', '%'.$search.'%')->orWhere('i.code', 'ilike', '%'.$search.'%')))
            ->select('i.id', 'i.name', 'i.code', 'i.tracking_type', 'i.is_active')
            ->selectRaw("CASE WHEN i.tracking_type = 'individual' THEN COALESCE(a.available, 0) ELSE COALESCE(s.quantity, 0) END AS available,
                COALESCE(a.in_use, 0) AS in_use, COALESCE(a.maintenance, 0) AS maintenance, COALESCE(a.disposal, 0) AS disposal, COALESCE(a.disposed, 0) AS disposed")
            ;
        $sort = $filters['sort'] ?? null;
        if ($sort) {
            $direction = $filters['direction'] ?? (in_array($sort, ['name', 'tracking_type'], true) ? 'asc' : 'desc');
            if (in_array($sort, ['in_use', 'maintenance', 'disposal', 'disposed'], true)) {
                // Rows shown as a dash stay after applicable equipment in both directions.
                $models->orderByRaw("CASE WHEN i.tracking_type = 'individual' THEN 0 ELSE 1 END");
            }
            $models->orderBy(in_array($sort, ['name','tracking_type'], true) ? 'i.'.$sort : $sort, $direction);
        }
        $models = $models->orderBy('i.name')->orderBy('i.id')->paginate(15)->withQueryString();
        $units = Unit::orderBy('name')->get(['id', 'name']);
        $categories = \App\Models\Category::orderBy('name')->get(['id', 'name']);
        return view('assets.models', compact('models', 'units', 'filters', 'categories'));
    }

    public function show(Asset $asset): View
{
    Gate::authorize('view', $asset);

    $asset->load(['item', 'unit']);

    $edits = DB::table('asset_edits as e')->join('users as u', 'u.id', '=', 'e.user_id')
        ->where('e.asset_id', $asset->id)->select('e.*', 'u.name as user_name')
        ->orderByDesc('e.id')->paginate(10, ['*'], 'edits_page');

    $movements = $asset->movements()
        ->with([
    'user',
    'unit',
    'destinationEstablishment',
    'destinationSector',
    'legacyDestinationUnit',
])
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->paginate(15);

    $statuses = [
        'maintenance' => 'Em manutenção', 'available' => 'Disponível',
        'in_use' => 'Em uso',
        'awaiting_disposal' => 'Aguardando descarte',
        'in_container' => 'Na caçamba',
        'disposed' => 'Descartado',
    ];

    $movementTypes = [
        'transfer_out' => 'Transferência enviada', 'transfer_in' => 'Transferência recebida',
            'maintenance_sent' => 'Envio para manutenção', 'maintenance_return' => 'Retorno da manutenção', 'entry' => 'Entrada',
        'exit' => 'Saída',
        'replacement' => 'Reposição',
        'return' => 'Devolução',
        'container_entry' => 'Entrada na caçamba',
        'disposal' => 'Descarte concluído',
    ];

    return view('assets.show', compact(
        'asset',
        'movements',
        'statuses',
        'movementTypes',
        'edits'
    ));
}
}
