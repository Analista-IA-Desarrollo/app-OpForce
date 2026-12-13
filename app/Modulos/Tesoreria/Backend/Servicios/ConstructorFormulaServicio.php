<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use InvalidArgumentException;

/**
 * Lenguaje de fórmulas del constructor de reportes (filas y columnas calculadas).
 *
 * Es un intérprete propio y pequeño: NUNCA se usa eval() ni se pasa la fórmula a SQL o a JS.
 * La fórmula se parte en fichas, se arma un árbol (descenso recursivo) y se evalúa con un
 * «resolvedor» que entrega el valor de cada referencia.
 *
 *   Números        1500   0,25   0.25   10%  (= 0,10)
 *   Referencias    [INGRESOS OPERACIONALES]   [1]   [enero]   [1 > INGRESOS OPERACIONALES] (ruta de grupos)
 *                  [MARGEN BRUTO] (otra fila/columna calculada definida antes)
 *   Palabras       TOTAL (total general de la columna o de la fila)
 *   Operadores     + - * /  ( )   y comparaciones  <  >  <=  >=  =  <>  (dan 1 o 0)
 *   Funciones      ABS(x)  MIN(a; b; …)  MAX(a; b; …)  REDONDEAR(x; n)  SI(cond; si; no)  SUMA(a; b; …)
 *                  (los argumentos se separan con ; o con ,)
 *
 * Ejemplos: MARGEN BRUTO = ([1] + [3]) / [1]     MARGEN NETO = TOTAL / [1]
 *
 * Una división por cero o una referencia sin valor da null (se muestra «—»), no un error.
 */
class ConstructorFormulaServicio
{
    public const MAX_LARGO = 500;

    private const FUNCIONES = ['ABS' => [1, 1], 'MIN' => [1, 50], 'MAX' => [1, 50], 'REDONDEAR' => [1, 2], 'SI' => [3, 3], 'SUMA' => [1, 50]];

    private array $fichas = [];

    private int $pos = 0;

    /** Convierte el texto en árbol. Lanza InvalidArgumentException con un mensaje en español si está mal escrita. */
    public static function analizar(string $formula): array
    {
        $formula = trim($formula);
        if ($formula === '') {
            throw new InvalidArgumentException('La fórmula está vacía.');
        }
        if (mb_strlen($formula) > self::MAX_LARGO) {
            throw new InvalidArgumentException('La fórmula es demasiado larga (máximo '.self::MAX_LARGO.' caracteres).');
        }
        $p = new self;
        $p->fichas = self::fichas($formula);
        $p->pos = 0;
        $arbol = $p->comparacion();
        if ($p->pos < count($p->fichas)) {
            throw new InvalidArgumentException('Sobra «'.$p->fichas[$p->pos][1].'» en la fórmula.');
        }

        return $arbol;
    }

    /** Referencias ([…]) que usa un árbol, en minúsculas y sin espacios sobrantes. */
    public static function referencias(array $arbol): array
    {
        $out = [];
        $walk = function ($n) use (&$walk, &$out) {
            if ($n[0] === 'ref') {
                $out[] = $n[1];
            }
            foreach (['izq', 'der', 'arg'] as $k) {
                if (isset($n[$k])) {
                    $walk($n[$k]);
                }
            }
            foreach ($n['args'] ?? [] as $a) {
                $walk($a);
            }
        };
        $walk($arbol);

        return array_values(array_unique($out));
    }

    /**
     * Evalúa el árbol. $resolver(string $referencia): ?float recibe la referencia normalizada
     * (minúsculas) o la palabra 'total'.
     */
    public static function evaluar(array $n, callable $resolver): ?float
    {
        switch ($n[0]) {
            case 'num':
                return $n[1];
            case 'ref':
                $v = $resolver($n[1]);

                return $v === null ? null : (float) $v;
            case 'total':
                $v = $resolver('total');

                return $v === null ? null : (float) $v;
            case 'neg':
                $v = self::evaluar($n['arg'], $resolver);

                return $v === null ? null : -$v;
            case 'op':
                $a = self::evaluar($n['izq'], $resolver);
                $b = self::evaluar($n['der'], $resolver);
                if ($a === null || $b === null) {
                    return null;
                }

                return match ($n[1]) {
                    '+' => $a + $b,
                    '-' => $a - $b,
                    '*' => $a * $b,
                    '/' => abs($b) < 1e-12 ? null : $a / $b,
                    '<' => (float) ($a < $b),
                    '>' => (float) ($a > $b),
                    '<=' => (float) ($a <= $b),
                    '>=' => (float) ($a >= $b),
                    '=' => (float) (abs($a - $b) < 1e-9),
                    '<>' => (float) (abs($a - $b) >= 1e-9),
                };
            case 'fn':
                return self::funcion($n[1], $n['args'], $resolver);
        }

        return null;
    }

