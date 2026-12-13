<?php

namespace App\Nucleo\Backend\Controladores\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Gerencia;
use Illuminate\Auth\Events\Registered;
use Yajra\DataTables\Facades\DataTables;

class UserControlador extends Controller
{
    protected $route = 'auth.usuarios';

    protected $vista = 'nucleo::seguridad.usuarios';

    protected $class = User::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $query = User::select([
            'id',
            'name',
            'username',
            'cedula', 'email',
            'USER_CREADOPOR', 'USER_FECHACREADO',
            'USER_MODIFICADOPOR', 'USER_FECHAMODIFICADO', 'email_verified_at',
        ])
            ->withCount('roles');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) {
                return parent::buttonEdit($row).
                        $this->buttonResetPass($row).
                        parent::buttonDelete($row, 'name', true);
            }, false)
            ->addColumn('email', function ($row) {
                $isValidated = $row->hasVerifiedEmail();
                $icon = $isValidated ? 'circle-check' : 'circle-xmark';
                $color = $isValidated ? 'success' : 'danger';
                $msg = $isValidated ? 'Ok' : 'No verificado';

                return
                    '<span class="text-nowrap">'
                    .($isValidated
                        ? '<i class="far fa-'.$icon.' text-'.$color.' fa-fw" aria-hidden="true" data-tooltip="tooltip" data-container="body" title="'.$msg.'"></i> '
                        : $this->buttonVerifyEmail($row).' ')
                    // Auditoría 2026-12: la columna es HTML crudo; el correo se escapa.
                    .e($row->email)
                    .'</span>';
            }, false)
            ->filterColumn('email', function ($query, $keyword) {
                $sql = 'LOWER(email) like LOWER(?)';
                $query->whereRaw($sql, ["%{$keyword}%"]);
            })
            ->rawColumns(['email', 'action'])
            ->make(true);
    }

    /**
     * Botón para mostrar formulario de cambio de contraseña.
     *
     * @param  mixed  $model  El modelo del usuario.
     * @return string HTML del botón.
     */
    private function buttonResetPass($model)
    {
        if (\Auth::guard('web')->user()->can([$this->nameClass.'-passReset'])) {
            $url = route('password.reset', ['token' => 'token', 'id' => $model->id]);
            $attributes = [
                'class' => 'btn btn-xs btn-warning',
                'title' => 'Cambiar Contraseña',
                'data-tooltip' => 'tooltip',
            ];

            $attributeString = '';
            foreach ($attributes as $key => $value) {
                $attributeString .= " {$key}=\"{$value}\"";
            }

            return "<a href=\"{$url}\"{$attributeString}><i class=\"fas fa-key fa-fw\" aria-hidden=\"true\"></i></a>";
        }

        return '';
    }

    /**
     * Botón para reenviar correo de verificación.
     *
     * @param  mixed  $model  El modelo del usuario.
     * @return string HTML del botón.
     */
    private function buttonVerifyEmail($model)
    {
        if (! $model->hasVerifiedEmail()) {
            $attributes = [
                'name' => 'emailVerify',
                'class' => 'btn btn-xs btn-default btn-verify',
                'data-toggle' => 'modal',
                'data-class' => 'primary',
                'data-id' => $model->getKey(),
                'data-model' => '',
                'data-descripcion' => $model->email,
                'data-method' => 'POST',
                'data-action' => route('verification.send', ['user' => $model->getKey()]),
                'data-target' => '#pregModalAction',
                'data-tooltip' => 'tooltip',
                'data-container' => 'body',
                'data-title' => 'Enviar correo de verificación a',
            ];

            $attributeString = '';
            foreach ($attributes as $key => $value) {
                // Auditoría 2026-12: data-descripcion lleva el correo del usuario.
                $attributeString .= " {$key}=\"".e($value).'"';
            }

            return "<button type=\"button\"{$attributeString}><i class=\"fas fa-envelope-circle-check fa-fw\" aria-hidden=\"true\"></i></button>";
        }

        return '';
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrRoles = model_to_array(Role::class, 'display_name');
        $arrEmpleadores = model_to_array(Empleador::class, 'EMPL_NOMBRECOMERCIAL');
        $arrGerencias = model_to_array(Gerencia::class, 'GERE_DESCRIPCION');

        return compact('arrRoles', 'arrEmpleadores', 'arrGerencias') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $usuario = User::findOrFail($id);
        abort_unless(self::puedeGestionar($usuario), 403, 'Solo un owner (o un admin, para usuarios admin) puede modificar este usuario.');

        return view($this->vista('edit'), compact('usuario') + $this->getArrays());
    }

    /**
     * Tareas adicionales antes de crear o modificar el usuario.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        // Cambio de correo requiere volver a verificar
        if ($model->isDirty('email')) {
            $model->email_verified_at = null;
        }

        $this->protegerRoles($model);

        return $model;
    }

    /**
     * Auditoría 2026-12: roles privilegiados y quién puede asignarlos, quitarlos o tocar a quien los tiene.
     * «owner» lo vuelve omnipotente Gate::before (AuthServiceProvider).
     */
    public const ROLES_PROTEGIDOS = ['owner' => ['owner'], 'admin' => ['owner', 'admin']];

    /**
     * Auditoría 2026-12: ¿el usuario en sesión puede modificar/borrar/cambiar la clave de $objetivo?
     * A un owner solo lo gestiona otro owner; a un admin, un owner o un admin.
     */
    public static function puedeGestionar(User $objetivo): bool
    {
        $actor = auth()->user();
        foreach (self::ROLES_PROTEGIDOS as $rol => $quienes) {
            if ($objetivo->hasRole($rol) && ! ($actor && $actor->hasAnyRole($quienes))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Auditoría 2026-12: antes de guardar (el trait vuelve a sincronizar 'roles' después), valida el cambio de roles:
     * solo un owner asigna/quita «owner»; solo owner/admin asignan/quitan «admin»; nunca se deja el sistema sin owner.
     */
    private function protegerRoles(User $model): void
    {
        $actor = auth()->user();
        $antes = $model->exists ? $model->roles()->pluck('name')->all() : [];
        $ids = array_filter((array) request()->input('roles', []), 'is_numeric');
        $despues = Role::whereIn('id', $ids)->pluck('name')->all();

        abort_if($model->exists && ! self::puedeGestionar($model), 403, 'Solo un owner (o un admin, para usuarios admin) puede modificar este usuario.');

        $cambian = array_merge(array_diff($antes, $despues), array_diff($despues, $antes));
        foreach (self::ROLES_PROTEGIDOS as $rol => $quienes) {
            if (in_array($rol, $cambian, true) && ! ($actor && $actor->hasAnyRole($quienes))) {
                abort(403, 'Solo '.($rol === 'owner' ? 'un owner' : 'un owner o un admin').' puede asignar o quitar el rol «'.$rol.'».');
            }
        }

        if (in_array('owner', $antes, true) && ! in_array('owner', $despues, true) && $this->esUltimoOwner($model)) {
            abort(422, 'No se puede quitar el rol «owner» al último owner del sistema.');
        }
    }

    private function esUltimoOwner(User $model): bool
    {
        return ! User::whereKeyNot($model->getKey())->whereHas('roles', fn ($q) => $q->where('name', 'owner'))->exists();
    }

    /**
     * Auditoría 2026-12: borrar un owner/admin exige el mismo nivel, y nunca se borra el último owner.
     */
    protected function preDestroy($model)
    {
        abort_unless(self::puedeGestionar($model), 403, 'Solo un owner (o un admin, para usuarios admin) puede borrar este usuario.');
        abort_if($model->hasRole('owner') && $this->esUltimoOwner($model), 422, 'No se puede borrar el último owner del sistema.');

        return $model;
    }

    /**
     * Tareas adicionales después de crear o modificar el usuario.
     *
     * @param  Model  $model
     * @return Model $model
     */
    /*  protected function afterSave($user, $data)
      {
          // Relación de roles
          $roles = request()->get('roles');
          $user->roles()->sync($roles);

          // Confirmación de correo
          if ($user->wasRecentlyCreated || $user->wasChanged('email')) {
              event(new Registered($user));
          }

          return $user;
      }*/
    protected function afterSave($user, $data)
    {
        // Relación de roles
        $roles = request()->get('roles');
        $user->roles()->sync($roles);

        // Crear Tercero automáticamente para usuarios con rol empleado
        if ($user->hasRole('empleado') && ! $user->tercero()->exists()) {
            Tercero::create([
                'TERC_IDENTIFICACION' => $user->cedula,
                'TERC_NOMBRE' => $user->name,
                'TERC_ACTIVO' => true,
                'CARG_ID' => null,
                'JEFE_ID' => null,
                'UNNE_ID' => 1,
                'TERC_CODIGOEXTERNO' => null,
                'email' => $user->email,
            ]);
        }

        // Confirmación de correo
        if ($user->wasRecentlyCreated || $user->wasChanged('email')) {
            event(new Registered($user));
        }

        return $user;
    }
}
