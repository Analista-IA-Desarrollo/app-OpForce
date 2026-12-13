{{-- Plataforma TI · Detalle de un caso (abrirCaso html:2983-3102): datos, edición del equipo, casos parecidos, adjuntos y seguimiento. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$s->codigo)

@php
	$M = \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::class;
	$estado = $M::estado($s->TISO_ESTADO);
	$prio = $M::prioridad($s->TISO_PRIORIDAD);
	$dt = fn ($v) => $v ? $v->format('Y-m-d\TH:i') : '';
	$fh = fn ($v) => $v ? $v->format('d/m/Y H:i') : '—';
	$origen = ['formulario' => 'Formulario', 'manual' => 'Manual', 'correo-qr' => 'QR del equipo'][$s->TISO_ORIGEN] ?? 'Mesa de servicios';
	$soloLectura = ! $cap['equipo'] && ! $esSolicitante;
	$abierto = $s->abierta;
@endphp

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $s->codigo }} <span class="cp-h-sub">{{ Str::limit($s->TISO_TITULO, 70) }}</span></span>
		<span id="btns-top" class="pull-right">
			@if ($cap['todo'])<a class="btn btn-default" href="{{ route('tic.pti.casos.index') }}"><i class="fas fa-list"></i> Casos</a>@endif
			<a class="btn btn-default" href="{{ route('tic.pti.solicitudes') }}"><i class="fas fa-inbox"></i> Mis solicitudes</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12 pti-wrap">
		@include('tic::soporte._base')
		<div class="tic-show">
			<div class="tic-show__main">
				<section class="eg-card tic-head" style="--c: {{ $M::colorPrioridad($prio) }};">
					<div class="tic-head__top">
						@include('tic::soporte._estado', ['estado' => $s->TISO_ESTADO])
						@include('tic::soporte._prioridad', ['prioridad' => $s->TISO_PRIORIDAD])
						@if ($s->TISO_REINCIDENTE)<span class="pti-chip" style="--c:#E8457A"><i class="fas fa-rotate"></i> Reincidente</span>@endif
					</div>
					<h2>{{ $s->TISO_TITULO }}</h2>
					<p class="pti-nota">{{ collect([$s->codigo, $s->TISO_EMPRESA, $s->TISO_LINEA, 'Creado '.$fh($s->TISO_FECHACREADO), $origen])->filter()->implode(' · ') }}</p>
					<div class="tic-desc" style="margin-top:10px">{!! $s->TISO_DESCRIPCION ? nl2br(e($s->TISO_DESCRIPCION)) : '<span class="pti-nota">Sin descripción.</span>' !!}</div>
				</section>

				@if ($usuario)
					@include('tic::soporte.casos._usuario', ['u' => $usuario])
				@endif

				{{-- Quien pidió el caso: confirmar el cierre, reabrir o calificar --}}
				@if ($esSolicitante && $s->TISO_ESTADO === 'resuelta')
					<section class="eg-card tic-rate">
						<h3><i class="fas fa-circle-check"></i> El equipo marcó tu caso como resuelto</h3>
						<p>Confirma el cierre y califica la atención. Si el problema sigue, cuéntanos qué pasa y lo reabrimos.</p>
						<form method="POST" action="{{ route('tic.pti.casos.cerrar', $s->TISO_ID) }}" class="pti-wrap" style="gap:10px">
							@csrf
							<div class="pti-estrellas" role="radiogroup" aria-label="Calificación">
								@foreach ([1 => ['Mala', '#E8457A'], 2 => ['Regular', '#F5A623'], 3 => ['Aceptable', '#F5D423'], 4 => ['Buena', '#8BD35A'], 5 => ['Excelente', '#2FBF71']] as $n => [$t, $col])
									<label style="--c: {{ $col }};"><input type="radio" name="calificacion" value="{{ $n }}"><span>{{ $n }} · {{ $t }}</span></label>
								@endforeach
							</div>
							<input type="text" class="tic-in" name="comentario" maxlength="500" placeholder="¿Algo que quieras decirle al equipo? (opcional)">
							<div class="tic-reply__bar">
								<button class="eg-btn eg-btn--area"><i class="fas fa-check"></i> Confirmar y cerrar el caso</button>
								<button type="button" class="eg-btn eg-btn--line" data-pti-abrir="reabrir"><i class="fas fa-rotate-left"></i> No quedó resuelto (reabrir)</button>
							</div>
							<p class="pti-nota">Si no eliges calificación, el caso se cierra sin calificar.</p>
						</form>
					</section>
					<dialog class="cp-dialog" id="reabrir">
						<form method="POST" action="{{ route('tic.pti.casos.reabrir', $s->TISO_ID) }}">
							@csrf
							<h3><i class="fas fa-rotate-left"></i> Reabrir el caso</h3>
							<label class="tic-fields">Motivo *<textarea name="motivo" rows="4" maxlength="1000" required placeholder="¿Qué sigue fallando?"></textarea></label>
							<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-rotate-left"></i> Reabrir</button></footer>
						</form>
					</dialog>
				@elseif ($esSolicitante && $s->abierta && ! $usuario)
					{{-- Quien pidió el soporte puede cerrarlo en un clic si ya se le solucionó (sin esperar a que TI lo marque resuelto) --}}
					<section class="eg-card tic-rate">
						<h3><i class="fas fa-hand-sparkles"></i> ¿Ya se solucionó?</h3>
						<form method="POST" action="{{ route('tic.pti.casos.cerrar', $s->TISO_ID) }}" class="tic-reply__bar" onsubmit="return confirm('¿Cerrar el caso {{ $s->codigo }}? Usa esto si ya quedó funcionando.')">
							@csrf
							<button class="eg-btn eg-btn--area"><i class="fas fa-check"></i> Sí, ya quedó: cerrar el caso</button>
							<span class="pti-nota">Si aún no, escríbele al equipo abajo en Seguimiento.</span>
						</form>
					</section>
				@elseif ($esSolicitante && $s->TISO_ESTADO === 'cerrada' && ! $s->TISO_CALIFICACION)
					<section class="eg-card tic-rate">
						<h3><i class="fas fa-star"></i> Calificar la atención</h3>
						<form method="POST" action="{{ route('tic.pti.casos.calificar', $s->TISO_ID) }}" class="pti-wrap" style="gap:10px">
							@csrf
							<div class="pti-estrellas" role="radiogroup" aria-label="Calificación">
								@foreach ([1 => ['Mala', '#E8457A'], 2 => ['Regular', '#F5A623'], 3 => ['Aceptable', '#F5D423'], 4 => ['Buena', '#8BD35A'], 5 => ['Excelente', '#2FBF71']] as $n => [$t, $col])
									<label style="--c: {{ $col }};"><input type="radio" name="calificacion" value="{{ $n }}" required><span>{{ $n }} · {{ $t }}</span></label>
								@endforeach
							</div>
							<input type="text" class="tic-in" name="comentario" maxlength="500" placeholder="Comentario (opcional)">
							<div><button class="eg-btn eg-btn--area"><i class="fas fa-star"></i> Calificar</button></div>
						</form>
					</section>
				@endif

				@if ($parecidos)
					<section class="eg-card" data-pti-parecidos="{{ route('tic.pti.casos.parecidos', $s->TISO_ID) }}">
						<h3 class="tic-side-h"><i class="fas fa-lightbulb"></i> Casos parecidos ya resueltos <small class="pti-nota">(solo lo ve el equipo)</small></h3>
						<div data-pti-parecidos-lista><p class="pti-nota"><i class="fas fa-spinner fa-spin"></i> Buscando…</p></div>
					</section>
				@endif

				@if ($cap['equipo'])
					<section class="eg-card" id="editar">
						<h3 class="tic-side-h"><i class="fas fa-pen-to-square"></i> Atender el caso</h3>
						<form method="POST" action="{{ route('tic.pti.casos.update', $s->TISO_ID) }}" class="tic-fields" data-pti-caso data-pti-editar>
							@csrf @method('PUT')
							<input type="hidden" name="_reincidente" value="1">
							<div class="tic-2col">
								<label>Estado
									<select name="estado" data-pti-estado>
										@foreach ($estados as $e)
											@continue($e === 'Cerrado' && ! $cap['admin'] && $estado !== 'Cerrado')
											<option @selected($estado === $e)>{{ $e }}</option>
										@endforeach
									</select>
								</label>
								<label>Prioridad<select name="prioridad">@foreach ($prioridades as $p)<option @selected($prio === $p)>{{ $p }}</option>@endforeach</select></label>
							</div>
							<label>Responsable
								<select name="responsable">
									<option value="">Sin responsable</option>
									@if (! $s->TISO_ASIGNADO && $s->TISO_RESPONSABLECORREO)<option value="actual" selected>{{ $s->TISO_RESPONSABLECORREO }} (ya no está en el equipo)</option>@endif
									@if ($s->TISO_ASIGNADO && ! isset($tecnicos[$s->TISO_ASIGNADO]))<option value="actual" selected>{{ $responsable }} (ya no está en el equipo)</option>@endif
									@foreach ($tecnicos as $t)<option value="{{ $t['id'] }}" @selected((int) $s->TISO_ASIGNADO === $t['id'])>{{ $t['nombre'] }}{{ $t['id'] === auth()->id() ? ' (yo)' : '' }}</option>@endforeach
								</select>
							</label>
							<p class="pti-nota">El estado se mueve solo: al responder pasa a En proceso (y arranca el inicio de la atención) y con «Responder y marcar resuelto» queda Resuelto. Aquí solo cámbialo si hace falta (p. ej. En espera).</p>
							<details>
								<summary class="pti-nota" style="cursor:pointer">Clasificación (opcional: cliente, negocio, tipo, caída, reincidente)</summary>
								<div class="tic-fields" style="margin-top:10px">
									<div class="tic-2col">
										<label>Cliente<select name="cliente"><option value=""></option>@foreach (array_unique(array_filter([...$clientes, $s->TISO_CLIENTE])) as $x)<option @selected($s->TISO_CLIENTE === $x)>{{ $x }}</option>@endforeach</select></label>
										<label>Negocio<select name="negocio"><option value=""></option>@foreach (array_unique(array_filter([...$negocios, $s->TISO_NEGOCIO])) as $x)<option @selected($s->TISO_NEGOCIO === $x)>{{ $x }}</option>@endforeach</select></label>
									</div>
									<div class="tic-2col">
										<label>Tipo<select name="tipo" data-pti-tipo><option value=""></option>@foreach (array_unique(array_filter([...$tipos, $s->TISO_TIPO])) as $x)<option @selected($s->TISO_TIPO === $x)>{{ $x }}</option>@endforeach</select></label>
										<label class="pti-check" style="align-self:end"><input type="checkbox" name="reincidente" value="1" @checked($s->TISO_REINCIDENTE)> ¿Reincidente?</label>
									</div>
									<div class="tic-2col" data-pti-caida>
										<label>Caída desde<input type="datetime-local" name="caida_desde" value="{{ $dt($s->TISO_CAIDADESDE) }}"></label>
										<label>Caída hasta<input type="datetime-local" name="caida_hasta" value="{{ $dt($s->TISO_CAIDAHASTA) }}"></label>
									</div>
									@if ($cap['admin'])
										<label>Fecha de cierre (solo si se atendió antes y lo registras tarde)<input type="datetime-local" name="cierre" value="{{ $dt($s->TISO_FECHARESOLUCION) }}" data-pti-cierre></label>
									@endif
								</div>
							</details>
							<details>
								<summary class="pti-nota" style="cursor:pointer">Corregir datos del caso (compañía, línea, asunto, relacionado)</summary>
								<div class="tic-fields" style="margin-top:10px">
									<div class="tic-2col">
										<label>Compañía<select name="empresa">@foreach ($M::empresasDe($s->TISO_LINEA) as $e)<option @selected($s->TISO_EMPRESA === $e)>{{ $e }}</option>@endforeach</select></label>
										<label>Línea de soporte<select name="linea">@foreach (array_unique(array_filter([...$lineas, $s->TISO_LINEA])) as $l)<option @selected($s->TISO_LINEA === $l)>{{ $l }}</option>@endforeach</select></label>
									</div>
									<label>Asunto<input type="text" name="asunto" maxlength="300" value="{{ $s->TISO_TITULO }}" required></label>
									<label>Descripción<textarea name="descripcion" rows="4" maxlength="10000">{{ $s->TISO_DESCRIPCION }}</textarea></label>
									@if ($s->USER_ID || $s->TISO_SOLICITANTECORREO)
										{{-- Ya se sabe quién pidió el caso (lo registró con su usuario o con su correo): no se vuelve a pedir. --}}
										<p class="pti-nota"><b>Solicitante:</b> {{ $s->TISO_SOLICITANTENOMBRE ?: \Illuminate\Support\Facades\DB::table('users')->where('id', $s->USER_ID)->value('name') }}
											@if ($s->TISO_SOLICITANTECORREO) · {{ $s->TISO_SOLICITANTECORREO }} @endif</p>
									@else
										<div class="tic-2col">
											<label>Solicitante<input type="text" name="solicitante_nombre" maxlength="150" value="{{ $s->TISO_SOLICITANTENOMBRE }}"></label>
											<label>Correo del solicitante<input type="email" name="solicitante_correo" maxlength="150" value="{{ $s->TISO_SOLICITANTECORREO }}"></label>
										</div>
									@endif
									<label>Caso relacionado<input type="text" name="relacionado" maxlength="20" value="{{ $s->relacionado?->codigo }}" placeholder="C-0001 o TIC-00012"></label>
								</div>
							</details>
							<div><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar cambios</button></div>
							@unless ($cap['admin'])<p class="pti-nota">El cierre lo confirma quien pidió el caso o un administrador: marca el caso como Resuelto.</p>@endunless
						</form>
					</section>
				@endif

				<section class="eg-card" id="adjuntos">
					<h3 class="tic-side-h"><i class="fas fa-paperclip"></i> Adjuntos</h3>
					@if ($s->adjuntos->isEmpty())
						<p class="pti-nota">Sin archivos.</p>
					@else
						<ul class="pti-adj">
							@foreach ($s->adjuntos as $a)
								<li><i class="fas fa-file"></i><a href="{{ route('tic.pti.casos.archivo', [$s->TISO_ID, $a->TIAJ_ID]) }}" target="_blank" rel="noopener">{{ $a->TIAJ_NOMBRE }}</a>
									<small>{{ $a->TIAJ_TAMANO ? number_format($a->TIAJ_TAMANO / 1024, 0, ',', '.').' KB' : ($a->TIAJ_URLEXTERNA ? 'enlace original' : '') }}</small></li>
							@endforeach
						</ul>
					@endif
					@unless ($soloLectura)
						<form method="POST" action="{{ route('tic.pti.casos.adjuntar', $s->TISO_ID) }}" enctype="multipart/form-data" class="tic-reply__bar">
							@csrf
							<input type="file" name="archivos[]" multiple required accept=".png,.jpg,.jpeg,.gif,.webp,.pdf,.txt,.log,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip" data-pti-archivos aria-label="Archivos">
							<button class="eg-btn eg-btn--line"><i class="fas fa-upload"></i> Adjuntar</button>
						</form>
						<p class="pti-nota">Máximo 3 archivos por envío y 10 por caso, de 4 MB cada uno.</p>
					@endunless
				</section>

				<section class="eg-card tic-chat" id="seguimiento">
					<h3><i class="fas fa-comments"></i> Seguimiento</h3>
					<ol class="tic-chat__list">
						@forelse ($notas as $n)
							@php($autor = $n->TISN_AUTORNOMBRE ?: ($n->autor->name ?? 'Usuario'))
							@if (in_array($n->TISN_TIPO, ['estado', 'sistema'], true))
								<li class="tic-chat__sys"><i class="fas fa-circle-info"></i> {{ $n->TISN_TEXTO }} <time>{{ $fh($n->TISN_FECHACREADO) }}</time></li>
							@else
								<li class="tic-msg {{ (int) $n->USER_ID === auth()->id() ? 'is-mine' : '' }} {{ $n->TISN_TIPO === 'interna' ? 'is-internal' : '' }}">
									<span class="sui-avatar">{{ Str::upper(Str::substr($autor, 0, 1)) }}</span>
									<div class="tic-msg__bubble">
										<header><b>{{ $autor }}</b>@if ($n->TISN_TIPO === 'interna')<em><i class="fas fa-lock"></i> Nota interna</em>@endif<time>{{ $fh($n->TISN_FECHACREADO) }}</time></header>
										<p>{!! nl2br(e($n->TISN_TEXTO)) !!}</p>
										@if ($n->TISN_ARCHIVO)<span class="tic-file"><i class="fas fa-paperclip"></i> {{ $n->TISN_ARCHIVONOMBRE }}</span>@endif
									</div>
								</li>
							@endif
						@empty
							<li class="tic-chat__sys"><i class="fas fa-circle-info"></i> Aún no hay comentarios.</li>
						@endforelse
					</ol>
					@unless ($soloLectura)
						<form method="POST" action="{{ route('tic.pti.casos.comentar', $s->TISO_ID) }}" class="tic-reply">
							@csrf
							<textarea name="texto" rows="3" required maxlength="10000" placeholder="{{ $cap['equipo'] ? 'Escribe el avance o la respuesta…' : 'Escribe al equipo de TI…' }}"></textarea>
							<div class="tic-reply__bar">
								@if ($cap['equipo'])
									<input type="hidden" name="_publico" value="1">
									<label class="tic-internal"><input type="checkbox" name="publico" value="1" checked> Visible para el solicitante (y le llega por correo)</label>
								@endif
								@if ($cap['equipo'] && $s->abierta && ! $usuario)
									<button class="eg-btn eg-btn--line" name="resolver" value="1" title="Envía la respuesta al solicitante y deja el caso Resuelto: él confirma o lo reabre"><i class="fas fa-circle-check"></i> Responder y marcar resuelto</button>
								@endif
								<button class="eg-btn eg-btn--area"><i class="fas fa-paper-plane"></i> {{ $cap['equipo'] ? 'Responder' : 'Enviar' }}</button>
							</div>
						</form>
					@endunless
				</section>
			</div>

			<aside class="tic-show__side">
				@if ($semaforo['texto'])
					<section class="eg-card">
						<b class="pti-sla pti-sla--{{ $semaforo['color'] ?: 'mu' }}" style="font-size:15px"><i class="fas fa-stopwatch"></i> {{ $semaforo['texto'] }}</b>
						<p class="pti-nota">Límite de solución: {{ $fh($s->TISO_VENCESOLUCION) }}</p>
					</section>
				@endif
				<section class="eg-card">
					<dl class="cp-dl">
						<dt>Solicitante</dt><dd>{{ $s->TISO_SOLICITANTENOMBRE ?: '—' }}@if ($s->TISO_SOLICITANTECORREO && ! $esSol)<br><small class="pti-nota">{{ $s->TISO_SOLICITANTECORREO }}</small>@endif</dd>
						@unless ($esSol)<dt>Responsable</dt><dd>{{ $responsable ?: 'Sin asignar' }}</dd>@endunless
						@if ($s->TISO_FECHAINICIO && ! $esSol)<dt>Inicio de la atención</dt><dd>{{ $fh($s->TISO_FECHAINICIO) }}</dd>@endif
						<dt>Respuesta antes de</dt><dd>{{ $fh($s->TISO_VENCERESPUESTA) }}@if ($s->TISO_FECHAPRIMERARESPUESTA) <i class="fas fa-check" title="Respondido el {{ $fh($s->TISO_FECHAPRIMERARESPUESTA) }}"></i>@endif</dd>
						<dt>Solución antes de</dt><dd>{{ $fh($s->TISO_VENCESOLUCION) }}</dd>
						@if ($s->TISO_FECHARESOLUCION)<dt>Resuelto el</dt><dd>{{ $fh($s->TISO_FECHARESOLUCION) }}</dd>@endif
						@if ($s->TISO_FECHACIERRE)<dt>Cerrado el</dt><dd>{{ $fh($s->TISO_FECHACIERRE) }}</dd>@endif
						@unless ($esSol)
							<dt>Horas laborales</dt><dd>{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::num((float) $s->TISO_HORAS, 2) }} h @if ($cap['costos']) · {{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::dinero((float) $s->TISO_COSTO) }}@endif</dd>
						@endunless
						@if ($s->TISO_REAPERTURAS)<dt>Reaperturas</dt><dd>{{ $s->TISO_REAPERTURAS }}</dd>@endif
						@if ($s->relacionado)<dt>Relacionado</dt><dd><a href="{{ route('tic.pti.casos.show', $s->TISO_RELACIONADO) }}">{{ $s->relacionado->codigo }}</a></dd>@endif
						@if ($equipoTxt)<dt>Equipo</dt><dd>{{ $equipoTxt }}</dd>@endif
						@if (! $esSol && ($s->TISO_CLIENTE || $s->TISO_NEGOCIO || $s->TISO_TIPO))<dt>Clasificación</dt><dd>{{ collect([$s->TISO_CLIENTE, $s->TISO_NEGOCIO, $s->TISO_TIPO])->filter()->implode(' · ') }}</dd>@endif
						@if ($s->TISO_CAIDADESDE)<dt>Caída</dt><dd>{{ $fh($s->TISO_CAIDADESDE) }} → {{ $fh($s->TISO_CAIDAHASTA) }}</dd>@endif
						@if ($s->TISO_CALIFICACION)<dt>Calificación</dt><dd class="tic-score">{!! str_repeat('<i class="fas fa-star"></i>', (int) $s->TISO_CALIFICACION) !!}@if ($s->TISO_COMENTARIOCALIFICACION)<br><small class="pti-nota">{{ $s->TISO_COMENTARIOCALIFICACION }}</small>@endif</dd>@endif
					</dl>
				</section>
				@if ($cap['equipo'] && $abierto && ! $s->TISO_ASIGNADO && ! $s->TISO_RESPONSABLECORREO)
					<form method="POST" action="{{ route('tic.pti.casos.tomar', $s->TISO_ID) }}">@csrf<button class="eg-btn eg-btn--area tic-full"><i class="fas fa-hand"></i> Tomar este caso</button></form>
				@endif
				@if ($cap['admin'])
					<form method="POST" action="{{ route('tic.pti.casos.destroy', $s->TISO_ID) }}" onsubmit="return confirm('¿Eliminar el caso {{ $s->codigo }} y sus comentarios?')">
						@csrf @method('DELETE')
						<button class="eg-btn eg-btn--line tic-full"><i class="far fa-trash-can"></i> Eliminar</button>
					</form>
				@endif
			</aside>
		</div>
	</div>
@endsection

@push('scripts')
<script>{!! file_get_contents(app_path('Modulos/Tic/Frontend/Scripts/soporte.js')) !!}</script>
@endpush
