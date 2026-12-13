<div class="{{ isset($class) ? $class : 'col-xs-12 col-md-6 col-lg-3' }}">
	<div class="thumbnail">
		<img src="{{ isset($url) ? $url : '#' }}" 
			alt="{{ $label }}" 
			class="media-object" 
			width="{{ isset($width) ? $width : '' }}" 
			height="{{ isset($height) ? $height : '' }}" 
			style="border:1px solid !important{{ isset($maxWidth) ? ';max-width:' . $maxWidth : '' }}"
		>
		<x-forms.input type="file" column=" caption" :name="$name" :label="$label" accept="image/*" required />
	</div>
</div>

@once
	@push('head')
		<style type="text/css">
			.caption>.form-group {
				margin-left: 0px;
				margin-right: 0px;
			}
		</style>
	@endpush
@endonce
