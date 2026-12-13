{{-- Estilos comunes de los PDF de órdenes (compra y trabajo). Se usa dentro de @push('head'). --}}
	<style type="text/css">
		body {
			font-family: Helvetica, Futura, Arial, Verdana, sans-serif;
		}

		table {
			border-collapse: collapse;
			border-radius: 10px;
			overflow: hidden;
			border: 1px solid black !important;
			width: 690px;
			background-color: white;
			font-size: 11px;
		}

		td,
		th {
			padding-left: 5px;
			padding-right: 5px;
		}

		.title>h4 {
			margin-bottom: 0px;
		}

		.title>h5 {
			margin-top: 0px;
		}

		h4 {
			margin-bottom: 5px;
		}

		table.noborder>tbody>tr>td,
		table.noborder>thead>tr>th,
		table.noborder>tfoot>tr>td {
			border: none;
		}

		table.tb-reporte>tbody>tr>td {
			border-bottom: 1px solid LightGray !important;
		}

		thead,
		tfoot {
			background-color: LightGray;
			font-weight: bold;
		}

		.tb-empleado {
			font-size: 10px;
		}

		.tb-empleado>tbody>tr>td.td-title {
			width: 40px;
			padding-right: 0px;
		}

		.tb-empleado>tbody>tr>td.td-data {
			width: 260px;
			padding-left: 0px;
		}

		.tb-reporte {}

		.td-title {
			font-weight: bold;
		}

		.td-data {}

		.td-number {
			text-align: right;
			padding-right: 5px;
		}

		.td-12 {
			width: 690px;
		}

		.td-8 {
			width: 460px;
		}

		.td-6 {
			width: 345px;
		}

		.td-3 {
			width: 172.5px;
		}

		.td-2 {
			width: 115px;
		}

		.td-1 {
			width: 57.5px;
		}

		.text {
			font-size: 11px;
		}

		.foot {
			font-size: 8px;
			padding-left: 5px;
			display: flex;
		}

		#logo-diheke img {
			height: 30px;
			float: left;
			margin-left: 0px;
		}

	</style>
