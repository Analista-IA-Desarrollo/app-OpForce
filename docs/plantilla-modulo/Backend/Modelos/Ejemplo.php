<?php

namespace App\Modulos\{Modulo}\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/** Modelos en singular. La tabla lleva el prefijo del módulo. */
class Ejemplo extends Model
{
    protected $table = 'XXX_EJEMPLOS';

    protected $fillable = ['nombre'];
}
