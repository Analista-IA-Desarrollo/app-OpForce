@extends('nucleo.cartas.letter')

@section('content')
	<p align="left" style="font-family:Arial Narrow, Arial, sans-serif; font-size: 13px;">
		{{ ucfirst(strtolower($empleador->ciudad_domicilio->CIUD_NOMBRE)) }},
		{{ \Carbon\Carbon::parse($salida->SALI_FECHAPROCESO)->day }} de
		{{ strtolower(trans('dates.' . ucfirst(\Carbon\Carbon::parse($salida->SALI_FECHAPROCESO)->format('F')))) }} de
		{{ \Carbon\Carbon::parse($salida->SALI_FECHAPROCESO)->year }} <br><br>
	</p>

	<p align="left" style="font-family:Arial Narrow, Arial, sans-serif; font-size: 13px;">
		Sr(a). <b>{{ $tercero->TERC_NOMBRE }}</b><br>
		CC {{ number_format($tercero->TERC_IDENTIFICACION, 0, ',', '.') }} <br>
		{{-- ucfirst(strtolower($contrato->cargo->CARG_DESCRIPCION)) --}}
	</p> <br>

	<p align="left" style="font-family:Arial Narrow, Arial, sans-serif; font-size: 13px;">
		<b>REF: Acta de entrega de Dotación y/o Elementos de Protección Personal </b>
	</p> <br>

	<p align="justify" style="font-family:Arial Narrow, Arial, sans-serif; font-size: 13px;">
		Para dar cumplimiento a lo establecido en el artículo 230 del Código Sustantivo del Trabajo, nos permitimos hacer
		entrega de la dotación y/o elementos de protección personal descritos a continuación: <br><br>

		@foreach ($salidas as $salid)
			&nbsp; &nbsp;•
			{{ '(' . numero($salid->SALI_CANTIDAD) . ')' . ' ' . $salid->producto->PROD_DESCRIPCION . ' Talla: ' . $salid->talla->TADO_NOMBRE }}
			<br>
		@endforeach
		<br><br>
		El trabajador aquí firmante hace constar que recibió real y materialmente los elementos descritos en el presente
		documento y declara que {{ $empleador->EMPL_RAZONSOCIAL }} se encuentra a PAZ Y SALVO por concepto de dotación a la
		fecha de la firma de este documento, en cumplimiento de las disposiciones legales vigentes, el Reglamento Interno de
		Trabajo, la política del sistema de seguridad y salud en el trabajo y según las disposiciones que apliquen. El
		trabajador se compromete a <b> hacer uso adecuado de los elementos que le entregan para su seguridad y cuidado</b> de
		acuerdo a las actividades que realiza en la empresa.

	</p>

	<p align="justify" style="font-family:Arial Narrow, Arial, sans-serif; font-size: 13px;">
		El trabajador se obliga a utilizar adecuadamente durante la jornada laboral la Dotación y/o Elementos de Protección
		Personal recibidos y mantenerlos en buen estado, dando cumplimiento a las normas de seguridad y salud en el trabajo que
		contribuyen a su bienestar físico, psicológico y social.
	</p>
	<br>

	<div style="float: left; text-align: justify; font-family:Arial Narrow, Arial, sans-serif; font-size: 13px;">
		RECIBE: <br><br>
		____________________________________ <br>
		<b>{{ $tercero->TERC_NOMBRE }} </b><br>
		CC {{ number_format($tercero->TERC_IDENTIFICACION, 0, ',', '.') }} <br>
		Fecha:
	</div>
	<div style="float: right; text-align: justify; font-family:Arial Narrow, Arial, sans-serif; font-size: 13px;">
		ENTREGA: <br><br>
		____________________________________ <br>
		<b> DEPARTAMENTO ADMINISTRATIVO </b><br>
		NIT: {{ number_format($empleador->EMPL_NIT, 0, ',', '.') }} <br>
	</div>
@endsection
