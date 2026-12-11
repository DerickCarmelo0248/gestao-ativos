@extends('layouts.app')
@section('title','Requisição #'.$requisition->id)
@section('content')
<div class="module-page"><h1>Requisição #{{ $requisition->id }}</h1><a href="{{ route('requisitions.index') }}">Voltar às solicitações</a>
<p><strong>Situação:</strong> {{ ['pending'=>'Pendente','accepted'=>'Atendida','rejected'=>'Recusada'][$requisition->status] }}</p>
<p><strong>Solicitante:</strong> {{ $requisition->requester->name }} — {{ $requisition->created_at->timezone('America/Sao_Paulo')->format('d/m/Y') }}</p>
<p><strong>Chamado:</strong> {{ $requisition->ticket_number }}</p>
<p><strong>Unidade:</strong> {{ $requisition->establishment->code }} - {{ $requisition->establishment->name }}<br><strong>Setor:</strong> {{ $requisition->sector->name }}</p>
<p><strong>Observação:</strong> {{ $requisition->notes ?: '—' }}</p>
<ul>@foreach($requisition->lines as $line)<li>{{ $line['code'] }} — {{ $line['name'] }}: {{ $line['quantity'] }}</li>@endforeach</ul>
@if($requisition->handled_at)<p>{{ $requisition->status==='accepted' ? 'Atendida' : 'Recusada' }} por {{ $requisition->handler->name }} em {{ $requisition->handled_at->timezone('America/Sao_Paulo')->format('d/m/Y') }}.</p>@endif
@if($requisition->fulfillment)<h2>Itens enviados</h2><ul>@foreach($requisition->fulfillment as $line)<li>{{ $line['name'] }}: {{ $line['quantity'] }} @if(isset($line['patrimonies'])) — Patrimônios: {{ implode(', ',$line['patrimonies']) }} @endif</li>@endforeach</ul><a href="{{ route('movements.exit-history') }}">Histórico de saídas</a>@endif
@if($requisition->revisions)
<details><summary>Solicitação original e alterações</summary>
<p>Chamado original: {{ $requisition->original_request['ticket_number'] }}</p>
<ul>@foreach($requisition->original_request['lines'] as $line)<li>{{ $line['name'] }}: {{ $line['quantity'] }}</li>@endforeach</ul>
<p>{{ $requisition->original_request['notes']??'' }}</p>
@foreach($requisition->revisions as $revision)<p>Editado por {{ $revision['name'] }} em {{ \Carbon\Carbon::parse($revision['at'])->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}.</p><ul>@foreach($revision['before']['lines'] as $line)<li>Antes: {{ $line['name'] }} — {{ $line['quantity'] }}</li>@endforeach</ul>@endforeach
</details>@endif
@if(auth()->user()->isAdmin() && $requisition->status==='pending')
<section id="atendimento"><h2>Atender solicitação</h2>
<p>Confira o estoque de origem e selecione os patrimônios. Para enviar itens ou quantidades diferentes, edite a solicitação antes de aceitar.</p>
<a href="{{ route('requisitions.edit',$requisition) }}">Editar solicitação</a>
<form method="POST" action="{{ route('requisitions.accept',$requisition) }}">@csrf<input type="hidden" name="version" value="{{ $requisition->version }}">
<p><label for="technician_id">Técnico que levou</label><select name="technician_id" id="technician_id" required><option value="">Selecione</option>@foreach($technicians as $technician)<option value="{{ $technician->id }}" @selected(old('technician_id')==$technician->id)>{{ $technician->name }}</option>@endforeach</select></p>
@foreach($requisition->lines as $index=>$line)
<fieldset><legend>{{ $line['code'] }} — {{ $line['name'] }} ({{ $line['quantity'] }} solicitado(s))</legend>
@if($line['tracking_type']==='individual')
@forelse($assets->where('item_id',$line['item_id']) as $asset)
<p><label><input type="checkbox" name="fulfillment[{{ $index }}][asset_ids][]" value="{{ $asset->id }}" @checked(in_array($asset->id,old('fulfillment.'.$index.'.asset_ids',[])))> {{ $asset->patrimony }} — {{ $asset->unit->name }}</label></p>
@empty<p>Nenhum patrimônio disponível. Edite ou aguarde a reposição do estoque.</p>@endforelse
@else
<p><label for="origin-{{ $index }}">Estoque de origem</label><select id="origin-{{ $index }}" name="fulfillment[{{ $index }}][unit_id]" required><option value="">Selecione</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('fulfillment.'.$index.'.unit_id')==$unit->id)>{{ $unit->name }} — disponível: {{ $balances->get($line['item_id'].':'.$unit->id)?->quantity ?? 0 }}</option>@endforeach</select></p>
@endif</fieldset>
@endforeach
<button type="submit">Aceitar e registrar saídas</button></form>
<form method="POST" action="{{ route('requisitions.reject',$requisition) }}">@csrf<input type="hidden" name="version" value="{{ $requisition->version }}"><button type="submit">Recusar solicitação</button></form>
</section>@endif
</div>
@endsection
