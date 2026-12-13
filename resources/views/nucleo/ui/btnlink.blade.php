<a href="{{ $href }}" class="btn btn-{{ $type ? $type : 'default' }}" role="button"
	@if (isset($id)) id="{{ $id }}" @endif>
	@if ($icon)
		<i class="fas fa-{{ $icon }} fa-fw" aria-hidden="true"></i>
	@endif {{ $text }}
</a>
