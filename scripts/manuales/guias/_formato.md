# Cómo escribir una guía de manual

Cada manual es un archivo `guias/<slug>.mjs` que exporta un objeto. El motor (`manual.mjs`) abre la **copia** de
OpForce (https://localhost:8445, base `zafora_manuales`), toma las capturas, dibuja los recuadros numerados y arma
`docs/manuales/Manual - <titulo>.pdf`. Ejemplo completo: `guias/compras.mjs`.

```
cd scripts/manuales
node explorar.mjs /ruta/de/la/pantalla [captura.png] [ancho]   # lista botones, campos y tarjetas con su selector
$env:VISTAS="1"; node manual.mjs <slug>                         # (PowerShell) arma el PDF y una imagen por hoja
$env:PASO="3"; node manual.mjs <slug>                           # rehace solo la captura 3
```
Revisa `salida/<slug>/hoja-N.png` (una imagen por hoja del PDF) y `salida/<slug>/NN.jpg` (capturas). Si el motor
avisa «no encontré …», el selector no existe o no está visible: corrígelo.

## Campos de la guía
| campo | qué es |
|---|---|
| `slug`, `titulo`, `subtitulo` | nombre del archivo, título de portada, una frase de para qué sirve |
| `proceso` | clave del dominio en `config/areas.php` › `domains` (operaciones, clientes, compras, humana, tecnologia, administrativa, financiera, analitica, personal, sistema): con ella se publica en «Manuales y guías» |
| `color`, `icono` | color del módulo (el de su dominio) e ícono Font Awesome 6 (`fas fa-…`) |
| `sirve` | 3 tarjetas `{icono, titulo (1-2 palabras), texto (máx. ~10 palabras)}` |
| `roles` | 2–4 `{icono, quien, hace}` |
| `donde` | cómo llegar desde el menú |
| `pasos` | 5–10 pasos (uno por hoja) |
| `recuerda` | 3–5 `{icono, texto}` para la última hoja |
| `usuario` | (opcional) usuario por defecto de todas las capturas |

## Cada paso
| campo | qué es |
|---|---|
| `quien`, `titulo`, `corto`, `icono` | rol (encabezado pequeño), título del paso, 1 palabra para el mapa, ícono |
| `url` | ruta en OpForce. `{{sql: select … }}` se reemplaza por el resultado en la copia (esquema siamotools) |
| `ruta` | migas: `'Compras > Nueva solicitud'` |
| `texto` | UNA frase corta |
| `marcas` | `{n, sel, texto?, cual?, nota, lado?, margen?}`: `sel` selector CSS; `texto` filtra por el texto visible; `cual` el n-ésimo; `nota` lo que se ve en el PDF junto al número (máx. ~12 palabras, `**negrita**`, `«Botón»` se ve como botón) |
| `acciones` | antes de capturar: `{click: sel, texto?}`, `{escribir: [sel, 'texto']}`, `{elegir: [sel, valor]}`, `{abrir: 'details'}`, `{scroll: sel}`, `{eval: 'js'}`, `{tecla: 'Escape'}`, `{esperar: ms}`; `pausa` ms después |
| `usuario` | `304` (admin, por defecto) o `'manual.empleado'` (Ana María Torres, empleada sin permisos de equipo) u otro usuario de la copia |
| `movil: true` | captura de celular (390 px) en marco de teléfono |
| `alto` | alto de la ventana (por defecto 860) si lo marcado queda abajo |
| `recorte` | `'marcas'` = solo la zona marcada (+`relleno`); un selector; o nada = pantalla sin el menú lateral |
| `completa: true` | no recortar |
| `atenuar: false` | no oscurecer lo que no está marcado |
| `tip`, `ojo` | recuadro verde de consejo / amarillo de cuidado (una frase) |

## Reglas
- **Más imagen que texto**: frases cortas, resalta solo lo que la persona debe tocar o mirar (2–5 marcas por paso).
- Nunca envíes formularios ni guardes nada: solo navega, abre, escribe de ejemplo.
- Los datos de ejemplo van en `semillas/<slug>.php` (solo corren en la copia; ver `semilla.php`). Cárgalos con:
  `docker cp semillas/<slug>.php zafora-manuales:/tmp/semillas/ ; docker exec zafora-manuales php /tmp/semilla.php <slug>`
  (Git Bash: `export MSYS_NO_PATHCONV=1`). Deben poder correr dos veces sin duplicar (updateOrCreate / borrar lo suyo antes).
- No captures la campana como el usuario 304 (muestra correos reales de su Gmail): usa `manual.empleado`.
- **Nada de personas reales**: `crear-copia.sh` corre `anonimizar.php`, que cambia en la copia nombres, cédulas, correos y
  teléfonos por personas ficticias. No pongas nombres reales en guías ni semillas; los de ejemplo son los usuarios `manual.*`.
- Pantallas lentas: `espera` (ms) en el paso o la variable `ESPERA` alargan la carga (90 s por defecto); `bloquear` (regex)
  cancela peticiones que no dejan quieta la red (p. ej. un monitor que consulta sin parar).
