<?php

namespace App\Modulos\Infraestructura\Pruebas;

use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ActaFor002;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasInventario as R;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasMantenimiento as M;
use PHPUnit\Framework\TestCase;

/**
 * Reglas puras del inventario de la Plataforma TI (§3.7): alertas (invFlags_ gs:2977), franjas (mantSlots_ gs:3697),
 * estado y costo de los mantenimientos y contenido del acta FOR-TI-002 (con la corrección de la batería, gs:6149).
 */
class PlataformaInventarioTest extends TestCase
{
    protected array $cfg = ['inv_vida_util_anios' => 5, 'inv_ram_min_gb' => 8, 'inv_mant_meses' => 12];

    protected function eq(array $o = []): array
    {
        return $o + ['Tipo' => 'Portátil', 'Estado' => 'Activo', 'SO' => 'Windows 11 Pro', 'Antivirus' => 'Sí', 'RamGB' => 16, 'TipoDisco' => 'Sólido',
            'FechaFactura' => '2024-01-10', 'FechaIngreso' => '', 'UltMantenimiento' => '2026-06-01', 'Etiqueta' => 'PT-001', 'Usuario' => 'Ana', 'Serial' => 'S1', 'NombreEquipo' => 'PC1', 'Observaciones' => ''];
    }

    public function test_equipo_sano_no_tiene_alertas(): void
    {
        $this->assertSame([], R::alertas($this->eq(), '2026-11-27', $this->cfg));
    }

    public function test_alertas_de_un_equipo_de_usuario(): void
    {
        $a = R::alertas($this->eq(['SO' => 'Windows 10 Pro', 'Antivirus' => 'No', 'RamGB' => 4, 'TipoDisco' => 'Mecánico', 'FechaFactura' => '2019-03-01', 'UltMantenimiento' => '', 'Serial' => '']), '2026-11-27', $this->cfg, ['PT-001' => 2]);
        $this->assertSame(['so', 'av', 'ant', 'ram', 'hdd', 'mant', 'datos', 'dup'], $a);
        $this->assertSame(3 + 3 + 2 + 1 + 1 + 1 + 1 + 1, R::puntaje($a));
    }

    public function test_dados_de_baja_e_inactivos(): void
    {
        $this->assertSame([], R::alertas($this->eq(['Estado' => 'De baja', 'SO' => 'Windows 7']), '2026-11-27', $this->cfg));
        // inactivo: ni sistema, ni antivirus, ni antigüedad, ni mantenimiento
        $this->assertSame([], R::alertas($this->eq(['Estado' => 'Inactivo', 'SO' => 'Windows 7', 'Antivirus' => 'No', 'UltMantenimiento' => '']), '2026-11-27', $this->cfg));
    }

    public function test_infraestructura(): void
    {
        $vm = ['Tipo' => 'Servidor virtual', 'Estado' => 'Activo', 'SO' => 'CentOS 7', 'Observaciones' => 'Windows sin activar', 'NombreEquipo' => ''];
        $this->assertSame(['rev', 'so', 'datos'], R::alertas($vm, '2026-11-27', $this->cfg), 'la VM no pide mantenimiento ni antivirus');
        $this->assertSame(['apag'], R::alertas(['Tipo' => 'Router', 'Estado' => 'Inactivo', 'NombreEquipo' => 'R1'], '2026-11-27', $this->cfg));
        $this->assertSame('host', R::familiaDe('Servidor'));
        $this->assertNull(R::familiaDe('Celular'));
    }

    public function test_evaluar_resumen_y_etiquetas_repetidas(): void
    {
        $f = [$this->eq(), $this->eq(['RamGB' => 4]), $this->eq(['Estado' => 'De baja', 'Etiqueta' => 'PT-002']), $this->eq(['Etiqueta' => 'PT-002', 'SO' => 'Windows 10'])];
        $r = R::evaluar($f, '2026-11-27', $this->cfg + ['inv_costo_reposicion' => 3600000]);
        $this->assertContains('dup', $r['filas'][0]['riesgos'], 'PT-001 está dos veces entre equipos vigentes');
        $this->assertNotContains('dup', $r['filas'][3]['riesgos'], 'la otra PT-002 está de baja');
        $this->assertSame(3, $r['resumen']['activos']);
        $this->assertSame(1, $r['resumen']['paraRenovar']);
        $this->assertSame(1, $r['resumen']['paraActualizar']);
        $this->assertSame(3600000.0, $r['resumen']['inversionEstimada']);
    }

    public function test_estado_desde_zafora(): void
    {
        $this->assertSame('Donación', R::estadoDe('Donación', 'BAJA', 'baja'));
        $this->assertSame('De baja', R::estadoDe(null, 'BAJA', 'operativo'));
        $this->assertSame('En reparación', R::estadoDe(null, 'ACTIVO', 'reparacion'));
        $this->assertSame('Activo', R::estadoDe('', 'ACTIVO', 'operativo'));
        $this->assertSame('ABC123', R::serialClave(' abc 123 '));
        $this->assertSame('Portátil · Lenovo T14', R::descripcion('Portátil', 'Lenovo', 'T14'));
    }

