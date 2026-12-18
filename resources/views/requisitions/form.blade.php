@extends('layouts.app')
@section('title', $requisition ? 'Editar requisição' : 'Solicitar itens')
@section('content')
<style>
.requisition-page #request-lines { display: grid; gap: 20px; }
.requisition-page .request-line { display: grid; grid-template-columns: minmax(0, 1fr) 130px auto; gap: 16px; align-items: end; }
.requisition-page .request-line p { margin: 0; min-width: 0; }
.requisition-page .request-line + .request-line { border-top: 1px solid var(--border); padding-top: 20px; }
.requisition-page .request-line button { margin: 0; min-height: 43px; background: transparent; color: var(--primary); border: 1px solid currentColor; white-space: nowrap; }
.requisition-page .request-line button:disabled { opacity: .4; cursor: not-allowed; }
.requisition-page .request-line button:hover:not(:disabled) { background: var(--primary); color: white; }
.requisition-page .request-add-actions { margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border); }
.requisition-page .request-add-actions button { margin: 0; }
.requisition-page .request-form-actions { grid-column: 1 / -1; display: flex; align-items: center; flex-wrap: wrap; gap: 16px; }
.requisition-page .request-form-actions button { margin: 0; }
@media (max-width: 800px) {
 .requisition-page .request-line { grid-template-columns: minmax(0, 1fr) auto; }
 .requisition-page .request-line p:first-child { grid-column: 1 / -1; }
}
</style>
<div class="module-page requisition-page">
<h1>{{ $requisition ? 'Editar requisição #'.$requisition->id : 'Solicitar itens' }}</h1>
<p>Informe os modelos e quantidades desejados. O estoque será conferido e baixado pelo administrador no atendimento.</p>
<form method="POST" action="{{ $requisition ? route('requisitions.update',$requisition) : route('requisitions.store') }}">
@csrf
@if($requisition) @method('PUT') <input type="hidden" name="version" value="{{ $requisition->version }}"> @endif
<p><label for="ticket_number">Chamado</label><input id="ticket_number" name="ticket_number" maxlength="100" required value="{{ old('ticket_number',$requisition?->ticket_number) }}"></p>
<p><label for="destination_establishment_id">Unidade de destino</label><select id="destination_establishment_id" name="destination_establishment_id" required><option value="">Selecione</option>
@foreach($establishments as $entry)<option value="{{ $entry->id }}" @selected(old('destination_establishment_id',$requisition?->destination_establishment_id)==$entry->id)>{{ $entry->code }} - {{ $entry->name }}</option>@endforeach
</select></p>
<p><label for="destination_sector_id">Setor</label><select id="destination_sector_id" name="destination_sector_id" required><option value="">Selecione</option>
@foreach($sectors as $entry)<option value="{{ $entry->id }}" @selected(old('destination_sector_id',$requisition?->destination_sector_id)==$entry->id)>{{ $entry->name }}</option>@endforeach
</select></p>
<fieldset><legend>Equipamentos e itens</legend><div id="request-lines">
@foreach(old('lines',$requisition?->lines ?? [['item_id'=>'','quantity'=>1]]) as $index=>$line)
@include('requisitions.line',['index'=>$index,'line'=>$line])
@endforeach
</div><div class="request-add-actions"><button type="button" id="add-line">+ Adicionar item</button></div></fieldset>
<p><label for="notes">Observação (opcional)</label><textarea id="notes" name="notes" maxlength="2000">{{ old('notes',$requisition?->notes) }}</textarea></p>
<div class="request-form-actions"><button type="submit">{{ $requisition ? 'Salvar alterações' : 'Enviar solicitação' }}</button>
<a href="{{ route('requisitions.index') }}">Ver solicitações</a></div>
</form>
<template id="line-template">@include('requisitions.line',['index'=>'__INDEX__','line'=>['item_id'=>'','quantity'=>1]])</template>
</div>
<script>
(() => {
 const container=document.getElementById('request-lines');
 const addButton=document.getElementById('add-line');
 function updateButtons() {
  container.querySelectorAll('[data-remove-line]').forEach(button=>{
   button.disabled=container.children.length===1;
   button.title=button.disabled ? 'Mantenha pelo menos um item na solicitação' : 'Remover este item';
  });
  addButton.disabled=container.children.length>=50;
 }
 let index=Math.max(-1,...Array.from(container.querySelectorAll('[data-line]'), row=>Number(row.dataset.line)))+1;
 document.getElementById('add-line').addEventListener('click',()=>{
  if(container.children.length>=50) return;
  const html=document.getElementById('line-template').innerHTML.replaceAll('__INDEX__',String(index++));
  container.insertAdjacentHTML('beforeend',html);
  document.dispatchEvent(new CustomEvent('item-search:initialize', { detail: container }));
  updateButtons();
 });
 container.addEventListener('click',event=>{
  const button=event.target.closest('[data-remove-line]');
  if(button && container.children.length>1) button.closest('[data-line]').remove();
  updateButtons();
 });
 updateButtons();
})();
</script>
@endsection
