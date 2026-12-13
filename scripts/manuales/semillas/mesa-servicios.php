<?php

// Mesa de servicios de TI · casos de ejemplo de la empleada de prueba (manual.empleado) en cada etapa:
// en proceso con conversación, resuelto por confirmar, nuevo sin responsable (para «Tomar») y cerrado y calificado.
// Idempotente: borra antes los casos de ella (y sus notas y adjuntos).
use App\Models\User;
use App\Modulos\Tic\Backend\Modelos\Nota;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use Illuminate\Support\Facades\DB;

$ana = User::where('username', 'manual.empleado')->firstOrFail();
$ids = DB::table('TIC_SOLICITUDES')->where('USER_ID', $ana->id)->pluck('TISO_ID')->all();
if ($ids) {
    DB::table('TIC_SOLICITUDES')->whereIn('TISO_RELACIONADO', $ids)->update(['TISO_RELACIONADO' => null]);
    DB::table('TIC_SOLICITUDES_NOTAS')->whereIn('TISO_ID', $ids)->delete();
    DB::table('TIC_ADJUNTOS')->whereIn('TISO_ID', $ids)->delete();
    DB::table('TIC_SOLICITUDES')->whereIn('TISO_ID', $ids)->delete();
}

// Técnico del equipo de TI que aparece como responsable (rol ti-equipo en la copia)
$tecnico = User::find(402) ?? User::find(304);
$empresa = 'Siamo Servicios';
$linea = 'Soporte a usuario final e infraestructura';

$caso = function (array $d) use ($ana, $empresa, $linea) {
    return Solicitud::create($d + [
        'TISO_EMPRESA' => $empresa, 'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa), 'TISO_LINEA' => $linea,
        'TISO_ORIGEN' => 'formulario', 'USER_ID' => $ana->id, 'TISO_SOLICITANTENOMBRE' => $ana->name,
        'TISO_SOLICITANTECORREO' => mb_strtolower($ana->email), 'TISO_REINCIDENTE' => false, 'TISO_REAPERTURAS' => 0,
        'TISO_HORAS' => 0, 'TISO_COSTOHORA' => 0, 'TISO_COSTO' => 0,
    ]);
};
$nota = fn (Solicitud $s, string $tipo, string $texto, ?User $u, $cuando, ?string $evento = null) => Nota::create([
    'TISO_ID' => $s->TISO_ID, 'USER_ID' => $u?->id, 'TISN_TIPO' => $tipo, 'TISN_TEXTO' => $texto, 'TISN_EVENTO' => $evento,
    'TISN_AUTORNOMBRE' => $u?->name ?? 'Sistema', 'TISN_FECHACREADO' => $cuando,
]);

// 1) Cerrado y calificado (el más antiguo)
$d = $caso(['TISO_TITULO' => 'Cambio de mouse y teclado dañados', 'TISO_DESCRIPCION' => 'El teclado tiene varias teclas que no responden y el mouse se desconecta.',
    'TISO_PRIORIDAD' => 'baja', 'TISO_ESTADO' => 'cerrada', 'TISO_FECHACREADO' => now()->subDays(12), 'TISO_ASIGNADO' => $tecnico->id,
    'TISO_FECHAASIGNADO' => now()->subDays(12), 'TISO_FECHAPRIMERARESPUESTA' => now()->subDays(12)->addHour(), 'TISO_FECHAINICIO' => now()->subDays(12)->addHour(),
    'TISO_VENCERESPUESTA' => now()->subDays(11), 'TISO_VENCESOLUCION' => now()->subDays(8), 'TISO_FECHARESOLUCION' => now()->subDays(11),
    'TISO_FECHACIERRE' => now()->subDays(10), 'TISO_CALIFICACION' => 5, 'TISO_COMENTARIOCALIFICACION' => '¡Muy rápido, gracias!', 'TISO_HORAS' => 1.5]);
