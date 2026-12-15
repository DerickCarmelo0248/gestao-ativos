@extends('layouts.app')
@section('title', 'Estoque')
@section('content')
<div class="module-page">
    <div class="page-heading"><p class="eyebrow">GESTÃO DE ATIVOS / CONSULTAS</p><h1>Estoque</h1></div>
    <p>Selecione um modelo para consultar seus patrimônios ou os saldos por unidade.</p>
    <form method="GET" action="{{ route('assets.index') }}">
        @if(!empty($filters['sort']))
            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
            <input type="hidden" name="direction" value="{{ $filters['direction'] ?? (in_array($filters['sort'], ['name','tracking_type']) ? 'asc' : 'desc') }}">
        @endif
        <p><label for="search">Nome ou código do modelo</label><br><input id="search" name="search" maxlength="150" value="{{ $filters['search'] ?? '' }}"></p>
        <p><label for="unit_id">Unidade</label><br><select id="unit_id" name="unit_id"><option value="">Todas as unidades</option>
            @foreach ($units as $unit)<option value="{{ $unit->id }}" @selected(($filters['unit_id'] ?? '') == $unit->id)>{{ $unit->name }}</option>@endforeach
        </select></p>
        <p><label for="tracking_type">Tipo de controle</label><br>
            <select id="tracking_type" name="tracking_type">
                <option value="">Todos os tipos</option>
                <option value="individual" @selected(($filters['tracking_type'] ?? '') === 'individual')>Com patrimônio</option>
                <option value="quantity" @selected(($filters['tracking_type'] ?? '') === 'quantity')>Por quantidade</option>
            </select>
        </p>
        <p><label for="category_id">Categoria</label><br>
            <select id="category_id" name="category_id">
                <option value="">Todas as categorias</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </p>
        <button type="submit">Filtrar estoque</button> <a href="{{ route('assets.index') }}">Limpar filtros</a>
    </form>
    <form method="GET" action="{{ route('assets.index') }}">
        <p><label for="patrimony">Buscar diretamente por patrimônio completo</label><br><input id="patrimony" name="patrimony" maxlength="50" required></p>
        <button type="submit">Buscar patrimônio</button>
    </form>
    <p>{{ $models->total() }} modelo(s). Quantidades {{ empty($filters['unit_id']) ? 'somadas de todas as unidades' : 'da unidade selecionada' }}. Em descarte inclui equipamentos aguardando descarte e já na caçamba.</p>
    <div class="table-wrapper"><table>
        <thead><tr>
        @foreach(['name'=>'Modelo','tracking_type'=>'Controle','available'=>'Disponíveis','in_use'=>'Em uso','maintenance'=>'Em manutenção','disposal'=>'Em descarte','disposed'=>'Descartados'] as $column=>$label)
            @php
                $first = in_array($column, ['name','tracking_type']) ? 'asc' : 'desc';
                $active = ($filters['sort'] ?? '') === $column;
                $current = $filters['direction'] ?? $first;
                $params = $filters;
                unset($params['sort'], $params['direction']);
                if (!$active) { $params['sort']=$column; $params['direction']=$first; }
                elseif ($current === $first) { $params['sort']=$column; $params['direction']=$first === 'asc' ? 'desc' : 'asc'; }
                $nextLabel = !isset($params['sort']) ? 'Voltar à ordem padrão' : ($params['direction'] === 'asc' ? 'Ordenar crescente' : 'Ordenar decrescente');
            @endphp
            <th scope="col" aria-sort="{{ $active ? ($current === 'asc' ? 'ascending' : 'descending') : 'none' }}"><a class="stock-sort-link" href="{{ route('assets.index',$params) }}" title="{{ $nextLabel }}" aria-label="{{ $label }}: {{ $nextLabel }}">{{ $label }} <span aria-hidden="true">{{ $active ? ($current === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
        @endforeach
        <th scope="col">Consulta</th></tr></thead>
        <tbody>
        @forelse ($models as $model)
            @php($url = route($model->tracking_type === 'individual' ? 'assets.index' : 'stock-balances.index', array_filter(['item_id' => $model->id, 'unit_id' => $filters['unit_id'] ?? null])))
            <tr><td><a href="{{ $url }}">{{ $model->name }}</a><br><small>{{ $model->code }}{{ $model->is_active ? '' : ' · Inativo' }}</small></td>
                <td>{{ $model->tracking_type === 'individual' ? 'Com patrimônio' : 'Quantidade' }}</td>
                <td>{{ $model->available }}</td>
                <td>{{ $model->tracking_type === 'individual' ? $model->in_use : '—' }}</td><td>{{ $model->tracking_type === 'individual' ? $model->maintenance : '—' }}</td>
                <td>{{ $model->tracking_type === 'individual' ? $model->disposal : '—' }}</td>
                <td>{{ $model->tracking_type === 'individual' ? $model->disposed : '—' }}</td>
                <td><a href="{{ $url }}">{{ $model->tracking_type === 'individual' ? 'Ver patrimônios' : 'Ver saldos' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="8">Nenhum modelo encontrado.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $models->links() }}
</div>
<style>
.module-page th .stock-sort-link{display:inline-flex;align-items:center;gap:6px;color:inherit;text-decoration:none;padding:4px 0}
.module-page th .stock-sort-link:hover{text-decoration:underline;color:var(--primary)}
.module-page th[aria-sort="ascending"] .stock-sort-link,.module-page th[aria-sort="descending"] .stock-sort-link{color:var(--primary);font-weight:700}
.stock-sort-link:focus-visible{outline:2px solid var(--primary);outline-offset:4px}
</style>
@endsection
