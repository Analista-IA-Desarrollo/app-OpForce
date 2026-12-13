<!DOCTYPE html>
<html lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title></title>

		<style type="text/css">
			@page {
				margin-top: 120px;
				margin-bottom: 82px;
				margin-left: 40px;
				margin-right: 40px;
			}

			.page-break {
				page-break-after: always;
			}

			body {
				padding-left: 20px;
				padding-right: 20px;
				font-family: Arial Narrow, Arial, sans-serif;
				font-size: 12px;
			}

			.header,
			.footer {
				position: fixed;
				left: 20px;
				right: 20px;
			}

			.header {
				top: -120px;
			}

			.title {
				position: absolute;
				top: -90px;
				width: 100%;
				text-align: center;
			}

			.title>h2 {
				margin-bottom: 0;
			}

			.title>h3 {
				margin-top: 0;
			}

			.footer {
				bottom: -55px;
				font-size: 12px;
				color: #606060;
				text-align: right;
			}

			thead {
				background-color: LightGray;
			}

			table {
				border-collapse: collapse;
				border: none;
			}

			td,
			th {
				border: 1px solid black;
				padding: 4px 10px;
			}

			.td-text {
				text-align: justify;
			}
			.text-left, .td-currency {
				text-align: end;
			}

			.td-number {
				text-align: center;
				width: 50px;
			}
		</style>
		@stack('head')
	</head>

	<body>

		<div class="header">
			<p align="right">
			</p>
		</div>

		@yield('content')

		@yield('signature')

		<div class="footer">
			<div align="right" style="font-size: 10px;">
				<span style=""><!--Este documento fue generado por el sistema de información - Siamo© - powered by Diheke--></span>
			</div>
		</div>
	</body>
</html>
