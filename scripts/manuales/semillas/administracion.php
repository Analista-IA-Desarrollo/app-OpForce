<?php

// Administración del sistema · un usuario de ejemplo para mostrar «crear usuario y asignar roles» sin datos de personas reales.
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

$u = User::firstOrNew(['username' => 'manual.mantenimiento']);
$u->fill(['name' => 'CARLOS ANDRÉS RIVAS', 'cedula' => '1000000009', 'email' => 'carlos.rivas@ejemplo.co', 'password' => Hash::make(Str::random(32))]);
$u->password_changed_at = now();
$u->save();
$u->syncRoles(['empleado', 'mantenimiento']);
$empl = DB::table('EMPLEADORES')->where('EMPL_NOMBRECOMERCIAL', 'SIAMO')->value('EMPL_ID');
if ($empl && method_exists($u, 'empleadores')) {
    $u->empleadores()->syncWithoutDetaching([$empl]);
}
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
