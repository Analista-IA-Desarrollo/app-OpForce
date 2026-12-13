# Tecnología e Infraestructura · Infraestructura

> Módulo `Infraestructura` · clave `infraestructura` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Inventario de equipos de cómputo y comunicaciones (Inventario TI), su mantenimiento preventivo, asignaciones y actas de entrega. Es el único lugar de los equipos de TI: el módulo Mantenimiento ya no los maneja.

## Pantallas

Rutas GET del módulo (14 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/infraestructura/equipos`, `/infraestructura/equipos/{equipo}[/editar]` | `infra.equipos.index`, `infra.equipos.show` | redirección 301 a `/tecnologia/inventario[/{id}[/editar]]` | `sesión` |
| `/infraestructura/actas` | `infra.actas.index` | `Backend\Controladores\ActasControlador@index` | `sesión` |
| `/infraestructura/actas/nueva` | `infra.actas.create` | `Backend\Controladores\ActasControlador@create` | `sesión` |
| `/infraestructura/actas/personas` | `infra.actas.personas` | `Backend\Controladores\ActasControlador@personas` | `sesión` |
| `/infraestructura/actas/{acta}` | `infra.actas.show` | `Backend\Controladores\ActasControlador@show` | `sesión` |
| `/infraestructura/actas/{acta}/pdf` | `infra.actas.pdf` | `Backend\Controladores\ActasControlador@pdf` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `INFRA_ACTAS` | `Backend/Modelos/Acta` |
| `INFRA_ACTAS_ITEMS` | `Backend/Modelos/ActaItem` |
| `INFRA_ESPECIFICACIONES` | `Backend/Modelos/Especificacion` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/RouteServiceProvider`
- **Núcleo**: `Backend/Modelos/Empleador`, `vista nucleo.layouts.menu`, `vista nucleo::navegacion.partials.kpi`
- **Otro módulo: Activos** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/ActivoFicha`, `Backend/Modelos/ActivoGrupo`
- **Otro módulo: Indicadores** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/AreaMetricsServicio`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Modulos/Indicadores/Backend/Servicios/AreaMetricsServicio.php`

## Estructura

```
Backend/Controladores/                              1 archivo (+ Plataforma/)
Backend/Modelos/                                    3 archivos
Backend/Servicios/                                  1 archivo
Frontend/Vistas/actas/                              4 archivos
Rutas/                                              1 archivo
```

## Plataforma TI · fase 1

Especificación: [docs/modulos/plataforma-ti-especificacion.md](../../../docs/modulos/plataforma-ti-especificacion.md) §1.12-§1.14 y §9.
Migración `BaseDeDatos/Migraciones/2026_12_01_100000_ampliar_infraestructura_plataforma_ti.php`:
- `INFRA_ESPECIFICACIONES` gana los campos del inventario FOR-TI-004: `INES_CODIGOPTI` (EQ-0001, el de los QR impresos), compañía en texto
  (`INES_EMPRESATEXTO`), ciudad, proceso, cargo, usuario actual/anterior/correo, etiqueta, estado original (`INES_ESTADOPTI`), disco (`INES_DISCOGB`,
  `INES_TIPODISCO`), antivirus, Office, cuenta y AnyDesk (sensibles), cargador, forma de compra, proveedor, factura, ingreso. `INES_RAMGB` pasa a decimal.
  Tipos nuevos de `INES_TIPO`: `servidor_virtual` y `alquilado`.
- `ACTIVOS_FICHAS`: `EMPL_ID` deja de ser obligatorio (equipos de compañías que no son empleadores) y `ACFI_OBSERVACIONES` pasa a 1000.
- Nuevas: `INFRA_HISTORIAL` (hoja de vida), `INFRA_MANTENIMIENTOS` (mantenimientos preventivos, D9) e `INFRA_MANT_ARCHIVOS` (actas, actas firmadas y
  fotos en el disco local `infraestructura/actas/{INMA_ID}/`).
- Modelos: `Historial`, `Mantenimiento`, `MantenimientoArchivo`; `Especificacion::porCodigo()` busca por EQ-0001 o por TI-0001.

Los datos llegan con `php artisan tic:importar-plataforma` y los archivos con `php artisan tic:importar-archivos` (módulo Tic).

## Notas del equipo

- Documento completo: [docs/modulos/tecnologia.md](../../../docs/modulos/tecnologia.md). El PDF del acta está en `resources/views/modulos/tecnologia/infraestructura/actas/pdf.blade.php` (dompdf).
- **Limpieza del área de TI (dic-2026, frente C):**
  - **Una sola pantalla de equipos:** la vieja (`EquiposControlador`, vistas `equipos/*`) se borró; `/infraestructura/equipos*` redirige (301) al inventario por el mismo ACFI_ID o código. El formulario del inventario ganó lo que solo tenía la vieja: IP, MAC, IMEI y software licenciado (`INES_IP`, `INES_MAC`, `INES_IMEI`, `INES_LICENCIAS`; no van en el FOR-TI-004).
  - **Disco en una sola forma:** `INES_DISCOGB` + `INES_TIPODISCO`. `INES_ALMACENAMIENTO` (texto libre de la pantalla vieja) se pasa y se quita con `2026_12_06_c00002_unificar_disco_infraestructura`.
  - **Responsable en un solo modelo:** `ACTIVOS_FICHAS.TERC_ID` + `INES_USUARIONOMBRE/INES_USUARIOCORREO` + fila en `INFRA_HISTORIAL`. Firmar un acta (`InfraestructuraServicio::aplicar`) lo actualiza todo pasando por `InventarioTiServicio::guardar`; el traspaso de la ficha también pone `TERC_ID` (por cédula si se escribe, si no por nombre exacto). Las actas (firma y PDF) siguen siendo el registro de entrega y se ven en la ficha del equipo.
  - **Tipos y estados:** la única fuente es `ReglasInventario` (`TIPOS`, `ICONOS`, `ESTADOS`, `tiposConIcono()`); se quitaron `InfraestructuraServicio::TIPOS` y `ESTADOS_TECNICOS`.
  - **Un código visible:** EQ-0001 (`INES_CODIGOPTI`, el de los QR). Los equipos nuevos reciben el siguiente EQ (`siguienteCodigoPti()`); `ACFI_CODIGO` (TI-0001) queda como código interno que exige Activos y que usa el importador, y no se muestra si hay EQ.
  - El QR lleva a «Nuevo caso» de la mesa de ayuda (`tic.pti.casos.create?equipo=EQ-…`).
