<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fusión con la versión paralela de TIC, Infraestructura y SAP (tablas TIC_TICKETS,
 * TIC_PROYECTOS_V1, TIC_MANUALES, TIC_ACCESOS, INF_EQUIPOS, INF_ACTAS, SAP_ENVIOS).
 * Si esas tablas existen, sus datos se copian a la estructura de EcoGestion:
 *   TIC_TICKETS + TIC_ACCESOS → TIC_SOLICITUDES (los accesos como categoría «Acceso»)
 *   TIC_PROYECTOS_V1          → TIC_PROYECTOS
 *   TIC_MANUALES              → TIC_ARTICULOS
 *   INF_EQUIPOS               → ACTIVOS_FICHAS (grupo TI) + INFRA_ESPECIFICACIONES
 *   INF_ACTAS (+ ítems)       → INFRA_ACTAS / INFRA_ACTAS_ITEMS (como firmadas)
 *   SAP_ENVIOS                → CMP_SAP_ENVIOS
 * Las tablas originales NO se borran (quedan como respaldo).
 */
return new class extends Migration
{
    protected function traza(string $p, $row = null, string $prefijoOrigen = ''): array
    {
        $creado = $row ? ($row->{$prefijoOrigen.'_FECHACREADO'} ?? null) : null;

        return [$p.'_CREADOPOR' => ($row ? ($row->{$prefijoOrigen.'_CREADOPOR'} ?? null) : null) ?: 'FUSION', $p.'_FECHACREADO' => $creado ?: now()];
    }

    protected function usuarioPorDefecto(): ?int
    {
        return DB::table('users')->orderBy('id')->value('id');
    }

    public function up(): void
    {
        $this->tickets();
        $this->accesos();
        $this->proyectos();
        $this->manuales();
        $mapa = $this->equipos();
        $this->actas($mapa);
        $this->sap();
    }

    protected function categoria(string $tipo): ?int
    {
        return DB::table('TIC_CATEGORIAS')->where('TICA_TIPO', $tipo)->orderBy('TICA_ID')->value('TICA_ID')
            ?? DB::table('TIC_CATEGORIAS')->orderBy('TICA_ID')->value('TICA_ID');
    }

    protected function tickets(): void
    {
        if (! Schema::hasTable('TIC_TICKETS')) {
            return;
        }
        $estado = ['abierto' => 'nueva', 'en_curso' => 'en_curso', 'espera' => 'en_espera', 'resuelto' => 'resuelta', 'cerrado' => 'cerrada'];
        $tipo = ['software' => 'soporte', 'equipo' => 'equipo', 'red' => 'soporte', 'correo' => 'soporte', 'cuenta' => 'acceso'];
        $def = $this->usuarioPorDefecto();
        foreach (DB::table('TIC_TICKETS')->orderBy('TTK_ID')->get() as $t) {
            DB::table('TIC_SOLICITUDES')->insert([
                'TICA_ID' => $this->categoria($tipo[$t->TTK_CATEGORIA] ?? 'otro'),
                'TISO_TITULO' => mb_substr($t->TTK_TITULO, 0, 150),
                'TISO_DESCRIPCION' => trim(($t->TTK_DESCRIPCION ?? '')."\n\n".'[TK-'.str_pad((string) $t->TTK_NUMERO, 4, '0', STR_PAD_LEFT).($t->TTK_CENTRO ? ' · '.$t->TTK_CENTRO : '').($t->TTK_NOMBRE ? ' · '.$t->TTK_NOMBRE : '').']'),
                'TISO_PRIORIDAD' => $t->TTK_PRIORIDAD === 'urgente' ? 'critica' : ($t->TTK_PRIORIDAD ?: 'media'),
                'TISO_ESTADO' => $estado[$t->TTK_ESTADO] ?? 'nueva',
                'USER_ID' => $t->USER_ID ?: $def, 'TISO_ASIGNADO' => $t->TTK_ASIGNADOA, 'EMPL_ID' => $t->EMPL_ID,
                'TISO_VENCERESPUESTA' => $t->TTK_FECHARESPUESTAVENCE, 'TISO_VENCESOLUCION' => $t->TTK_FECHARESOLUCIONVENCE,
                'TISO_FECHAPRIMERARESPUESTA' => $t->TTK_FECHARESPONDIDO, 'TISO_FECHARESOLUCION' => $t->TTK_FECHARESUELTO,
                'TISO_FECHACIERRE' => $t->TTK_ESTADO === 'cerrado' ? ($t->TTK_FECHARESUELTO ?? $t->TTK_FECHAMODIFICADO ?? null) : null,
            ] + $this->traza('TISO', $t, 'TTK'));
            if ($t->TTK_RESOLUCION) {
                $id = DB::table('TIC_SOLICITUDES')->max('TISO_ID');
                DB::table('TIC_SOLICITUDES_NOTAS')->insert(['TISO_ID' => $id, 'USER_ID' => $t->TTK_ASIGNADOA ?: $def, 'TISN_TIPO' => 'comentario', 'TISN_TEXTO' => $t->TTK_RESOLUCION] + $this->traza('TISN'));
            }
        }
    }

    protected function accesos(): void
    {
        if (! Schema::hasTable('TIC_ACCESOS')) {
            return;
        }
        $estado = ['pendiente' => 'nueva', 'autorizado' => 'en_curso', 'entregado' => 'cerrada', 'rechazado' => 'cancelada'];
        $def = $this->usuarioPorDefecto();
        foreach (DB::table('TIC_ACCESOS')->orderBy('TAC_ID')->get() as $a) {
            DB::table('TIC_SOLICITUDES')->insert([
                'TICA_ID' => $this->categoria('acceso'),
                'TISO_TITULO' => mb_substr('Acceso a '.$a->TAC_SISTEMA, 0, 150),
                'TISO_DESCRIPCION' => trim(($a->TAC_DETALLE ?? '')."\n\n".'Solicitante: '.($a->TAC_SOLICITANTE ?? '—').($a->TAC_AREA ? ' · '.$a->TAC_AREA : '')
                    .($a->TAC_AUTORIZANOMBRE ? "\nAutorizó: ".$a->TAC_AUTORIZANOMBRE : '').($a->TAC_NOTAS ? "\n".$a->TAC_NOTAS : '')),
                'TISO_ESTADO' => $estado[$a->TAC_ESTADO] ?? 'nueva', 'USER_ID' => $a->USER_ID ?: $def, 'EMPL_ID' => $a->EMPL_ID,
                'TISO_FECHACIERRE' => $a->TAC_FECHAENTREGA,
            ] + $this->traza('TISO', $a, 'TAC'));
        }
    }

    protected function proyectos(): void
    {
        if (! Schema::hasTable('TIC_PROYECTOS_V1')) {
            return;
        }
        $fase = ['propuesta' => 'idea', 'aprobado' => 'analisis', 'en_curso' => 'desarrollo', 'pruebas' => 'pruebas', 'entregado' => 'cerrado', 'cancelado' => 'pausado'];
        foreach (DB::table('TIC_PROYECTOS_V1')->orderBy('TPY_ID')->get() as $p) {
            $id = DB::table('TIC_PROYECTOS')->insertGetId([
                'TIPR_NOMBRE' => mb_substr($p->TPY_NOMBRE, 0, 150), 'TIPR_DESCRIPCION' => trim(($p->TPY_DESCRIPCION ?? '').($p->TPY_NOTAS ? "\n\n".$p->TPY_NOTAS : '')),
                'TIPR_FASE' => $fase[$p->TPY_ESTADO] ?? 'idea', 'TIPR_PATROCINADOR' => $p->TPY_AREA,
                'TIPR_FECHAFINPLAN' => $p->TPY_FECHAIMPLEMENTAR, 'TIPR_FECHAFINREAL' => $p->TPY_FECHAENTREGA,
            ] + $this->traza('TIPR', $p, 'TPY'), 'TIPR_ID');
            // El avance era un porcentaje: se representa con una tarea hecha/pendiente
            DB::table('TIC_PROYECTOS_TAREAS')->insert(['TIPR_ID' => $id, 'TIPT_NOMBRE' => 'Avance registrado antes de la fusión ('.(int) $p->TPY_AVANCE.'%)'.($p->TPY_LIDER ? ' · líder '.$p->TPY_LIDER : ''),
                'TIPT_HECHA' => (int) $p->TPY_AVANCE >= 100, 'TIPT_ORDEN' => 0] + $this->traza('TIPT'));
        }
    }

    protected function manuales(): void
    {
        if (! Schema::hasTable('TIC_MANUALES')) {
            return;
        }
        $def = $this->usuarioPorDefecto();
        foreach (DB::table('TIC_MANUALES')->orderBy('TMN_ID')->get() as $m) {
            DB::table('TIC_ARTICULOS')->insert([
                'TIAR_TITULO' => mb_substr($m->TMN_TITULO, 0, 200), 'TIAR_RESUMEN' => mb_substr((string) $m->TMN_DESCRIPCION, 0, 400) ?: null,
                'TIAR_CONTENIDO' => trim(($m->TMN_DESCRIPCION ?? '').($m->TMN_URL ? "\n\n[Abrir el recurso](".$m->TMN_URL.')' : '').($m->TMN_RUTA ? "\n\nArchivo: ".$m->TMN_RUTA : '')),
                'TIAR_TIPO' => in_array($m->TMN_CATEGORIA, ['manual', 'guia', 'faq'], true) ? $m->TMN_CATEGORIA : 'guia',
                'TIAR_ESTADO' => $m->TMN_PUBLICADO ? 'publicado' : 'borrador', 'USER_ID' => $def,
            ] + $this->traza('TIAR', $m, 'TMN'));
        }
    }

    /** @return array<int,int> INE_ID → ACFI_ID */
    protected function equipos(): array
    {
        if (! Schema::hasTable('INF_EQUIPOS')) {
            return [];
        }
        $grupo = DB::table('ACTIVOS_GRUPOS')->where('ACGR_TECNOLOGIA', true)->orderBy('ACGR_ID')->value('ACGR_ID');
        if (! $grupo) {
            $grupo = DB::table('ACTIVOS_GRUPOS')->where('ACGR_CODIGO', 'TI')->value('ACGR_ID')
                ?? DB::table('ACTIVOS_GRUPOS')->insertGetId(['ACGR_CODIGO' => 'TI', 'ACGR_DESCRIPCION' => 'EQUIPOS DE TECNOLOGÍA', 'ACGR_TECNOLOGIA' => true] + $this->traza('ACGR'), 'ACGR_ID');
            DB::table('ACTIVOS_GRUPOS')->where('ACGR_ID', $grupo)->update(['ACGR_TECNOLOGIA' => true]);
        }
        $empresa = DB::table('EMPLEADORES')->orderBy('EMPL_ID')->value('EMPL_ID');
        $empresas = DB::table('EMPLEADORES')->pluck('EMPL_ID')->map(fn ($x) => (int) $x)->all();
        $tipos = ['computador', 'portatil', 'monitor', 'impresora', 'celular', 'red'];
        $mapa = [];
        foreach (DB::table('INF_EQUIPOS')->orderBy('INE_ID')->get() as $e) {
            $acfi = $e->ACTF_ID && DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $e->ACTF_ID)->exists() ? (int) $e->ACTF_ID : null;
            if (! $acfi) {
                $codigo = $e->INE_CODIGO ?: 'TI-V'.str_pad((string) $e->INE_ID, 4, '0', STR_PAD_LEFT);
                if (DB::table('ACTIVOS_FICHAS')->where('ACFI_CODIGO', $codigo)->exists()) {
                    $codigo = mb_substr($codigo, 0, 14).'-V'.$e->INE_ID;
                }
                $serial = $e->INE_SERIAL && ! DB::table('ACTIVOS_FICHAS')->where('ACFI_SERIAL', $e->INE_SERIAL)->exists() ? $e->INE_SERIAL : null;
                $acfi = DB::table('ACTIVOS_FICHAS')->insertGetId([
                    'ACFI_CODIGO' => mb_substr($codigo, 0, 20), 'ACFI_DESCRIPCION' => mb_substr(trim(ucfirst($e->INE_TIPO).' '.$e->INE_MARCA.' '.$e->INE_MODELO), 0, 100),
                    'ACFI_MARCA' => $e->INE_MARCA, 'ACFI_MODELO' => $e->INE_MODELO, 'ACFI_SERIAL' => $serial,
                    'ACFI_ESTADO' => $e->INE_ESTADO === 'baja' ? 'BAJA' : 'ACTIVO', 'EMPL_ID' => in_array((int) $e->EMPL_ID, $empresas, true) ? $e->EMPL_ID : $empresa, 'ACGR_ID' => $grupo,
                    'ACFI_FECHACOMPRA' => $e->INE_FECHACOMPRA, 'ACFI_FECHAGARANTIA' => $e->INE_FECHAGARANTIA,
                    'ACFI_OBSERVACIONES' => mb_substr(trim(implode(' · ', array_filter([$e->INE_UBICACION ? 'Ubicación: '.$e->INE_UBICACION : null, $e->INE_RESPONSABLE ? 'Responsable: '.$e->INE_RESPONSABLE : null, $e->INE_NOTAS]))), 0, 300) ?: null,
                ] + $this->traza('ACFI', $e, 'INE'), 'ACFI_ID');
            }
            if (! DB::table('INFRA_ESPECIFICACIONES')->where('ACFI_ID', $acfi)->exists()) {
                DB::table('INFRA_ESPECIFICACIONES')->insert([
                    'ACFI_ID' => $acfi, 'INES_TIPO' => in_array($e->INE_TIPO, $tipos, true) ? $e->INE_TIPO : 'otro',
                    'INES_ESTADOTECNICO' => $e->INE_ESTADO === 'baja' ? 'baja' : ($e->INE_ESTADO === 'mantenimiento' ? 'reparacion' : 'operativo'),
                ] + $this->traza('INES'));
            }
            $mapa[(int) $e->INE_ID] = $acfi;
        }

        return $mapa;
    }

    protected function actas(array $mapa): void
    {
        if (! Schema::hasTable('INF_ACTAS')) {
            return;
        }
        foreach (DB::table('INF_ACTAS')->orderBy('IAC_ID')->get() as $a) {
            $items = Schema::hasTable('INF_ACTAS_ITEMS') ? DB::table('INF_ACTAS_ITEMS')->where('IAC_ID', $a->IAC_ID)->get() : collect();
            $id = DB::table('INFRA_ACTAS')->insertGetId([
                'INAC_TIPO' => in_array($a->IAC_TIPO, ['entrega', 'devolucion'], true) ? $a->IAC_TIPO : 'entrega', 'INAC_FECHA' => $a->IAC_FECHA, 'EMPL_ID' => $a->EMPL_ID,
                'INAC_PERSONANOMBRE' => mb_substr($a->IAC_RESPONSABLE, 0, 150), 'INAC_PERSONACARGO' => $a->IAC_CARGO ? mb_substr($a->IAC_CARGO, 0, 100) : null,
                'INAC_OBSERVACIONES' => mb_substr(trim('ACT-'.str_pad((string) $a->IAC_NUMERO, 4, '0', STR_PAD_LEFT).' (versión anterior) · Entregó: '.$a->IAC_ENTREGAPOR.($a->IAC_AREA ? ' · Área: '.$a->IAC_AREA : '').($a->IAC_OBSERVACIONES ? ' · '.$a->IAC_OBSERVACIONES : '')), 0, 1000),
                'INAC_ESTADO' => $a->IAC_ESTADO === 'anulada' ? 'anulada' : 'firmada',
            ] + $this->traza('INAC', $a, 'IAC'), 'INAC_ID');
            foreach ($items as $it) {
                $acfi = $it->INE_ID ? ($mapa[(int) $it->INE_ID] ?? null) : null;
                if (! $acfi) {
                    continue; // ítems escritos a mano sin equipo del inventario: quedan en la tabla original
                }
                DB::table('INFRA_ACTAS_ITEMS')->insert(['INAC_ID' => $id, 'ACFI_ID' => $acfi, 'INAI_ESTADOFISICO' => in_array($it->IAI_CONDICION, ['nuevo', 'bueno', 'regular', 'malo'], true) ? $it->IAI_CONDICION : 'bueno',
                    'INAI_ACCESORIOS' => $it->IAI_ACCESORIOS ? mb_substr($it->IAI_ACCESORIOS, 0, 300) : null, 'INAI_OBSERVACION' => $it->IAI_NOTAS ? mb_substr($it->IAI_NOTAS, 0, 300) : null]);
            }
        }
    }

    protected function sap(): void
    {
        if (! Schema::hasTable('SAP_ENVIOS') || ! Schema::hasTable('CMP_SAP_ENVIOS')) {
            return;
        }
        foreach (DB::table('SAP_ENVIOS')->whereNotNull('OCOM_ID')->orderBy('SVE_ID')->get()->groupBy('OCOM_ID') as $ocom => $filas) {
            if (DB::table('CMP_SAP_ENVIOS')->where('OCOM_ID', $ocom)->exists() || ! DB::table('CMP_ORDENES')->where('OCOM_ID', $ocom)->exists()) {
                continue;
            }
            $u = $filas->last();
            $estado = ['enviado' => 'enviado', 'error' => 'error'][$u->SVE_ESTADO] ?? 'pendiente';
            DB::table('CMP_SAP_ENVIOS')->insert([
                'OCOM_ID' => $ocom, 'EMPL_ID' => $u->EMPL_ID, 'SAPE_ESTADO' => $estado, 'SAPE_CONECTOR' => $u->SVE_MODOPRUEBA === '0' ? 'http' : 'simulado',
                'SAPE_DOCNUM' => $u->SVE_DOC, 'SAPE_DOCENTRY' => $u->SVE_DOC, 'SAPE_INTENTOS' => (int) $filas->sum('SVE_INTENTOS'),
                'SAPE_RESPUESTA' => $u->SVE_RESPUESTA ? json_encode(['anterior' => mb_substr((string) $u->SVE_RESPUESTA, 0, 4000)]) : null,
                'SAPE_FECHAENVIADO' => $estado === 'enviado' ? ($u->SVE_FECHAMODIFICADO ?? $u->SVE_FECHACREADO ?? now()) : null,
            ] + $this->traza('SAPE', $u, 'SVE'));
        }
    }

    public function down(): void
    {
        // Solo copia datos; las tablas originales siguen intactas.
    }
};
