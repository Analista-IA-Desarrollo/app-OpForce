# EcoGestion

**La empresa completa en una sola plataforma, organizada por procesos.** EcoGestion reúne la operación (fluvial, cargues, transporte, agrícola), los clientes (portal e Indega · FEMSA), las compras con envío a SAP, la gestión humana, la tecnología, lo administrativo y la analítica de Siamo Servicios. Cada persona entra una vez y encuentra su trabajo en el proceso al que pertenece.

| | |
|---|---|
| Tecnología | Laravel 11 (PHP 8.2+), PostgreSQL 14+, Blade + Bootstrap 3 + jQuery, Docker |
| Arquitectura | Monolito modular: `app/Modulos/<Proceso>/<Módulo>` (backend) ↔ `resources/views/modulos/<proceso>/<módulo>` (frontend) |
| Tamaño | 22 módulos · ~900 rutas · ~540 vistas · ~110 modelos |
| Documentación | [`docs/`](docs/README.md) |

## Arrancar en 3 pasos (Windows + Docker)

```bash
cp .env.example .env              # y completar las variables (docs/04-operacion/despliegue.md)
docker compose up -d --build      # o doble clic en scripts/windows/iniciar.bat
docker compose exec web php artisan migrate --force
```

Abrir `https://localhost:8443`. Para detener: `scripts/windows/detener.bat`.

## Mapa del repositorio

```
├── app/                    BACKEND (PHP)
│   ├── Modulos/            ★ El negocio: un módulo por proceso → app/Modulos/<Proceso>/<Módulo>/
│   ├── Nucleo/             Código compartido: bases, traits (Concerns), funciones globales (Helpers), compatibilidad
│   ├── Integraciones/      Conexiones externas: SAP, Google, Indega
│   ├── Http/               Arranque web de Laravel: Kernel, middleware, controlador base CRUD, login
│   ├── Models/             Modelos compartidos: usuario, roles, permisos, menú, parámetros
│   └── Console/ Events/ Exceptions/ Notifications/ Providers/ View/   (convenciones de Laravel)
├── resources/              FRONTEND
│   ├── views/modulos/      ★ Pantallas de cada módulo (mismo árbol que app/Modulos)
│   ├── views/nucleo/       Cascarón: layouts, barra superior, componentes de UI, correos, cartas
│   ├── css/  js/           Diseño EcoGestion (plataforma/), código de módulos (modulos/), librerías (libs/)
│   └── views/{auth,components,errors,vendor}   (convenciones de Laravel)
├── routes/                 Rutas generales (login, 404). Las de cada módulo están en su rutas.php
├── config/                 Configuración. Mapa de procesos: areas.php · Guías de pantallas: guias.php
├── database/migrations/    Una carpeta por módulo: <proceso>-<módulo>/
├── public/                 Lo que se sirve tal cual: assets/ecogestion (propio), assets/scripts|stylesheets (librerías)
├── scripts/                windows/ (iniciar, detener, logs) · docs/ (generar documentación)
├── docker/                 Imagen y configuración de Apache
├── tests/                  Pruebas automáticas
└── docs/                   Documentación: producto, arquitectura, desarrollo, operación y módulos
```

## Crear un módulo nuevo

Copie `docs/plantilla-modulo/` a `app/Modulos/{Modulo}/` y reemplace `{Modulo}` / `{modulo}`. Estándar: [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md). Guía completa: [docs/03-desarrollo/crear-un-modulo.md](docs/03-desarrollo/crear-un-modulo.md).

## Documentación

| Para… | Lea |
|---|---|
| Entender qué hace el sistema | [Propósito](docs/01-producto/proposito.md) · [Requerimientos](docs/01-producto/requerimientos.md) · [Manual de usuario](docs/01-producto/manual-de-usuario.md) |
| Entender cómo está hecho | [Arquitectura](docs/02-arquitectura/arquitectura.md) · [Estructura del proyecto](docs/ARQUITECTURA.md) · [Patrones](docs/02-arquitectura/patrones-de-diseno.md) · [Decisiones](docs/02-arquitectura/decisiones.md) · [Base de datos](docs/02-arquitectura/base-de-datos.md) |
| Programar | [Reglas y convenciones](docs/03-desarrollo/reglas-y-convenciones.md) · [Crear un módulo](docs/03-desarrollo/crear-un-modulo.md) · [Frontend](docs/03-desarrollo/frontend.md) · [Metodología](docs/03-desarrollo/metodologia.md) |
| Publicar y operar | [Despliegue](docs/04-operacion/despliegue.md) · [Estado del sistema](docs/04-operacion/estado.md) · [Errores conocidos](docs/04-operacion/errores-conocidos.md) |
| Un módulo en particular | [Índice de módulos](docs/modulos/README.md) |

## Licencia

Software propietario de Siamo Servicios S.A.S., desarrollado con DihekeSoft. Uso restringido.