    /** Analiza y evalúa en un paso (para pruebas). */
    public static function calcular(string $formula, array $valores): ?float
    {
        $valores = array_change_key_case($valores, CASE_LOWER);

        return self::evaluar(self::analizar($formula), fn ($r) => $valores[$r] ?? null);
    }

    public static function normalizarReferencia(string $r): string
    {
        $r = preg_replace('/\s*>\s*/u', ' > ', trim(str_replace("\u{00A0}", ' ', $r)));

        return mb_strtolower(preg_replace('/\s+/u', ' ', $r));
    }

    /* ───────────── Fichas ───────────── */

    private static function fichas(string $s): array
    {
        $out = [];
        $i = 0;
        $n = strlen($s);
        while ($i < $n) {
            $c = $s[$i];
            if (ctype_space($c)) {
                $i++;

                continue;
            }
            if ($c === '[') {
                $fin = strpos($s, ']', $i + 1);
                if ($fin === false) {
                    throw new InvalidArgumentException('Falta cerrar el corchete «]» de una referencia.');
                }
                $ref = substr($s, $i + 1, $fin - $i - 1);
                if (trim($ref) === '') {
                    throw new InvalidArgumentException('Hay una referencia vacía «[]».');
                }
                $out[] = ['ref', self::normalizarReferencia($ref)];
                $i = $fin + 1;

                continue;
            }
            if (ctype_digit($c) || (($c === '.' || $c === ',') && $i + 1 < $n && ctype_digit($s[$i + 1]))) {
                $j = $i;
                // Un punto o coma solo es decimal si le sigue un dígito: «MIN(1, 2)» son dos argumentos.
                while ($j < $n && (ctype_digit($s[$j]) || (($s[$j] === '.' || $s[$j] === ',') && $j + 1 < $n && ctype_digit($s[$j + 1])))) {
                    $j++;
                }
                $txt = substr($s, $i, $j - $i);
                // Coma o punto como decimal; si hay ambos, el último es el decimal.
                $ultimo = max(strrpos($txt, ','), strrpos($txt, '.'));
                $num = $ultimo === false ? $txt : str_replace(['.', ','], '', substr($txt, 0, $ultimo)).'.'.substr($txt, $ultimo + 1);
                if (! is_numeric($num)) {
                    throw new InvalidArgumentException('«'.$txt.'» no es un número válido.');
                }
                $v = (float) $num;
                if ($j < $n && $s[$j] === '%') {
                    $v /= 100;
                    $j++;
                }
                $out[] = ['num', $v];
                $i = $j;

                continue;
            }
            if (ctype_alpha($c) || $c === '_') {
                $j = $i;
                while ($j < $n && (ctype_alnum($s[$j]) || $s[$j] === '_')) {
                    $j++;
                }
                $out[] = ['id', strtoupper(substr($s, $i, $j - $i))];
                $i = $j;

                continue;
            }
            $dos = substr($s, $i, 2);
            if (in_array($dos, ['<=', '>=', '<>'], true)) {
                $out[] = ['op', $dos];
                $i += 2;

                continue;
            }
            if (str_contains('+-*/()<>=;,', $c)) {
                $out[] = [in_array($c, ['(', ')', ';', ','], true) ? $c : 'op', $c];
                $i++;

                continue;
            }
            throw new InvalidArgumentException('No entiendo el carácter «'.mb_substr(substr($s, $i), 0, 1).'». Escriba los nombres de grupo entre corchetes: [Nombre].');
        }

        return $out;
    }

    /* ───────────── Gramática (descenso recursivo) ───────────── */

