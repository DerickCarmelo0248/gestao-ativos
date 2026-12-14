<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#24364b}h1{font-size:19px}table{width:100%;border-collapse:collapse;margin-top:16px}th,td{border:1px solid #dce2e8;padding:7px;text-align:left;word-wrap:break-word}th{background:#edf1f5}tr{page-break-inside:avoid}thead{display:table-header-group}.meta{color:#566679;font-size:9px}
</style></head><body>
<h1>{{ $title }} — {{ $detailed ? 'Detalhado' : 'Simples' }}</h1>
<p class="meta">Gerado em {{ $generated }} · {{ $rows->count() }} registro(s)</p>
@foreach($summary as $label=>$value)<div class="meta">{{ $label }}: {{ $value ?: 'Não informado' }}</div>@endforeach
<p>Saldo disponível por item e unidade. Equipamentos indisponíveis não entram na contagem. Unidades sem registro de estoque não são incluídas.</p>
<table><thead><tr><th>Código</th><th>Item / modelo</th><th>Unidade</th>@if($detailed)<th>Tipo de controle</th>@endif<th>Disponível</th><th>Mínimo</th>@if($detailed)<th>Controle de mínimo</th><th>Situação</th>@endif</tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->code }}</td><td>{{ $row->name }}</td><td>{{ $row->unit_name }}</td>@if($detailed)<td>{{ $row->tracking_type==='individual'?'Com patrimônio':'Por quantidade' }}</td>@endif<td>{{ $row->quantity }}</td><td>{{ $row->minimum_stock_enabled?$row->minimum_stock:'Desativado' }}</td>@if($detailed)<td>{{ $row->minimum_stock_enabled?'Ativado':'Desativado' }}</td><td>{{ $row->quantity==0?'Sem saldo':'Repor estoque' }}</td>@endif</tr>
@empty<tr><td colspan="{{ $detailed?8:5 }}">Nenhum registro encontrado para os filtros selecionados.</td></tr>@endforelse
</tbody></table></body></html>
