<div class="request-line" data-line="{{ $index }}">
<p><label for="item-{{ $index }}">Item / equipamento</label><select data-item-search id="item-{{ $index }}" name="lines[{{ $index }}][item_id]" required>
<option value="">Selecione</option>
@foreach($items as $item)<option value="{{ $item->id }}" @selected(($line['item_id']??'')==$item->id)>{{ $item->code }} — {{ $item->name }} ({{ $item->tracking_type==='individual' ? 'Com patrimônio' : 'Por quantidade' }})</option>@endforeach
</select></p>
<p><label for="quantity-{{ $index }}">Quantidade</label><input id="quantity-{{ $index }}" name="lines[{{ $index }}][quantity]" type="number" min="1" max="10000" required value="{{ $line['quantity']??1 }}"></p>
<button type="button" data-remove-line>Remover item</button>
</div>
