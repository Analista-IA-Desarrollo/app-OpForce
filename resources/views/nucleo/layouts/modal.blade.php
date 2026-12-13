<html>
	<head>
		@stack('head')
		<style type="text/css">
			.modal-dialog {
				overflow-y: initial !important
			}

			.modal-body {
				max-height: calc(100vh - 200px);
				overflow-y: auto;
			}
		</style>
	</head>
	<body>
		@yield('section')
		@stack('modals')
		@stack('scripts')
	</body>
</html>
