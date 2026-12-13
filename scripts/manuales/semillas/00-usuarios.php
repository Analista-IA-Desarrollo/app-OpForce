<?php

// Usuarios de ejemplo para las capturas «como empleado» (sin permisos de equipo). Solo en zafora_manuales.
// Las guías los usan con  usuario: 'manual.empleado'  (ver manual.mjs).
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

$u = User::firstOrNew(['username' => 'manual.empleado']);
$u->fill(['name' => 'ANA MARÍA TORRES', 'cedula' => '1000000001', 'email' => 'ana.torres@ejemplo.co', 'password' => Hash::make(Str::random(32))]);
$u->password_changed_at = now();
$u->save();
$u->syncRoles(['empleado']);
$u->givePermissionTo(['compras-solicitar', 'tic-solicitar']);
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
