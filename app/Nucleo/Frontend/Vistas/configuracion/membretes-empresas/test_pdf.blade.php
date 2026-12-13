@extends('nucleo.cartas.letter')
@section('content')
	<p align="center">
		<b>{{ $empleador->EMPL_RAZONSOCIAL }}</b><br>
		<b>NIT: {{ number_format($empleador->EMPL_NIT, 0, ',', '.') }}</b>
	</p>
	<p align="center">
		<b>{{ $title }}</b>
	</p>
	<p align="justify">
		{{ $body }}
	</p>
	<p align="justify">
		Lorem ipsum dolor sit amet, consectetur adipiscing elit. Phasellus non nisl eu ipsum rhoncus luctus ac et purus. Proin
		in laoreet metus, a sodales velit. Interdum et malesuada fames ac ante ipsum primis in faucibus. Donec lacinia posuere
		justo viverra accumsan. Sed eleifend, tellus a feugiat aliquam, sem turpis pulvinar est, eu efficitur sapien libero vel
		arcu. Praesent sagittis turpis orci, sit amet rutrum dolor rutrum gravida. Vivamus tincidunt dignissim magna, eu tempor
		massa tempor eu. Aenean ultricies erat in augue sagittis lacinia. Nam purus metus, ultricies congue egestas ac, congue
		nec libero. Etiam lobortis sit amet enim eget efficitur. Cras fermentum tincidunt dolor a ullamcorper. Cras iaculis
		venenatis felis sit amet rhoncus. In et nulla tristique lacus tempus ultricies ut vel lectus.
	</p>

	<p align="justify">
		En constancia se firma a los {{ number_to_letter($today->day) }} ({{ $today->day }}) días del mes de
		{{ trans('dates.' . ucfirst($today->format('F'))) }} del {{ number_to_letter($today->year) }} ({{ $today->year }}).
	</p>
@endsection
@include('nucleo.cartas.signature')
