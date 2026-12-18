@extends('layouts.app')
@section('title','Requisições de itens')
@section('content')
<style>
.requisition-list .request-filter { display:flex; align-items:end; flex-wrap:wrap; gap:12px; margin:22px 0; }
.requisition-list .request-filter label { display:flex; flex-direction:column; gap:8px; width:min(100%,320px); }
.requisition-list .request-filter button { margin:0; }
.requisition-list .request-actions { display:grid; grid-template-columns:repeat(2,minmax(90px,1fr)); gap:8px; min-width:190px; }
.requisition-list .request-actions form { display:contents; }
.requisition-list .request-actions .button { display:flex; align-items:center; justify-content:center; box-sizing:border-box; width:100%; min-height:38px; margin:0; padding:8px 12px; font-size:11px; text-decoration:none; border-radius:7px; }
.requisition-list .request-actions .request-neutral { background:#f3f6fa; color:#334e6b; border:1px solid #d6dfeb; }
.requisition-list .request-actions .request-accept { background:#23764b; border:1px solid #23764b; color:white; }
.requisition-list .request-actions .request-reject { background:white; color:#ba3028; border:1px solid #e7b9b6; }
.requisition-list .request-actions .button:hover { filter:brightness(.94); }
</style>
<div class="module-page requisition-list"><h1>{{ auth()->user()->isAdmin() ? 'Requisições de itens' : 'Minhas requisições' }}</h1>
<a href="{{ route('requisitions.create') }}">Solicitar itens</a>
<form class="request-filter" method="GET"><label for="status">Situação<select name="status" id="status"><option value="">Todas</option>@foreach(['pending'=>'Pendente','accepted'=>'Atendida','rejected'=>'Recusada'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status']??'')===$value)>{{ $label }}</option>@endforeach</select></label><button>Filtrar</button></form>
<div class="table-wrapper"><table><thead><tr><th>Solicitação / Data</th><th>Solicitante</th><th>Chamado</th><th>Itens / Quantidades</th><th>Unidade / Setor</th><th>Observação</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
@forelse($records as $record)<tr>
<td>#{{ $record->id }}<br>{{ $record->created_at->timezone('America/Sao_Paulo')->format('d/m/Y') }}</td>
<td>{{ $record->requester->name }}</td><td>{{ $record->ticket_number }}</td>
<td>@foreach($record->lines as $line)<div>{{ $line['code'] }} — {{ $line['name'] }}: <strong>{{ $line['quantity'] }}</strong></div>@endforeach</td>
<td>{{ $record->establishment->code }} - {{ $record->establishment->name }}<br>{{ $record->sector->name }}</td><td>{{ $record->notes ?: '—' }}</td>
<td>{{ ['pending'=>'Pendente','accepted'=>'Atendida','rejected'=>'Recusada'][$record->status] }}</td>
<td><div class="request-actions"><a class="button request-neutral" href="{{ route('requisitions.show',$record) }}">Consultar</a>
@if(auth()->user()->isAdmin() && $record->status==='pending')
<a class="button request-accept" href="{{ route('requisitions.show',$record) }}#atendimento">Aceitar</a>
<form method="POST" action="{{ route('requisitions.reject',$record) }}">@csrf<input type="hidden" name="version" value="{{ $record->version }}"><button class="button request-reject" type="submit">Recusar</button></form>
<a class="button request-neutral" href="{{ route('requisitions.edit',$record) }}">Editar</a>
@endif</div></td></tr>
@empty<tr><td colspan="8">Nenhuma solicitação encontrada.</td></tr>@endforelse
</tbody></table></div>{{ $records->links() }}</div>
@endsection
