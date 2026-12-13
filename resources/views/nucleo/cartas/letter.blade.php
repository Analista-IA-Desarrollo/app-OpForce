<!DOCTYPE html>
<html lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title></title>

		<style type="text/css">
			@page {
				margin-top: 120px;
				margin-bottom: 70px;
				margin-left: 40px;
				margin-right: 40px;
			}

			.page-break {
				page-break-after: always;
			}

			body {
				padding-top: 50px;
				padding-left: 20px;
				padding-right: 20px;
				font-family: Arial Narrow, Arial, sans-serif;
			}

			.header,
			.footer {
				position: fixed;
				left: 20px;
				right: 20px;
			}

			.header {
				top: -100px;
			}

			.header .encabezadoEmpl {
				font-size: 12px;
				text-align: right;
				float: right;
			}

			.header hr {
				color: gray;
			}

			.footer {
				bottom: -55px;
				font-size: 12px;
				color: #606060;
				text-align: right;
			}

			.title {
				text-align: center;
			}

			.title>h2 {
				margin-bottom: 0;
			}

			.title>h3,
			.title>h4 {
				margin-top: 0;
			}

			thead {
				background-color: LightGray;
			}

			table {
				border-collapse: collapse;
			}

			td,
			th {
				border: 1px solid gray;
				padding: 4px 10px;
			}

			.td-text {
				text-align: justify;
			}

			.td-number,
			.td-date {
				text-align: center;
			}

			.td-number {
				width: 50px;
			}
			.text-left, .td-currency {
				text-align: end;
			}


			@if (isset($empleador) && file_exists(public_path('assets/images/empleadores/') . $empleador->EMPL_ID . '/background-image.png'))
				#backgroundImage {
					position: absolute;
					top: 0;
					left: 0;
					height: 100%;
					width: 100%;
					background-image: url('{{ asset_pdf('assets/images/empleadores/' . $empleador->EMPL_ID . '/background-image.png') }}');
					background-position: center center;
					background-repeat: no-repeat;
					z-index: -100;
					opacity: .6;
				}
			@endif
		</style>
		@stack('head')
	</head>

	<body>

		<div id="backgroundImage"></div>

		@rinclude('header')
		@rinclude('footer')

		<div class="content">
			@yield('content')
		</div>

		@yield('signature')

	</body>
</html>
