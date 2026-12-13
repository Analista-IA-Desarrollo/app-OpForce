# Mi asistente de correo (Plataforma · Correo)

Cada persona de EcoGestion conecta **su propio Gmail** y su asistente le ordena la bandeja en cuatro grupos
(Te toca · Esperando a otros · Leer luego · Para archivar), le prepara respuestas, le recuerda a quién no le
ha respondido y refleja cada decisión en Gmail con etiquetas `Mi Asistente/…`.

- Menú: **Mi espacio → Mi asistente de correo** (`/mi-correo`). Visible para todos los usuarios (`'todos' => true`).
- El correo **no se guarda** en EcoGestion: se lee de Gmail en cada sincronización.
- Se guarda por usuario (tabla `CORREO_ASISTENTES`): tokens de Google **cifrados**, perfil, reglas, memoria,
  estados de seguimiento y progreso.
- Nunca envía un correo sin que la persona pulse **Enviar** y luego **Confirmar envío**.

## 1. Google Cloud (una sola vez, la hace TI)

1. En https://console.cloud.google.com crea (o elige) un proyecto, p. ej. «EcoGestion».
2. **APIs y servicios → Biblioteca →** habilita **Gmail API** y **Google Calendar API**.
3. **Pantalla de consentimiento de OAuth**:
   - Si las cuentas son de Google Workspace de la empresa: tipo **Interno** (no requiere verificación de Google).
   - Si son cuentas @gmail.com personales: tipo **Externo**; mientras esté en «Prueba» agrega a cada usuario
     como *usuario de prueba* (máx. 100). Para uso abierto Google exige verificación de los permisos de Gmail.
   - Permisos: `openid`, `email`, `profile`, `gmail.modify`, `gmail.send` y `calendar.events` (Calendar es opcional: si la persona no lo acepta, solo se oculta su agenda de Google).
4. **Credenciales → Crear credenciales → ID de cliente de OAuth → Aplicación web**.
   - URI de redireccionamiento autorizado: `https://<tu-dominio-ecogestion>/mi-correo/google/callback`
     (debe coincidir exactamente con `GOOGLE_REDIRECT_URI`; Google exige HTTPS salvo `localhost`).
5. Copia el *ID de cliente* y el *Secreto de cliente*.

## 2. Gemini (IA del chat y borradores, opcional)

Crea una API key en https://aistudio.google.com/apikey. Sin ella el asistente funciona igual
(ordena, sugiere respuestas con plantillas, entiende órdenes simples); solo se desactivan el chat libre
y «Redactar con IA».

## 3. Variables en `.env`

```
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxxxxx
GOOGLE_REDIRECT_URI=https://<tu-dominio>/mi-correo/google/callback
GEMINI_API_KEY=xxxxxxxx
GEMINI_MODEL=gemini-2.5-flash
# Opcional: solo permitir cuentas de estos dominios (separados por coma). Vacío = cualquiera.
CORREO_DOMINIOS=proservis.co
```

No pegues estos valores en chats ni los subas al repositorio.

## 4. Despliegue

```
docker compose up -d --build
docker compose exec web php artisan migrate
docker compose exec web php artisan optimize:clear
```

## 5. Uso

1. Cada persona entra a **Mi asistente de correo → Conectar mi Gmail** y acepta los permisos.
2. En **Mi asistente** elige su rol, firma, VIP, temas importantes, etiquetas y nivel de ayuda.
3. **Hoy** muestra el siguiente paso y las sugerencias; **Bandeja** la lista con panel de lectura.
4. Atajos: `/` chat · `J/K` moverse · `R` responder · `E` esperar · `L` leer luego · `A` hecho · `Esc` cerrar.
5. Para desconectar: **Mi asistente → Desconectar mi Gmail** (revoca el acceso en Google).

## Archivos

- `config/correo.php` · `app/Integraciones/Google/{GoogleOAuth,Gmail,GoogleException}.php`
- `app/Modulos/Plataforma/Correo/{Controllers,Models,Services,rutas.php}`
- `database/migrations/plataforma-correo/2026_10_30_100001_create_correo_asistentes_table.php`
- `resources/views/modulos/plataforma/correo/{app,_estilos}.blade.php`
- `resources/js/modulos/plataforma/correo/` (motor del Gestor de correos reutilizado: `engine/`, `utils/`, `data/`, y `app.js`)

## Funciones

- **Hoy**: titular del día, siguiente paso, «Tu día» (reuniones, recordatorios, tareas que vencen) y sugerencias.
- **Bandeja**: Te toca · Esperando · Leer luego · Para archivar, con panel de lectura. En «Más»: crear regla con correos
  como este, corregir al asistente, recuérdame esto y agendar en Google Calendar.
- **Tareas**: tablero Por hacer / En curso / Hechas (arrastrar y soltar), subtareas, fecha límite, prioridad; un correo se
  convierte en tarea (sale de la bandeja con la etiqueta «Mi Asistente/Tareas»). Se pueden enviar a Google Calendar.
- **Calendario**: mes o agenda con tareas, seguimientos, recordatorios y reuniones de Google Calendar; crear eventos.
- **Modo enfoque**: despachar «Te toca» uno a uno con atajos R F E L T A S.
- **Estadísticas**: despachadas por día, estado de la bandeja, quién escribe más, tipos, etiquetas, esperas.
- **Reglas automáticas**: «todos los correos como este → completar / leer luego / esperando / importante / etiquetar».
  Las de «Completar y mover» se aplican solas en cada sincronización.
- **Chat**: entiende «recuérdame el viernes a las 3 llamar a Juan», «anota una tarea: …», «archiva lo de…»; con Gemini
  también propone recordatorios, tareas y eventos (la persona confirma).
- **Campana de avisos** (barra superior de EcoGestion, en cualquier pantalla) y **notificaciones de escritorio**:
  urgentes, correos nuevos importantes (configurable), conversaciones que vuelven, personas que no responden, tareas
  vencidas, recordatorios del día y reuniones que empiezan en menos de una hora. Se revisa cada 2 minutos.

## Pendiente

Clasificación con IA de toda la bandeja y app de escritorio (Electron).
