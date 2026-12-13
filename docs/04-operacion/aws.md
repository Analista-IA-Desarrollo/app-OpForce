# OpForce en AWS

Rama `aws`. Todo lo de esta guía está en el repositorio.

> **Primera subida a producción (OpForce sobre la base de producción actual):** sigue el orden de
> [entrega-aws.md](entrega-aws.md): respaldo, `.env`, desplegar (= migrar), importar los datos propios y verificar.

| Archivo | Para qué |
|---|---|
| `docker/Dockerfile.aws` (+ `.dockerignore`) | Imagen de producción: front compilado aparte, sin Node, sin dependencias de desarrollo, sin `.env` |
| `docker/entrypoint-aws.sh` | Al arrancar: exige `APP_KEY`, deja en caché configuración, rutas, eventos y vistas |
| `deploy/aws/docker-compose.yml` | Servicios en el servidor: `web`, `queue`, `scheduler` (la base es externa) |
| `deploy/aws/desplegar.sh` | Baja la imagen de ECR, corre migraciones y enciende la versión nueva |
| `deploy/aws/instalar-servidor.sh` | Prepara un EC2 nuevo (Docker y `/opt/opforce`) |
| `deploy/aws/env.ejemplo`, `servidor.conf.ejemplo` | Variables de producción y datos de ECR |
| `bitbucket-pipelines.yml` | Push a `aws` → construye y sube la imagen; un clic → despliega |

```
Bitbucket (push a «aws») ──► imagen en ECR ──► EC2 /opt/opforce (docker compose: web · queue · scheduler)
                                                      │                    │
                                                      ▼                    ▼
                                         PostgreSQL actual (172.31.7.38)   S3 (adjuntos)
```

La guía usa **un servidor EC2 con Docker**: es lo más parecido a lo que ya corre y lo más fácil de mantener.
La misma imagen sirve después para ECS Fargate si se quiere (ver el final).

## 0. Una sola vez en tu PC: el paquete de S3

Laravel necesita `league/flysystem-aws-s3-v3` para hablar con S3. Con el contenedor encendido:

```powershell
docker compose exec web composer require league/flysystem-aws-s3-v3 "^3.0" --no-interaction
git add composer.json composer.lock
git commit -m "Paquete de S3 para los archivos subidos"
```

Sin esto, `ARCHIVOS_DISCO=s3` falla; con `ARCHIVOS_DISCO=local` todo sigue funcionando.

## 1. Piezas en la consola de AWS

Todo en la misma región de la base actual.

1. **ECR** → *Create repository* → nombre `opforce`, privado.
2. **S3** → *Create bucket* → p. ej. `opforce-archivos-siamo`, *Block all public access* activado, cifrado por defecto, *Versioning* activado (para recuperar borrados).
3. **IAM, rol del servidor** (*Roles → Create role → EC2*) con:
   - `AmazonEC2ContainerRegistryReadOnly`
   - Una política propia de S3 sobre el bucket: `s3:GetObject`, `s3:PutObject`, `s3:DeleteObject`, `s3:ListBucket` en `arn:aws:s3:::opforce-archivos-siamo` y `arn:aws:s3:::opforce-archivos-siamo/*`.
   Con el rol, el `.env` del servidor no lleva claves de AWS.
4. **IAM, usuario para Bitbucket** con permiso solo de subir al repositorio ECR (`AmazonEC2ContainerRegistryPowerUser` o una política limitada a `opforce`). Crea una *access key*: va a las variables de Bitbucket.
5. **EC2** → Amazon Linux 2023, `t3.medium` (2 vCPU, 4 GB) o mayor, disco gp3 de 40 GB, en la misma VPC que la base. Asígnale el rol del paso 3.
   - *Security group* del servidor: 443 desde donde entren los usuarios (o desde el balanceador), 22 solo desde tu IP y desde Bitbucket.
   - *Security group* de la base: permitir 5432 desde el security group del servidor.

## 2. Preparar el servidor (una vez)

```bash
ssh ec2-user@<ip-del-servidor>
bash instalar-servidor.sh          # copiado desde deploy/aws/
cd /opt/opforce
nano .env                          # desde deploy/aws/env.ejemplo: APP_KEY, DB_*, AWS_BUCKET, correo
nano servidor.conf                 # desde deploy/aws/servidor.conf.ejemplo: región y registro de ECR
chmod 600 .env servidor.conf
```