$nota($d, 'comentario', 'Te dejamos un mouse y un teclado nuevos en tu puesto. ¿Funcionan bien?', $tecnico, now()->subDays(11), 'solucion');

// 2) Resuelto: TI lo marcó resuelto y ella debe confirmar el cierre o reabrirlo
$b = $caso(['TISO_TITULO' => 'La impresora de la bodega no imprime', 'TISO_DESCRIPCION' => "Desde esta mañana la impresora de la bodega deja los documentos en cola y no imprime.\nYa la apagué y la volví a prender.",
    'TISO_PRIORIDAD' => 'alta', 'TISO_ESTADO' => 'resuelta', 'TISO_FECHACREADO' => now()->subDays(2), 'TISO_ASIGNADO' => $tecnico->id,
    'TISO_FECHAASIGNADO' => now()->subDays(2), 'TISO_FECHAPRIMERARESPUESTA' => now()->subDays(2)->addMinutes(40), 'TISO_FECHAINICIO' => now()->subDays(2)->addMinutes(40),
    'TISO_VENCERESPUESTA' => now()->subDays(2)->addHours(2), 'TISO_VENCESOLUCION' => now()->addDay(), 'TISO_FECHARESOLUCION' => now()->subHours(3), 'TISO_HORAS' => 3.2]);
$nota($b, 'comentario', 'Hola Ana, voy en camino a revisarla.', $tecnico, now()->subDays(2)->addMinutes(40));
$nota($b, 'comentario', 'Listo: tenía atascado el rodillo y la cola llena. Ya imprime. Pruébala y confírmanos.', $tecnico, now()->subHours(3), 'solucion');
$nota($b, 'estado', 'En proceso → Resuelto (respondió '.$tecnico->name.')', $tecnico, now()->subHours(3));

// 3) Nuevo, sin responsable: el equipo lo ve en la lista con «Tomar»
$caso(['TISO_TITULO' => 'Acceso a la carpeta compartida de Logística', 'TISO_DESCRIPCION' => 'Necesito permiso de lectura y escritura en la carpeta \\\\servidor\\Logistica\\Despachos para subir las guías.',
    'TISO_PRIORIDAD' => 'media', 'TISO_ESTADO' => 'nueva', 'TISO_FECHACREADO' => now()->subMinutes(50),
    'TISO_VENCERESPUESTA' => now()->addHours(3), 'TISO_VENCESOLUCION' => now()->addDays(2)]);

// 4) En proceso, con conversación (el más reciente: sale de primero)
$a = $caso(['TISO_TITULO' => 'Outlook no descarga los correos nuevos', 'TISO_DESCRIPCION' => "Desde ayer Outlook dice «Desconectado» y no me llegan correos nuevos.\nEn el celular sí me llegan.",
    'TISO_PRIORIDAD' => 'alta', 'TISO_ESTADO' => 'en_curso', 'TISO_FECHACREADO' => now()->subMinutes(20), 'TISO_ASIGNADO' => $tecnico->id,
    'TISO_FECHAASIGNADO' => now()->subMinutes(18), 'TISO_FECHAPRIMERARESPUESTA' => now()->subMinutes(12), 'TISO_FECHAINICIO' => now()->subMinutes(12),
    'TISO_VENCERESPUESTA' => now()->addHours(2), 'TISO_VENCESOLUCION' => now()->addHours(7), 'TISO_HORAS' => 0.2]);
$nota($a, 'comentario', 'Hola Ana, ¿puedes decirme si te aparece algún mensaje al abrir Outlook? Me conecto por AnyDesk en 10 minutos.', $tecnico, now()->subMinutes(12));
$nota($a, 'estado', 'Asignado → En proceso (respondió '.$tecnico->name.')', $tecnico, now()->subMinutes(12));
$nota($a, 'interna', 'Revisar el perfil de Outlook; posible caché OST dañada.', $tecnico, now()->subMinutes(11));
$nota($a, 'comentario', 'Sí, dice «Necesita contraseña». Quedo atenta.', $ana, now()->subMinutes(6));
