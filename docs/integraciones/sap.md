# Integración con SAP Business One (órdenes de compra)

EcoGestion crea en SAP las **órdenes de compra** que el área de Compras arma en el sistema. Esto evita volver a digitarlas.

## Cómo funciona

1. Compras arma la orden en EcoGestion. Una orden se crea por proveedor, desde la solicitud o desde el cuadro comparativo.
2. Hay dos formas de mandarla a SAP:
   * En la orden, el botón **Enviar a SAP**.
   * En **Compras → Proveedores y catálogo → Envíos a SAP**, la opción **Revisar y enviar**. Muestra exactamente lo que va a recibir SAP: proveedor, líneas, impuestos, cuentas y normas de reparto.
3. El resultado queda en la bitácora `CMP_SAP_ENVIOS`:
   * Estados posibles: `pendiente`, `enviando`, `enviado` (con el N.º de SAP) y `error` (con el motivo).
   * Los envíos con error se pueden **reintentar**.

Una orden no se envía dos veces. Si se reintenta después de un corte de red y SAP sí la había creado, el conector busca la orden por su referencia (`NumAtCard = OC-0001-<id>`) y la reutiliza.

## Arquitectura

```
app/Integraciones/Sap/
├── ConectorSap.php            contrato: probar, buscarSocio, crearOrdenCompra
├── Sap.php                    fábrica según SAP_DRIVER y base SAP por empresa
├── SapException.php           error (indica si es reintentable)
└── Conectores/
    ├── ServiceLayer.php       SAP B1 Service Layer (/b1s/v1): sesión B1SESSION en caché, re-login en 401
    ├── ApiHttp.php            API propia de la empresa delante de SAP (mismo JSON)
    └── Simulado.php           pruebas: no llama a SAP
app/Modulos/Compras/Abastecimiento/
├── Services/EnviosSap.php     arma el documento y registra el resultado
├── Jobs/EnviarOrdenSap.php    envío en cola con reintentos (60 s, 5 min, 15 min)
├── Commands/ReintentarEnviosSap.php   php artisan compras:sap-reintentar
├── Controllers/SapController.php      pantalla Envíos a SAP
└── Models/EnvioSap.php        tabla CMP_SAP_ENVIOS
```

## Configuración (variables de entorno del servidor)

| Variable | Para qué | Ejemplo |
|---|---|---|
| `SAP_DRIVER` | `simulado` (por defecto), `service_layer` o `http` | `service_layer` |
| `SAP_COLA` | `true` para enviar en segundo plano (requiere `php artisan queue:work`) | `true` |
| `SAP_INTENTOS` | Reintentos automáticos en la cola | `3` |
| `SAP_TIMEOUT` | Segundos de espera | `30` |
| `SAP_VERIFICAR_SSL` | Poner `false` solo si SAP usa un certificado propio no instalado | `true` |
| `SAP_SL_URL` | URL del Service Layer | `https://sap.empresa.local:50000/b1s/v1` |
| `SAP_SL_COMPANY_DB` | Base de datos de SAP por defecto | `SBO_SIAMO` |
| `SAP_SL_USUARIO` / `SAP_SL_CLAVE` | Usuario de SAP con permiso de crear órdenes de compra | — |
| `SAP_SL_EMPRESAS` | Base SAP por empresa de EcoGestion, en la forma `EMPL_ID=BASE;EMPL_ID=BASE` | `1=SBO_SIAMO;2=SBO_OTRA` |
| `SAP_HTTP_URL` | Con `SAP_DRIVER=http`: endpoint que recibe el POST | `https://api.empresa.com/sap/ordenes` |
| `SAP_HTTP_TOKEN` | Token, enviado como `Authorization: Bearer …` | — |
| `SAP_HTTP_HEADER` | Si la API usa una cabecera propia (p. ej. `X-Api-Key`) en lugar de Bearer | — |
| `SAP_HTTP_RESP_DOCENTRY` / `SAP_HTTP_RESP_DOCNUM` | Ruta del número en la respuesta JSON | `data.DocEntry` |
| `SAP_TIPO_DOCUMENTO` | `auto`, `items` o `servicios` | `auto` |
| `SAP_CARDCODE` | Plantilla del código del proveedor; `{nit}` es el NIT sin dígito de verificación | `P{nit}` |
| `SAP_BUSCAR_SOCIO` | Buscar el proveedor en SAP por NIT (`FederalTaxID`) antes de usar la plantilla | `true` |
| `SAP_DIAS_ENTREGA` | Días para la fecha de entrega (`DocDueDate`) | `8` |
| `SAP_BODEGA` | Bodega (`WarehouseCode`) para órdenes de artículos | `01` |

