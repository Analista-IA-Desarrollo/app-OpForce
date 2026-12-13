<nav role="navigation">
	<div class="navbar-default sidebar" role="navigation" @style([
		    'display: none' => ($_COOKIE['sidebarClosed'] ?? '1')==='1',
		])>

		<div class="sidebar-nav navbar-collapse collapse" id="sidebar-area" aria-expanded="false">

			<a id="btn-menu-toogle" class="btn btn-xs btn-link" href="#">
				<i class="fas fa-{{!isset($_COOKIE['sidebarClosed']) || $_COOKIE['sidebarClosed']!=='1' ? 'caret-left' : 'caret-right'}}"></i>
			</a>

			<ul class="nav" id="sidebar">

				@rinclude('menu-left-search')

				@if ($menusLeft = session()->get('menusLeft'))
					@foreach ($menusLeft as $key => $item)
						<li class="nav nav-first-level">
							<a href="{{ isset($item['MENU_URL']) ? url($item['MENU_URL']) : '#' }}"
								target="{{ Str::startsWith($item['MENU_URL'], 'http') ? '_blank' : '' }}" class="dropdown-collapse">
								<i class="{{ $item['MENU_ICON'] }} fa-fw"></i> <span class="side-menu-title">{{ $item['MENU_LABEL'] }}</span>
								@if ($item['submenu'] != [])
									<i class="fas arrow"></i>
								@endif
							</a>

							@include('nucleo.menu.menu-left-list', ['item' => $item, 'nivel' => 2])

						</li>
					@endforeach
				@endif
			</ul>
		</div>
		<!-- /.sidebar-collapse -->
	</div>
</nav>
<!-- /.navbar-static-side -->
