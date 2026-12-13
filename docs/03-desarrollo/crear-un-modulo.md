# Crear un módulo

Un **módulo** es una parte de un proceso de la empresa con sus propias pantallas y tablas (por ejemplo,
*Mantenimiento* o *Compras*). Todos tienen la misma forma; el estándar completo está en
[ARQUITECTURA.md](../ARQUITECTURA.md).

## Pasos

1. Copie `docs/plantilla-modulo/` a `app/Modulos/{Modulo}/`.
2. Reemplace `{Modulo}` (StudlyCase, p. ej. `Mantenimiento`) y `{modulo}` (kebab-case, p. ej. `mantenimiento`) en todos los archivos.
3. Borre las carpetas que no use.
4. Escriba `Rutas/web.php`, los controladores, servicios, modelos, migraciones y vistas.
   - Las vistas se llaman `view('{modulo}::{tema}.{vista}')`.
   - Las migraciones van en `BaseDeDatos/Migraciones/` (se cargan solas).
   - Los comandos en `Backend/Comandos/` se registran solos.
5. Agregue la opción al menú en `config/areas.php` y, si la base ya existe, con una migración que inserte en `NAVEGACION`.
6. Verifique:

   ```bash
   composer dump-autoload
   php artisan optimize:clear
   php artisan route:list --path={modulo}
   ```

7. Complete el `LEEME.md` del módulo; las secciones automáticas se regeneran con
   `php scripts/orden/generar-leeme.php {Modulo}` y el índice con `php scripts/docs/generar-indice-modulos.php`.

## Reglas

- Un módulo no usa clases internas de otro: lo compartido sube al Núcleo (`app/Nucleo`) o se comunica por eventos o contratos (`app/Nucleo/Backend/Contratos`).
- El CSS y el JS del módulo van en `Frontend/Estilos` y `Frontend/Scripts` y se incrustan en la vista con `file_get_contents(app_path(...))`.
- Textos para el usuario en español claro; nombres de clases y carpetas según la tabla de ARQUITECTURA.md.