Después de cambiar variables, ejecutar `php artisan config:cache`. Para probar la conexión, usar el botón **Probar conexión** en Envíos a SAP; solo lo ve el administrador de Compras.

### Compatibilidad con la versión anterior del conector

Las variables de la versión anterior siguen funcionando:

* `SAP_KIND=real` con `SAP_URL` equivale a `SAP_DRIVER=http`.
* `SAP_TOKEN` equivale a `SAP_HTTP_TOKEN`.

En ese caso el documento se envía en el **formato plano** anterior (`empresa`, `numero`, `codigo`, `fecha`, `proveedor`, `items`…). Use `SAP_HTTP_FORMATO=b1` para mandar el formato de SAP Business One. La migración de fusión copia el historial de `SAP_ENVIOS` a `CMP_SAP_ENVIOS`.

## Documento que se envía (`POST /PurchaseOrders`)

| SAP | EcoGestion |
|---|---|
| `CardCode` | Proveedor encontrado por NIT, o la plantilla `SAP_CARDCODE` |
| `DocType` | `dDocument_Items` si todas las líneas tienen código de catálogo; si no, `dDocument_Service` |
| `NumAtCard` | `OC-0001-<id>`: referencia única que evita duplicados |
| `DocumentLines[].ItemCode`, `Quantity`, `UnitPrice` | Código, cantidad y precio del ítem (órdenes de artículos) |
| `DocumentLines[].ItemDescription`, `LineTotal` | Descripción y total (órdenes de servicio) |
| `TaxCode` | `SITE_INDICADORIMPUESTOS` (p. ej. `IVAD05`) |
| `AccountCode` | `SITE_CUENTAMAYOR`, o la cuenta del producto del catálogo |
| `CostingCode`…`CostingCode5` | Normas de reparto: unidad de negocio, cliente, contrato, sucursal y ciudad |
| `ProjectCode` | `SITE_PROYECTO` |

Las columnas de cada dimensión se cambian en `config/sap.php` (`documento.dimensiones`) si en SAP están en otro orden.

## Puesta en marcha

1. `php artisan migrate`: crea `CMP_SAP_ENVIOS` y la columna `OCOM_SAPDOCNUM`.
2. Configurar las variables. Se recomienda probar primero contra la base de pruebas de SAP.
3. Con `SAP_COLA=true`, tener el worker activo: `php artisan queue:work --queue=default`.
4. Opcional: programar `php artisan compras:sap-reintentar` cada hora. Reintenta los envíos con error, hasta 10 intentos por orden.

## Errores frecuentes

| Mensaje | Causa | Solución |
|---|---|---|
| El proveedor no tiene NIT | La orden se creó con un proveedor escrito a mano | Elegir el proveedor de la lista, que trae el NIT, o crearlo en Proveedores |
| No tiene cuenta contable | La orden es de servicio y el ítem no tiene cuenta | Completar la cuenta en el ítem o en el catálogo de productos |
| SAP rechazó el inicio de sesión | Usuario, clave o base incorrectos | Revisar `SAP_SL_*` |
| `SAP respondió 400 … Invalid BP code` | El proveedor no existe en SAP | Crearlo en SAP o ajustar `SAP_CARDCODE` |
| No se pudo conectar | Red o firewall entre el servidor y SAP | El servidor debe llegar al puerto del Service Layer (por defecto 50000) |
