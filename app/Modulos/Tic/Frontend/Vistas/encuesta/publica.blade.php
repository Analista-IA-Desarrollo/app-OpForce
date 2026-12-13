<!doctype html>
{{-- Página pública de la encuesta de sistemas (sin sesión, enlace personal). Estados: ok | respondida | cerrada | invalida | gracias --}}
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<meta name="robots" content="noindex">
	<title>Encuesta de sistemas</title>
	<style>
		:root { --bg: #F4F7F8; --card: #fff; --text: #17243D; --muted: #5E6E74; --line: #DCE4E7; --brand: #18509E; --ok: #2F855A; --bad: #C0392B; --pick: #E8F1F4; }
		@media (prefers-color-scheme: dark) { :root { --bg: #0F171B; --card: #17243D; --text: #E4ECEF; --muted: #93A4AA; --line: #2A3A41; --brand: #4A86D6; --ok: #5FC48E; --bad: #F07A6C; --pick: #1F3640; } }
		* { box-sizing: border-box; }
		body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
		.c { max-width: 660px; margin: 4vh auto; padding: 24px 22px; background: var(--card); border: 1px solid var(--line); border-radius: 16px; }
		@media (max-width: 700px) { .c { margin: 0; border-radius: 0; border-width: 0 0 1px; min-height: 100vh; padding: 20px 16px; } }
		small.k { color: var(--muted); letter-spacing: .06em; font-size: 12px; font-weight: 700; }
		h1 { font-size: 22px; margin: 6px 0 10px; }
		p { margin: 0 0 12px; }
		.mu { color: var(--muted); }
		.s { border-top: 1px solid var(--line); padding: 16px 0; }
		.s > b { display: block; font-size: 17px; margin-bottom: 10px; }
		.o { display: flex; flex-wrap: wrap; gap: 8px; }
		.o label { cursor: pointer; position: relative; }
		.o input { position: absolute; opacity: 0; width: 1px; height: 1px; }
		.o span { display: inline-block; min-width: 46px; min-height: 44px; line-height: 26px; text-align: center; padding: 9px 12px; border: 1px solid var(--line); border-radius: 10px; font-size: 16px; background: var(--card); }
		.o input:checked + span { background: var(--brand); border-color: var(--brand); color: #fff; font-weight: 700; }
		.o input:focus-visible + span { outline: 3px solid var(--brand); outline-offset: 2px; }
		.o .na span { color: var(--muted); }
		.o .na input:checked + span { background: var(--muted); border-color: var(--muted); color: #fff; }
		.esc { display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); max-width: 300px; margin: 0 0 6px; }
		details { margin-top: 10px; } summary { cursor: pointer; color: var(--muted); font-size: 14px; }
		textarea { width: 100%; min-height: 70px; margin-top: 6px; padding: 8px 10px; border: 1px solid var(--line); border-radius: 10px; background: var(--card); color: var(--text); font: inherit; }
		button { margin-top: 18px; background: var(--brand); color: #fff; border: 0; font-weight: 700; padding: 13px 24px; border-radius: 10px; font-size: 16px; cursor: pointer; width: 100%; max-width: 320px; }
		button:disabled { opacity: .55; }
		.ok { color: var(--ok); } .er { color: var(--bad); font-weight: 600; }
		.falta { background: color-mix(in srgb, var(--bad) 8%, transparent); margin: 0 -12px; padding-left: 12px; padding-right: 12px; border-radius: 10px; }
	</style>
</head>
<body>
<main class="c">
	<small class="k">PLATAFORMA TI · ENCUESTA DE SISTEMAS</small>
	@if ($estado === 'gracias')
		<h1 class="ok">¡Gracias!</h1>
		<p>Tus respuestas llegaron al área de TI. Ya puedes cerrar esta pestaña.</p>
	@elseif ($estado === 'respondida')
		<h1 class="ok">Ya respondiste esta encuesta</h1>
		<p>¡Gracias por tu tiempo! Ya registramos tus respuestas.</p>
	@elseif ($estado === 'cerrada')
		<h1>La encuesta ya cerró</h1>
		<p>Esta encuesta estuvo abierta hasta el {{ $cierra }}. Gracias por tu interés; en tres meses habrá otra.</p>
	@elseif ($estado === 'invalida')
		<h1>No se pudo abrir la encuesta</h1>
		<p class="er">El enlace de la encuesta no es válido.</p>
		<p class="mu">Si el enlace venía de la plataforma anterior, ya no funciona: espera la próxima encuesta o escribe al área de TI.</p>
	@else
		<h1>Hola{{ $nombre ? ' '.$nombre : '' }}, ¿cómo te va con los sistemas?</h1>
		<p>Califica cada sistema de <b>1</b> (muy mal) a <b>5</b> (excelente). Si no lo usas, marca <b>No aplica</b>. Responde todo en esta misma página y envía al final; los comentarios son opcionales.</p>
		@if ($errors->any())<p class="er" role="alert">{{ $errors->first() }}</p>@endif
		<form method="POST" action="{{ route('tic.encuesta.responder', $token) }}" id="f" novalidate>@csrf
			<div class="esc"><span>1 = muy mal</span><span>5 = excelente</span></div>
			@foreach ($sistemas as $i => $s)
				<fieldset class="s" id="f{{ $i }}" style="border:0;border-top:1px solid var(--line);margin:0;min-width:0">
					<legend style="padding:0;float:left;width:100%;font-weight:700;font-size:17px;margin-bottom:10px">{{ $s }}</legend>
					<div class="o" style="clear:both">
						@foreach ([1, 2, 3, 4, 5] as $n)<label><input type="radio" name="cal[{{ $i }}]" value="{{ $n }}" @checked(old('cal.'.$i) == (string) $n)><span>{{ $n }}</span></label>@endforeach
						<label class="na"><input type="radio" name="cal[{{ $i }}]" value="NA" @checked(old('cal.'.$i) === 'NA')><span>No aplica</span></label>
					</div>
					<details @if(old('com.'.$i)) open @endif><summary>Cuéntanos por qué (opcional)</summary>
						<textarea name="com[{{ $i }}]" maxlength="500" aria-label="Comentario sobre {{ $s }}" placeholder="Qué funciona bien o qué te gustaría que mejorara">{{ old('com.'.$i) }}</textarea></details>
				</fieldset>
			@endforeach
			<p id="r" class="er" role="alert" aria-live="polite"></p>
			<button id="b" type="submit">Enviar mis respuestas</button>
		</form>
		<p class="mu" style="font-size:13px;margin-top:14px">El enlace es personal.@if($cierra) La encuesta está abierta hasta el {{ $cierra }}.@endif</p>
		<script>
			(function () {
				var f = document.getElementById('f'), n = {{ count($sistemas) }};
				f.addEventListener('submit', function (e) {
					var falta = 0, primero = null;
					for (var i = 0; i < n; i++) {
						var g = document.getElementById('f' + i), x = f.querySelector('input[name="cal[' + i + ']"]:checked');
						if (!x) { falta++; g.classList.add('falta'); if (!primero) primero = g; } else g.classList.remove('falta');
					}
					if (falta) {
						e.preventDefault();
						document.getElementById('r').textContent = 'Te falta responder ' + falta + (falta === 1 ? ' sistema' : ' sistemas') + ' (si no lo usas, marca No aplica).';
						primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
						return;
					}
					document.getElementById('b').disabled = true;
					document.getElementById('r').textContent = '';
				});
			})();
		</script>
	@endif
</main>
</body>
</html>
