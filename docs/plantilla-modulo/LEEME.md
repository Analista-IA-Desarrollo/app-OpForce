# {Modulo}

> Copie esta carpeta a `app/Modulos/{Modulo}/`, reemplace `{Modulo}` (StudlyCase) y `{modulo}`
> (kebab-case) en todos los archivos y borre las carpetas que no use. Estándar: `docs/ARQUITECTURA.md`.

## Qué hace

Una o dos frases: para quién es y qué problema resuelve.

## Pantallas

| URL | Ruta | Qué muestra | Permiso |
|---|---|---|---|
| `/{modulo}` | `{modulo}.inicio.ver` | … | `{modulo}-ver` |

## Tablas

| Tabla | Modelo | Qué guarda |
|---|---|---|
| `XXX_EJEMPLOS` | `Backend/Modelos/Ejemplo` | … |

## Depende de

- **Núcleo**: usuarios, permisos, layout `nucleo.layouts.menu`, helpers.
- **Otros módulos**: ninguno (si aparece uno, es un pendiente: debe pasar por el Núcleo o por eventos).

## Quién lo usa

- Roles/permisos: …
- Otros módulos que lo escuchan (eventos): …

## Configuración

`config/{modulo}.php` (si aplica; `config/` no se mueve).

## Estructura

```
Backend/{Controladores,Validaciones,Servicios}/{Tema}/
Backend/{Modelos,Catalogos,Eventos,Comandos}/
Api/Controladores/
Frontend/{Vistas/{tema},Componentes,Scripts,Estilos}/
Rutas/{web.php,api.php}
BaseDeDatos/{Migraciones,Semillas}/
Configuracion/{modulo}.php
Pruebas/
Proveedor/{Modulo}Proveedor.php
```
