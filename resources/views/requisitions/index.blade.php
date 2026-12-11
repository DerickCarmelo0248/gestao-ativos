@extends('layouts.app')
@section('title','Requisições de itens')
@section('content')
<div class="module-page"><h1>{{ auth()->user()->isAdmin() ? 'Requisições de itens' : 'Minhas requisições' }}</h1>
<a href="{{ route('requisitions.create') }}">Solicitar itens</a>
<form method="GET"><label for="status">Situação</label><select name="status" id="status"><option value="">Todas</option>@foreach(['pending'=>'Pendente','accepted'=>'Atendida','rejected'=>'Recusada'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status']??'')===$value)>{{ $label }}</option>@endforeach</select><button>Filtrar</button></form>
<div class="table-wrapper"><table><thead><tr><th>Solicitação / Data</th><th>Solicitante</th><th>Chamado</th><th>Itens / Quantidades</th><th>Unidade / Setor</th><th>Observação</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
@forelse($records as $record)<tr>
<td>#{{ $record->id }}<br>{{ $record->created_at->timezone('America/Sao_Paulo')->format('d/m/Y') }}</td>
<td>{{ $record->requester->name }}</td><td>{{ $record->ticket_number }}</td>
<td>@foreach($record->lines as $line)<div>{{ $line['code'] }} — {{ $line['name'] }}: <strong>{{ $line['quantity'] }}</strong></div>@endforeach</td>
<td>{{ $record->establishment->code }} - {{ $record->establishment->name }}<br>{{ $record->sector->name }}</td><td>{{ $record->notes ?: '—' }}</td>
<td>{{ ['pending'=>'Pendente','accepted'=>'Atendida','rejected'=>'Recusada'][$record->status] }}</td>
<td><a href="{{ route('requisitions.show',$record) }}">Consultar</a>
@if(auth()->user()->isAdmin() && $record->status==='pending')
<a class="button" href="{{ route('requisitions.show',$record) }}#atendimento">Aceitar</a>
<form method="POST" action="{{ route('requisitions.reject',$record) }}">@csrf<input type="hidden" name="version" value="{{ $record->version }}"><button type="submit">Recusar</button></form>
<a class="button" href="{{ route('requisitions.edit',$record) }}">Editar</a>
@endif</td></tr>
@empty<tr><td colspan="8">Nenhuma solicitação encontrada.</td></tr>@endforelse
</tbody></table></div>{{ $records->links() }}</div>
@endsection
