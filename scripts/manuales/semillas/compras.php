<?php

// Compras · ejemplos para el manual: catálogo, centro del usuario, solicitudes en cada etapa y una orden.
use App\Modulos\Compras\Backend\Modelos\Centro;
use App\Modulos\Compras\Backend\Modelos\Item;
use App\Modulos\Compras\Backend\Modelos\Nota;
use App\Modulos\Compras\Backend\Modelos\Orden;
use App\Modulos\Compras\Backend\Modelos\Precio;
use App\Modulos\Compras\Backend\Modelos\Producto;
use App\Modulos\Compras\Backend\Modelos\Solicitud;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use Illuminate\Support\Facades\DB;

$empl = (int) DB::table('EMPLEADORES')->orderBy('EMPL_NOMBRECOMERCIAL')->value('EMPL_ID');
session(['compras.empl' => $empl]);
$yo = auth()->user();
$otro = App\Models\User::find(4);
// La solicitante de ejemplo (semillas/00-usuarios.php): sus solicitudes salen en «Mis solicitudes» sin vista de equipo
$ana = App\Models\User::where('username', 'manual.empleado')->firstOrFail();

$catalogo = [
    ['P-1001', 'Guantes de nitrilo talla M (caja x 100)', 'Seguridad', 'CAJA', 38000],
    ['P-1002', 'Botas de seguridad punta de acero', 'Dotación', 'PAR', 145000],
    ['P-1003', 'Resma papel carta 75 g', 'Papelería', 'RESMA', 21500],
    ['P-1004', 'Tóner HP 105A', 'Tecnología', 'UND', 189000],
    ['P-1005', 'Chaleco reflectivo', 'Seguridad', 'UND', 24000],
    ['P-1006', 'Casco de seguridad con barbuquejo', 'Seguridad', 'UND', 52000],
    ['P-1007', 'Cinta de embalaje transparente', 'Bodega', 'ROLLO', 6500],
    ['P-1008', 'Aceite hidráulico ISO 68 (galón)', 'Mantenimiento', 'GALÓN', 98000],
];
$prods = [];
foreach ($catalogo as [$cod, $desc, $grupo, $uni, $precio]) {
    $prods[$cod] = Producto::updateOrCreate(['EMPL_ID' => $empl, 'CPRO_CODIGO' => $cod], [
        'CPRO_DESCRIPCION' => $desc, 'CPRO_GRUPO' => $grupo, 'CPRO_UNIDAD' => $uni, 'CPRO_PRECIO' => $precio,
        'CPRO_INDICADORIMPUESTOS' => 'IVA19', 'CPRO_CUENTAMAYOR' => '51459501', 'CPRO_NOMBRECUENTAMAYOR' => 'Suministros', 'CPRO_ACTIVO' => true,
    ]);
    foreach ([['Ferretería El Puerto', 1.0], ['Suministros Industriales SAS', 0.93]] as [$prov, $f]) {
        Precio::updateOrCreate(['CPRO_ID' => $prods[$cod]->CPRO_ID, 'CPRE_PROVEEDOR' => $prov], ['CPRE_PRECIO' => round($precio * $f, -2)]);
    }
}

Centro::updateOrCreate(['EMPL_ID' => $empl, 'CENT_CENTROTRABAJO' => 'Operación Buenaventura · Bodega'], [
    'USER_ID' => $ana->id, 'CENT_NOMBRE' => $ana->name, 'CENT_EMAIL' => $ana->email, 'CENT_CEDULA' => $ana->cedula,
    'CENT_CLIENTE' => 'SIAMO', 'CENT_CONTRATO' => 'C-2026-014', 'CENT_UNIDADNEGOCIO' => 'Logística', 'CENT_SUCURSAL' => 'Buenaventura', 'CENT_PROYECTO' => 'Operación portuaria',
]);
Centro::updateOrCreate(['EMPL_ID' => $empl, 'CENT_CENTROTRABAJO' => 'Planta Yumbo · Mantenimiento'], [
    'USER_ID' => $otro?->id, 'CENT_NOMBRE' => $otro?->name, 'CENT_CLIENTE' => 'SIAMO', 'CENT_UNIDADNEGOCIO' => 'Mantenimiento', 'CENT_SUCURSAL' => 'Yumbo',
]);

