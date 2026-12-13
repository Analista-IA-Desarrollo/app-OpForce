@extends('nucleo.layouts.menu')
@section('title', '/ Home')

@section('page_heading')
	<div class="row">
		<span id="titulo">
			Hola
			{{ ucwords(mb_strtolower(Auth::user()->name)) }}
		</span>
		<span id="btns-top" class="pull-right">
		</span>
	</div>
@endsection

@section('section')

@endsection
