<li class="list-group-item" style="padding: 5px 15px">
	<div class="row">
		<div class="item-label col-xs-4"><strong>{{ $label }}:</strong></div>
		<div @if (isset($id)) id="{{ $id }}" @endif class="item-value col-xs-8">{!! $value !!}</div>
	</div>
</li>
