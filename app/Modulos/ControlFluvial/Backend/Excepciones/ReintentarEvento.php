<?php

namespace App\Modulos\ControlFluvial\Backend\Excepciones;

/**
 * El evento llegó antes que aquello de lo que depende (p. ej. una parada antes que su viaje).
 * No se guarda nada (la transacción se deshace) y el celular lo reintenta más tarde: nunca se pierde.
 */
class ReintentarEvento extends \RuntimeException {}