`APP_KEY` debe ser **la misma del `.env` del equipo con el que se exportaron los datos propios** (con ella están cifrados los tokens de Mi correo; si cambia, cada persona vuelve a conectar su Gmail). Detalle en [entrega-aws.md](entrega-aws.md).

## 3. Bitbucket

*Repository settings*:
- **Pipelines → Settings**: activar Pipelines.
- **Repository variables**: `AWS_ACCESS_KEY_ID` y `AWS_SECRET_ACCESS_KEY` (marcadas *Secured*), `AWS_REGION`, `ECR_REGISTRO`, `ECR_REPOSITORIO`, `SERVIDOR`, `SERVIDOR_USUARIO`.
- **SSH keys**: generar una llave y pegar la pública en `/home/ec2-user/.ssh/authorized_keys` del servidor.
- **Deployments → production**: opcional, para pedir aprobación.

## 4. Publicar

```powershell
git push origin aws
```

En Bitbucket → *Pipelines*: el paso **Construir y subir la imagen** corre solo. Cuando termine, el paso **Desplegar en el servidor** se lanza con el botón *Run*. Ese paso:

1. Copia `deploy/aws/docker-compose.yml` y `desplegar.sh` al servidor.
2. Baja la imagen del commit, corre `php artisan migrate --force` y enciende `web`, `queue` y `scheduler`.

Volver a una versión anterior: en el servidor `./desplegar.sh <commit anterior>` (las migraciones no se revierten solas).

## 5. Archivos en S3

`ARCHIVOS_DISCO=s3` manda a S3 los archivos de los módulos que usan `disco_archivos()`: Cartera, Compras (facturas y adjuntos), Control fluvial (fotos de campo), Informes, Infraestructura (actas), Mantenimiento (fotos de OT), Tesorería (cargas) y TIC.

Los módulos más antiguos guardan directo en el disco del servidor y **siguen en el volumen** `/opt/opforce/datos`: fotos de Activos, Agrícola e Inventario (`public/fotos`), documentos de Activos, anotaciones de órdenes, trámites, tiempo fluvial, logos de empresas, firmas y descargas generadas. Ese volumen hay que respaldarlo (paso 6).

**Pasar los archivos que ya existen** (desde el servidor actual, una vez): las rutas en S3 son las mismas que dentro de `storage/app`, así que basta copiar:

```bash
aws s3 sync /ruta/actual/storage/app/ s3://opforce-archivos-siamo/ \
  --exclude "public/*" --exclude "Downloads/*" --exclude "templates/*"
```

y copiar el resto de `storage/` y `public/fotos` a `/opt/opforce/datos/`.

## 6. Respaldos

- **Base**: la actual ya tiene su esquema de respaldos; si es RDS, revisar que tenga *automated backups*.
- **S3**: con *Versioning* activado.
- **Volumen del servidor**: *Data Lifecycle Manager* (EC2 → Lifecycle Manager) con una instantánea diaria del disco, o un `aws s3 sync /opt/opforce/datos s3://<bucket-respaldos>/` en el cron.

## 7. HTTPS

El contenedor sirve HTTPS con un certificado propio. Para el certificado real hay dos caminos:
- **Balanceador (ALB) + certificado de ACM** (recomendado): el ALB recibe `tools.siamoservicios.com` en 443 y reenvía al EC2 por HTTPS:443 (el ALB acepta el certificado propio del contenedor).
- Mantener el proxy que hoy tenga el servidor actual apuntando al puerto `PUERTO_HTTPS`.

## 8. Comprobaciones después de publicar

```bash
cd /opt/opforce
docker compose ps                                   # web «healthy», queue y scheduler «running»
docker compose logs --tail=50 web
docker compose exec web php artisan seguridad:revisar
docker compose exec web php artisan route:list | tail -3
```

Y en el navegador: inicio de sesión, una pantalla por área, subir y abrir un adjunto (Compras o TIC) para probar S3.

## Más adelante: ECS Fargate

La misma imagen sirve. Se crea una *task definition* con tres contenedores (`web`, `queue`, `scheduler`, con `ROL` y el `command` de `deploy/aws/docker-compose.yml`), las variables del `.env` en *Secrets Manager*, y un ALB delante de `web`. Para eso conviene que **todo** lo subido vaya a S3 (pasar a `disco_archivos()` los módulos antiguos de la sección 5), porque Fargate no tiene disco permanente.
