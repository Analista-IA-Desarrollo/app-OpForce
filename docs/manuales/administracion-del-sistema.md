# Manual · Administración del sistema y datos maestros

> **Proceso:** Sistema › Seguridad y configuración / Datos maestros · **Para:** administradores. **Código:** el Núcleo
> (`app/Nucleo`), no un módulo. Con capturas: «Manual - Administración del sistema.pdf».
> Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Accesos** | Quién entra y qué puede ver y hacer (usuarios, roles y permisos). |
| **Menú** | El menú por macroprocesos, procesos y áreas. |
| **Configurar** | Parámetros, listas desplegables, logos, cargas masivas y datos maestros. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Administrador** | Crea usuarios, asigna roles, ajusta la configuración y los datos maestros |
| **Líder de área** | Pide al administrador los accesos de su equipo |

## Dónde está

Menú **Sistema**:

- **Seguridad y configuración:** Usuarios, Roles, Permisos, Cargas masivas (Excel), Carga directa a tablas, Parámetros
  del sistema, Parámetros generales, Listas desplegables, Portales de clientes, Menú, Logos y membretes.
- **Datos maestros:** Empresas, Gerencias, Unidades de negocio, Zonas, Unidades de medida, Países, Departamentos y
  Ciudades.

## Paso a paso

1. **Usuarios:** busque por usuario, nombre o cédula; **Crear Nuevo**: usuario, correo, roles, empresas y gerencias. La
   contraseña la crea la persona con «¿Olvidaste tu contraseña?».
2. **Roles:** busque el módulo o permiso, marque el área completa o permiso por permiso. Todos los que tienen el rol
   cambian a la vez. Los permisos no se crean a mano.
3. **Menú:** arrastre para ordenar; edite nombre, ícono y permiso. Una opción sin permiso la ven todos.
4. **Cargas masivas:** descargue la plantilla, llénela, cárguela y revise los errores por fila.
5. **Parámetros y listas:** valores que usan los módulos (topes, listas separadas por coma, metas). Por ejemplo, los
   orígenes y destinos de FEMSA que usan Transporte y Logística.
6. **Logos y membretes:** el logo y el membrete de cada empresa en los PDF.
7. **Portales de clientes:** qué módulos ve cada portal.
8. **Datos maestros:** todas las listas funcionan igual: buscar, crear, editar y enviar a eliminados.

## Cómo se conecta con los demás módulos

Todo lo de aquí lo usan los demás: los **usuarios y roles** deciden qué ve cada persona en cada módulo; las **empresas**,
**unidades de negocio**, **zonas** y **ciudades** son las mismas en Facturación, Agrícola, Personal, Activos y
Transporte; los **parámetros** configuran reglas de varios módulos.

## Recuerda

- Dé accesos por roles, no permiso por permiso.
- Nunca comparta ni escriba contraseñas.
- Cuando alguien sale de la empresa, desactive su usuario el mismo día (o use [Solicitudes a TI](solicitudes-ti.md)).
