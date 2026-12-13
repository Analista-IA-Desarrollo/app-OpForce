<?php

// Dotación e inventario · bodeguero de ejemplo para el manual (manual.bodega, rol «salidas»).
// Un bodeguero ve las entradas de las bodegas cuyas observaciones tienen su cédula; se agrega a PALERMO
// (que ya tiene entradas reales POR CONFIRMAR en la copia). No crea movimientos: usa los datos reales de la copia.
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

$u = User::firstOrNew(['username' => 'manual.bodega']);
$u->fill(['name' => 'LUIS FERNANDO CASTILLO', 'cedula' => '1000000004', 'email' => 'luis.castillo@ejemplo.co']);
if (! $u->exists) {
    $u->password = Hash::make(Str::random(32));
}
$u->password_changed_at = now();
$u->save();
$u->syncRoles(['empleado', 'salidas']);
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

$bodega = DB::table('BODEGAS')->where('BODE_NOMBRE', 'PALERMO')->first();
$cedulas = array_filter(array_map('trim', explode(',', (string) $bodega->BODE_OBSERVACIONES)));
if (! in_array($u->cedula, $cedulas, true)) {
    $cedulas[] = $u->cedula;
    DB::table('BODEGAS')->where('BODE_ID', $bodega->BODE_ID)->update(['BODE_OBSERVACIONES' => implode(',', $cedulas)]);
}