    public function test_franjas_saltan_el_almuerzo(): void
    {
        $j = M::jornada(['jor_m_ini' => 7.5, 'jor_m_fin' => 12.5, 'jor_t_ini' => 13.5, 'jor_t_fin' => 17.5]);
        $s = M::franjas(4, 11 * 60, 45, $j);
        $this->assertSame([660, 705, 810, 855], $s['horas'], '11:00, 11:45, (no cabe antes de 12:30) 13:30, 14:15');
        $this->assertSame(0, $s['fuera']);
        $s = M::franjas(3, 16 * 60 + 30, 60, $j);
        $this->assertSame(2, $s['fuera'], '17:30 y 18:30 pasan del fin de la jornada');
        $s = M::franjas(3, 9 * 60, 0, $j);
        $this->assertSame([540, 540, 540], $s['horas'], 'todos a la misma hora');
        $this->assertSame('13:30', M::hhmm(810));
        $this->assertSame(810, M::minutosDe('13:30'));
    }

    public function test_estado_y_costo_del_mantenimiento(): void
    {
        $this->assertSame('Hecho', M::estado('2026-11-01', '2026-11-02', '2026-11-27'));
        $this->assertSame('Vencido', M::estado('2026-11-26', null, '2026-11-27'));
        $this->assertSame('Próximo', M::estado('2026-12-04', null, '2026-11-27'));
        $this->assertSame('Pendiente', M::estado('2026-12-05', null, '2026-11-27'));
        $this->assertSame(45, M::minutos(null, 45));
        $this->assertSame(5, M::minutos(2));
        $this->assertSame(600, M::minutos(900));
        $this->assertSame(18750.0, M::costo(45, 25000));
        $this->assertTrue(M::elegible('Router', 'Activo'));
        $this->assertFalse(M::elegible('Servidor virtual', 'Activo'));
        $this->assertFalse(M::elegible('Portátil', 'Inactivo'));
    }

    public function test_acta_portatil(): void
    {
        $e = $this->eq(['Marca' => 'Lenovo', 'Modelo' => 'T14', 'CargadorModelo' => 'ADLX65', 'Cargo' => 'Analista', 'Ciudad' => 'Cali', 'Empresa' => 'Proservis Temporales',
            'Office' => 'Office 2021', 'Procesador' => 'Intel i5', 'DiscoGB' => 512, 'RamGB' => 4]);
        $chk = ActaFor002::normalizarChequeo(['backup' => false]);
        $c = ActaFor002::contenido($e, '2026-11-20', $chk, 'Se cambió la pasta térmica', ['correo' => 'ana@x.co', 'recomendaciones' => ActaFor002::recomendaciones($e, $this->cfg, 2026), 'winrar' => 'Sí']);
        $this->assertSame(['dia' => '20', 'mes' => '11', 'anio' => '2026'], $c['fecha']);
        $this->assertSame('PROSERVIS TEMPORALES SAS', $c['empresa']);
        $this->assertSame('CALI', $c['ciudadMayus']);
        $this->assertArrayHasKey('portatil', $c['equipos']);
        $this->assertArrayHasKey('cargador', $c['equipos']);
        $this->assertSame(['Windows', '11 Pro'], $c['software']['so']);
        $this->assertSame(['Office', '2021'], $c['software']['office']);
        $this->assertSame('Instalado', $c['software']['winrar']);
        $this->assertSame('Si', $c['chequeo']['bateria']['valor']);
        $this->assertSame('No', $c['chequeo']['backup']['valor']);
        $this->assertSame('Se cambió la pasta térmica Equipo: nombre PC1, Intel i5, 4 GB de RAM, disco 512 GB Sólido. Quedó pendiente: Realización Backup. Ampliar la memoria RAM (tiene 4 GB).', $c['observaciones']);
    }

    public function test_acta_equipo_de_mesa_bateria_no_aplica(): void
    {
        $e = $this->eq(['Tipo' => 'Equipo de mesa', 'Empresa' => 'Affine', 'FechaFactura' => '2019-05-01']);
        $c = ActaFor002::contenido($e, '2026-11-20', ActaFor002::normalizarChequeo(['bateria' => false]), '', ['recomendaciones' => ActaFor002::recomendaciones($e, $this->cfg, 2026)]);
        $this->assertSame('No aplica', $c['chequeo']['bateria']['valor'], 'corrige gs:6149');
        $this->assertSame([], $c['pendientes'], 'la batería no cuenta como pendiente en un equipo de mesa');
        $this->assertArrayHasKey('escritorio', $c['equipos']);
        $this->assertSame('AFFINE SAS', $c['empresa']);
        $this->assertStringContainsString('El equipo superó su vida útil (5 años); evaluar reposición.', $c['observaciones']);
        $this->assertArrayNotHasKey('bateria', ActaFor002::itemsPara('Equipo de mesa'));
        $this->assertSame('FOR-TI-002 PT-001 2026-11-20 Ana', ActaFor002::nombreArchivo('FOR-TI-002', $e, '2026-11-20'));
        $this->assertSame(['Linux', ''], ActaFor002::version('Linux'));
    }
}
