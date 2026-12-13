<?php

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Local\LocalFilesystemAdapter;

/*
| Funciones globales · Archivos
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

if (! function_exists('img_to_base64')) {
    /**
     * Covertir imagen en base64.
     *
     * @param  string  $pathImg  Ruta del archivo.
     * @return string $dataUri
     */
    function img_to_base64($pathImg)
    {
        //
        $type = pathinfo($pathImg, PATHINFO_EXTENSION);
        $data = file_get_contents($pathImg);
        $dataUri = 'data:image/'.$type.';base64,'.base64_encode($data);

        return $dataUri;
    }
}

if (! function_exists('delete_tree')) {
    /**
     * Borra archivos en el servidor.
     *
     * @param  string  $dir  Ruta del archivo.
     * @return bool $resultado
     */
    function delete_tree($dir)
    {
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            // Primero se borran todos los archivos que se encuentran dentro de la carpeta
            (is_dir("$dir/$file")) ? delTree("$dir/$file") : unlink("$dir/$file");
        }

        // Y luego se borra la carpeta, retornando el valor
        // Un error de nivel E_WARNING será generado si se produce un error.
        return rmdir($dir);
    }
}

if (! function_exists('check_so')) {
    /**
     * Retorna un texto informando el sistema operativo sobre el cual está instalado el proyecto.
     *
     * @return string
     */
    function check_so()
    {
        return strtoupper(substr(PHP_OS, 0, 3));
    }
}

if (! function_exists('file_stream')) {
    /**
     *  Retorna el parametro general que contiene los festivos que existen en el sistema. PAGE_DESCRIPCION = DIAS_FESTIVOS
     *
     * @param  string  $fecha
     * @param  string  $festivos
     * @return string
     */
    function file_stream($pathFile)
    {
        if (File::exists($pathFile)) {
            return response()->file(
                $pathFile,
                [
                    'Content-disposition' => 'filename="'.File::basename($pathFile).'"',
                    'Content-Type' => File::mimeType($pathFile),
                ]
            );
        }
    }
}

if (! function_exists('asset_pdf')) {
    /**
     * Imagen de public/ para PDF (dompdf): la incrusta como data: en lugar de pedirla por URL.
     * Dentro de Docker la URL pública (https://localhost:8443/...) no responde desde el propio
     * servidor, y dompdf fallaba con «Image not found». Si el archivo no existe, devuelve asset().
     */
    function asset_pdf(string $ruta): string
    {
        $archivo = public_path(ltrim($ruta, '/'));
        if (! is_file($archivo)) {
            return asset($ruta);
        }
        $tipos = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'webp' => 'image/webp'];
        $tipo = $tipos[strtolower(pathinfo($archivo, PATHINFO_EXTENSION))] ?? 'application/octet-stream';

        return 'data:'.$tipo.';base64,'.base64_encode(file_get_contents($archivo));
    }
}

if (! function_exists('disco_archivos')) {
    /**
     * Disco donde se guardan los archivos que suben los usuarios (adjuntos, facturas, cargas de Excel, fotos de campo).
     * Se elige con ARCHIVOS_DISCO en el .env: «local» (storage/app del servidor) o «s3» (bucket de AWS).
     */
    function disco_archivos(): Filesystem
    {
        return Storage::disk(config('filesystems.archivos', 'local'));
    }
}

if (! function_exists('archivo_local')) {
    /**
     * Ruta en el disco del servidor de un archivo de disco_archivos(), para librerías que necesitan
     * leerlo directo (PhpSpreadsheet, lectores de PDF). Con S3 lo descarga a una carpeta temporal
     * que se borra al terminar la petición.
     */
    function archivo_local(string $ruta): string
    {
        $disco = disco_archivos();
        if ($disco instanceof FilesystemAdapter && $disco->getAdapter() instanceof LocalFilesystemAdapter) {
            return $disco->path($ruta);
        }

        // Una copia por archivo y proceso: los importadores piden la misma ruta varias veces
        static $copias = [];
        if (isset($copias[$ruta]) && is_file($copias[$ruta])) {
            return $copias[$ruta];
        }
        $temporal = tempnam(sys_get_temp_dir(), 'zaf').'.'.pathinfo($ruta, PATHINFO_EXTENSION);
        file_put_contents($temporal, $disco->readStream($ruta));
        register_shutdown_function(fn () => @unlink($temporal));

        return $copias[$ruta] = $temporal;
    }
}
