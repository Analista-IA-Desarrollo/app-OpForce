<div class="col-xs-{{ isset($column) ? $column : 12 }} {{ isset($hidden) ? 'hide' : '' }}">
	<div class="media">
		<div class="media-body media-middle">
			<x-forms.input type="file" column=" " :name="$name" :label="$label" accept="image/*" required />
		</div>
		<div class="media-right">
			<img src="{{ $url }}" 
				alt="{{ $label }}" 
				class="media-object" 
				width="{{ isset($width) ? $width : '' }}" 
				height="{{ isset($height) ? $height : '' }}" 
				style="border:1px solid !important"
			>
		</div>
	</div>
</div>

@once
	@push('head')
		<style type="text/css">
			@media only screen and (max-width: 992px) {
				.media-right {
					display: table !important;
					/*padding-left: 0px;*/
					position: relative;
					top: -15px;
					float: right !important;
				}
			}
		</style>
	@endpush
@endonce
