# Reglas y convenciones

Estas reglas existen para que el código se vea igual sin importar quién lo escribió. Si una regla no sirve, se discute y se cambia aquí, no se ignora en silencio.

## 1. Dónde va cada cosa

* **Todo lo de negocio vive en un módulo**: `app/Modulos/<Proceso>/<Módulo>/` y sus pantallas en `resources/views/modulos/<proceso>/<módulo>/`. Siempre dos niveles: proceso y módulo.
* **Lo compartido va en el núcleo**: `app/Nucleo/` (PHP) y `resources/views/nucleo/` (vistas). El núcleo nunca importa nada de un módulo.
* **Un módulo no toca las tablas de otro** con SQL directo. Si necesita datos de otro módulo, usa su modelo o, mejor, un método de su servicio.
* **Conexiones externas** en `app/Integraciones/<Sistema>/`, siempre con una interfaz y una implementación simulada.
* Antes de crear un archivo, mire la estructura de un módulo en [ARQUITECTURA.md](../ARQUITECTURA.md).

## 2. Nombres

| Qué | Convención | Ejemplo |
|---|---|---|
| Proceso y módulo (carpeta PHP) | PascalCase, en español, sin tildes | `GestionHumana/Tramites` |
| Proceso y módulo (carpeta de vistas y URL) | kebab-case | `gestion-humana/tramites` |
| Carpeta de migraciones | `<proceso>-<módulo>` | `operaciones-fluvial` |
| Clase de controlador | `<Entidad>Controller`, singular | `EquipoController` |
| Modelo | singular, PascalCase | `OrdenTrabajo` |
| Servicio | nombre del proceso o de la acción | `Compras`, `EnviosSap` |
| Trabajo en cola | verbo + objeto | `EnviarOrdenSap` |
| Comando | `<modulo>:<accion>` en kebab-case | `compras:sap-reintentar` |
| Vista | `index`, `create`, `edit`, `show`, `form-inputs`; parciales en kebab-case | `form-inputs.blade.php` |
| Tabla | MAYÚSCULAS, plural | `INFRA_ACTAS` |
| Columna | `PREF_NOMBRE` (prefijo de 4 letras) | `ACFI_CODIGO` |
| Permiso | `<recurso>-<acción>` o `<módulo>-gestionar` / `-ver` | `infra-gestionar` |
| Ruta (nombre) | `<módulo>.<recurso>.<acción>` | `infra.equipos.index` |
| Funciones globales | snake_case, en el archivo del tema | `format_date()` en `Helpers/fechas.php` |

**Idioma**: el código nuevo va en español (clases, métodos y variables del dominio). El código heredado en inglés (`EmployersController`, `getArrays`) se conserva para no romper referencias; al tocarlo, no se renombra «de paso».

## 3. Código PHP

* **Estilo**: Laravel Pint (`./vendor/bin/pint`), configurado en `pint.json`. Indentación de 4 espacios.
* **Controladores delgados**: reciben, validan, llaman y responden. Si hay reglas de negocio, van al servicio del módulo.
* **Validación**: en `rules()` del modelo (la usa el controlador base) o en el controlador con `$request->validate()`. Nunca confiar en lo que llega del navegador.
* **Permisos**: toda ruta con `auth`; toda acción con su permiso (middleware `permission:` en la ruta o `abort_unless(...)` en el servicio).
* **Consultas**: con Eloquent o el constructor de consultas. Nada de concatenar valores del usuario en SQL.
* **Fechas**: `Carbon` y los helpers de `fechas.php` (festivos de Colombia incluidos).
* **Errores**: mensajes en español que digan qué hacer («Cierra sesión y vuelve a entrar»), y el detalle técnico en el log.
* **Tamaño**: si una clase pasa de unas 400 líneas o un método de unas 60, se divide.
* **Comentarios**: explican el *por qué*, no el *qué*. Cada clase empieza con un bloque que dice para qué sirve.

## 4. Base de datos

* Una migración por cambio, en la carpeta del módulo. Nunca editar una migración que ya corrió en producción: se crea otra.
* Tablas con traza (`$this->setTraza($table, 'PREF')`) y comentario (`setComment`).
* Los permisos nuevos se crean en la migración con `crearPermisos()`.
* Llaves foráneas e índices para toda relación. Revise con `php artisan eco:bd-diagnostico`.

## 5. Frontend

* Toda pantalla extiende `nucleo.layouts.menu` y llena `title`, `page_heading` y `section`.
* Formularios con `<x-forms.input>` / `<x-forms.select>` o `nucleo.ui.forms.input`: el diseño y el comportamiento llegan solos.
* Botones: `.btn-primary` (acción principal), `.btn-default` (secundaria), `.btn-danger` (borrar). Solo íconos de Font Awesome 6.
* Colores: solo las variables de `ecogestion.css` (`var(--area)`, `var(--text)`…), para que funcione el modo oscuro.
* JS de un módulo en `resources/js/modulos/<proceso>/` o `public/assets/ecogestion/modulos/<proceso>/`, nunca dentro de la vista si pasa de unas 30 líneas.
* Cada pantalla nueva necesita su mini guía en `config/guias.php`.
* Detalle en [frontend](frontend.md).

## 6. Textos para el usuario

* Español claro y en el lenguaje del usuario: «Pedir ayuda a TIC», no «Crear ticket»; «Guardar», no «Submit».
* Los mensajes de error dicen qué pasó y qué hacer.
* Las fechas en formato `dd/mm/aaaa` y la moneda con separador de miles.

## 7. Seguridad

* El `.env` y sus copias (`.env.*`) nunca van al repositorio ni se pegan en chats o tickets. Si una clave se expone, se cambia.
* Los archivos de credenciales (JSON de Firebase, certificados) van fuera de `public/`.
* Los volcados de base de datos (`db-init/`) no se suben al repositorio.

## 8. Git

* **Ramas**: `main` (lo que está en producción), `develop` (lo que viene en la próxima versión), `feature/<modulo>-<descripcion>` y `fix/<descripcion>`.
* **Mensajes de commit**: en español, en imperativo y diciendo qué cambia para el usuario. Por ejemplo: `Compras: enviar órdenes a SAP con reintentos`.
* **Antes de pedir revisión**: `php artisan route:list` sin errores, Pint aplicado, pruebas en verde, documentación del módulo actualizada (`php scripts/orden/generar-leeme.php <Modulo>`).
* Nada de archivos generados en el repositorio: `storage/framework`, `public/build`, `public/indega`, `vendor`, `node_modules`.

## 9. Definición de terminado

Una tarea está terminada cuando:

1. Funciona en el ambiente local con datos reales de prueba, en modo claro y oscuro y en el celular si aplica.
2. Respeta estas reglas y la estructura.
3. Tiene sus permisos, su opción en `config/areas.php` y su guía en `config/guias.php`.
4. Pasa las pruebas, y las pantallas que tocó cargan sin errores.
5. La documentación quedó al día: README del módulo y, si cambió algo de fondo, `docs/`.
6. Otra persona la revisó.