$nueva = function (array $s, array $items, $u) use ($empl, $prods) {
    $sol = Solicitud::create($s + [
        'EMPL_ID' => $empl, 'SOLI_NUMERO' => ComprasServicio::siguiente('SOLI', $empl), 'USER_ID' => $u->id,
        'SOLI_NOMBRE' => $u->name, 'SOLI_EMAIL' => $u->email, 'SOLI_COMPRADIRECTA' => false, 'SOLI_ARCHIVADO' => false,
    ]);
    foreach ($items as [$cod, $cant]) {
        $p = $prods[$cod];
        Item::create(['SOLI_ID' => $sol->SOLI_ID, 'CPRO_ID' => $p->CPRO_ID, 'SITE_CODIGO' => $p->CPRO_CODIGO, 'SITE_DESCRIPCION' => $p->CPRO_DESCRIPCION,
            'SITE_CANTIDAD' => $cant, 'SITE_CIUDAD' => 'Buenaventura', 'SITE_INDICADORIMPUESTOS' => 'IVA19', 'SITE_PRECIO' => $p->CPRO_PRECIO,
            'SITE_CUENTAMAYOR' => $p->CPRO_CUENTAMAYOR, 'SITE_CLIENTE' => 'SIAMO', 'SITE_UNIDADNEGOCIO' => 'Logística', 'SITE_FECHASOLICITADO' => now()]);
    }

    return $sol;
};

// 1) Por atender (mía): la ve compras en «Por atender» y yo en «Mis solicitudes»
$nueva(['SOLI_CENTROTRABAJO' => 'Operación Buenaventura · Bodega', 'SOLI_PRIORIDAD' => 'alta', 'SOLI_ESTADO' => 'pendiente',
    'SOLI_FECHAREQUERIDA' => now()->addDays(5)->toDateString(), 'SOLI_OBSERVACIONES' => 'Para el personal nuevo del turno de la noche.'],
    [['P-1001', 4], ['P-1002', 6], ['P-1005', 6]], $ana);
// 2) Con conversación: compras respondió y el solicitante escribió
$b = $nueva(['SOLI_CENTROTRABAJO' => 'Planta Yumbo · Mantenimiento', 'SOLI_PRIORIDAD' => 'media', 'SOLI_ESTADO' => 'pendiente',
    'SOLI_FECHAREQUERIDA' => now()->addDays(10)->toDateString()], [['P-1008', 3], ['P-1007', 12]], $otro ?? $yo);
Nota::create(['SOLI_ID' => $b->SOLI_ID, 'NOTA_TIPO' => 'respuesta', 'NOTA_TEXTO' => 'Hola, ya estamos cotizando el aceite con dos proveedores. Te aviso cuando salga la orden.', 'NOTA_AUTOR' => 'Compras', 'NOTA_FECHACREADO' => now()->subHours(20)]);
Nota::create(['SOLI_ID' => $b->SOLI_ID, 'NOTA_TIPO' => 'solicitante', 'NOTA_TEXTO' => '¡Gracias! Si se puede, que llegue antes del viernes.', 'NOTA_AUTOR' => 'Fernando Acosta', 'NOTA_FECHACREADO' => now()->subHours(3)]);
// 3) Con el proveedor: tiene orden de compra
$c = $nueva(['SOLI_CENTROTRABAJO' => 'Operación Buenaventura · Bodega', 'SOLI_PRIORIDAD' => 'media', 'SOLI_ESTADO' => 'en_pedido',
    'SOLI_FECHAREQUERIDA' => now()->addDays(2)->toDateString()], [['P-1003', 10], ['P-1004', 2]], $ana);
$o = Orden::create(['EMPL_ID' => $empl, 'OCOM_NUMERO' => ComprasServicio::siguiente('OCOM', $empl), 'OCOM_PROVEEDOR' => 'Suministros Industriales SAS', 'OCOM_NIT' => '900123456-1',
    'OCOM_ESTADO' => 'en_proceso', 'OCOM_VALOR' => 10 * 20000 + 2 * 175800]);
Item::where('SOLI_ID', $c->SOLI_ID)->update(['OCOM_ID' => $o->OCOM_ID, 'SITE_ESTADOPEDIDO' => 'pendiente']);
Nota::create(['SOLI_ID' => $c->SOLI_ID, 'NOTA_TIPO' => 'respuesta', 'NOTA_TEXTO' => 'Tu pedido salió con la orden OC-'.$o->OCOM_NUMERO.'. Llega en 2 días hábiles.', 'NOTA_AUTOR' => 'Compras']);
// 4) Finalizada
$nueva(['SOLI_CENTROTRABAJO' => 'Operación Buenaventura · Bodega', 'SOLI_PRIORIDAD' => 'media', 'SOLI_ESTADO' => 'completada', 'SOLI_ARCHIVADO' => true,
    'SOLI_FECHAARCHIVADO' => now()->subDays(1)], [['P-1006', 4]], $ana);
