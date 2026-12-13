@if ($item['submenu'] != [])
	<ul class="nav nav-{{ number_to_ordinal($nivel) }}-level collapse">
		@foreach ($item['submenu'] as $submenu)
			<li class="{{ $submenu['submenu'] != [] ? 'nav-header-level' : 'nav-body-level' }}">
				<a href="{{ isset($submenu['MENU_URL']) ? url($submenu['MENU_URL']) : '#' }}"
					target="{{ Str::startsWith($submenu['MENU_URL'], 'http') ? '_blank' : '' }}" class="dropdown-collapse">
					<i class="{{ $submenu['MENU_ICON'] }} fa-fw"></i>
					<span class="{{ $submenu['submenu'] != [] ? 'side-menu-title' : '' }}"
						style="display: {{ $submenu['submenu'] != [] ? 'inline !important;padding-left: 5px;' : '' }}">
						{{ $submenu['MENU_LABEL'] }}
					</span>
					@if ($submenu['submenu'] != [])
						<i class="fas arrow"></i>
					@endif
				</a>

				@if ($submenu['submenu'] != [])
					@include('nucleo.menu.menu-left-list', ['item' => $submenu, 'nivel' => $nivel + 1])
				@endif
			</li>
		@endforeach
	</ul>
@endif