    private function mirar(): ?array
    {
        return $this->fichas[$this->pos] ?? null;
    }

    private function es(string $tipo, ?string $valor = null): bool
    {
        $f = $this->mirar();

        return $f && $f[0] === $tipo && ($valor === null || $f[1] === $valor);
    }

    private function comparacion(): array
    {
        $izq = $this->suma();
        while ($this->es('op') && in_array($this->mirar()[1], ['<', '>', '<=', '>=', '=', '<>'], true)) {
            $op = $this->fichas[$this->pos++][1];
            $izq = ['op', $op, 'izq' => $izq, 'der' => $this->suma()];
        }

        return $izq;
    }

    private function suma(): array
    {
        $izq = $this->producto();
        while ($this->es('op', '+') || $this->es('op', '-')) {
            $op = $this->fichas[$this->pos++][1];
            $izq = ['op', $op, 'izq' => $izq, 'der' => $this->producto()];
        }

        return $izq;
    }

    private function producto(): array
    {
        $izq = $this->unario();
        while ($this->es('op', '*') || $this->es('op', '/')) {
            $op = $this->fichas[$this->pos++][1];
            $izq = ['op', $op, 'izq' => $izq, 'der' => $this->unario()];
        }

        return $izq;
    }

    private function unario(): array
    {
        if ($this->es('op', '-')) {
            $this->pos++;

            return ['neg', 'arg' => $this->unario()];
        }
        if ($this->es('op', '+')) {
            $this->pos++;

            return $this->unario();
        }

        return $this->primario();
    }

    private function primario(): array
    {
        $f = $this->mirar();
        if (! $f) {
            throw new InvalidArgumentException('La fórmula termina antes de tiempo: falta un número, una referencia o «)».');
        }
        if ($f[0] === 'num') {
            $this->pos++;

            return ['num', $f[1]];
        }
        if ($f[0] === 'ref') {
            $this->pos++;

            return ['ref', $f[1]];
        }
        if ($f[0] === '(') {
            $this->pos++;
            $e = $this->comparacion();
            $this->esperar(')');

            return $e;
        }
        if ($f[0] === 'id') {
            $this->pos++;
            if ($f[1] === 'TOTAL') {
                return ['total'];
            }
            if (! isset(self::FUNCIONES[$f[1]])) {
                throw new InvalidArgumentException('«'.$f[1].'» no es una función conocida. Use ABS, MIN, MAX, SUMA, REDONDEAR, SI o la palabra TOTAL; los nombres de grupo van entre corchetes.');
            }
            $this->esperar('(');
            $args = [];
            if (! $this->es(')')) {
                $args[] = $this->comparacion();
                while ($this->es(';') || $this->es(',')) {
                    $this->pos++;
                    $args[] = $this->comparacion();
                }
            }
            $this->esperar(')');
            [$min, $max] = self::FUNCIONES[$f[1]];
            if (count($args) < $min || count($args) > $max) {
                throw new InvalidArgumentException($f[1].' recibe '.($min === $max ? $min : "de $min a $max").' argumento(s).');
            }

            return ['fn', $f[1], 'args' => $args];
        }
        throw new InvalidArgumentException('No esperaba «'.$f[1].'» en esa posición.');
    }

    private function esperar(string $tipo): void
    {
        if (! $this->es($tipo)) {
            throw new InvalidArgumentException('Falta «'.$tipo.'» en la fórmula.');
        }
        $this->pos++;
    }

    private static function funcion(string $nombre, array $args, callable $resolver): ?float
    {
        if ($nombre === 'SI') {
            $c = self::evaluar($args[0], $resolver);
            if ($c === null) {
                return null;
            }

            return self::evaluar($c != 0 ? $args[1] : $args[2], $resolver);
        }
        $v = array_map(fn ($a) => self::evaluar($a, $resolver), $args);
        if ($nombre === 'SUMA') {
            return array_sum(array_map(fn ($x) => $x ?? 0, $v));
        }
        if (in_array(null, $v, true)) {
            return null;
        }

        return match ($nombre) {
            'ABS' => abs($v[0]),
            'MIN' => min($v),
            'MAX' => max($v),
            'REDONDEAR' => round($v[0], (int) ($v[1] ?? 0)),
        };
    }
}
