<?php

namespace App\Http\Controllers\Concerns;

use Auth;

/**
 * Botones de las tablas (ver, editar, eliminar, restaurar) según los permisos del usuario.
 * Lo usa App\Http\Controllers\Controller (base de los controladores CRUD).
 */
trait BotonesDeAcciones
{
    protected function button($model, $route, $title, $class, $icon, $routeParams = [], $params = [])
    {
        // Construir la URL
        if ($route === '#') {
            $url = $route;
        } else {
            array_push($routeParams, (string) $model->getKey());
            $url = route((\Route::has($route) ? $route : $this->route.'.'.$route), $routeParams);
        }

        // Construir los atributos
        $attributes = [
            'name' => $route,
            'class' => 'btn btn-xs btn-'.$class,
            'title' => $title,
            'data-tooltip' => 'tooltip',
            'data-container' => 'body',
        ] + $params;

        // Convertir atributos a string
        $attributeString = '';
        foreach ($attributes as $key => $value) {
            $attributeString .= " {$key}=\"{$value}\"";
        }

        // Retornar el string HTML
        return "<a href=\"{$url}\"{$attributeString}><i class=\"{$icon} fa-fw\" aria-hidden=\"true\"></i></a>";
    }

    protected function buttonShow($model, $routeParams = [], $params = [])
    {
        if (Auth::user()->can([$this->nameClass.'-index']) || in_array('show', $this->enableButtons)) {
            $route = 'show';
            if ($params['modal'] ?? false) {
                $params += [
                    'data-toggle' => 'modal',
                    'data-target' => '#pregModalAction',
                    'data-form' => 'show',
                    'data-size' => 'lg',
                    'data-action' => route($this->route.'.show', $model->getKey()),
                ];
                $route = '#';
                unset($params['modal']);
            }

            return $this->button($model, $route, 'Ver', 'default', 'fas fa-eye fa-fw', $routeParams, $params);
        }

        return '';
    }

    protected function buttonEdit($model, $routeParams = [])
    {
        if (Auth::user()->can([$this->nameClass.'-edit']) || in_array('edit', $this->enableButtons)) {
            return $this->button($model, 'edit', 'Editar', 'info', 'fas fa-edit fa-fw', $routeParams);
        }

        return '';
    }

    protected function buttonRestore($model, $modelDescrip)
    {
        if (Auth::user()->can(['app-trash']) || in_array('restore', $this->enableButtons)) {
            $attributes = [
                'name' => 'restore',
                'class' => 'btn btn-xs btn-warning btn-restore',
                'data-toggle' => 'modal',
                'data-class' => 'warning',
                'data-id' => $model->getKey(),
                'data-model' => str_upperspace(class_basename($model)),
                'data-descripcion' => $model->$modelDescrip,
                'data-method' => 'PUT',
                'data-action' => route($this->route.'.restore', [$model->getKey()]),
                'data-target' => '#pregModalAction',
                'data-tooltip' => 'tooltip',
                'data-container' => 'body',
                'data-title' => 'Restaurar',
            ];

            $attributeString = '';
            foreach ($attributes as $key => $value) {
                $attributeString .= " {$key}=\"{$value}\"";
            }

            return "<button type=\"button\"{$attributeString}><i class=\"fas fa-undo-alt fa-fw\" aria-hidden=\"true\"></i></button>";
        }

        return '';
    }

    protected function buttonDelete($model, $modelDescrip = null, $softDelete = true, $id = null, $routeParams = [])
    {
        if (! isset($id)) {
            $id = $model->getKey();
        }

        if ((Auth::user()->can([$this->nameClass.'-delete']) && $softDelete == true)
            || (Auth::user()->can(['app-trash']) && $softDelete == false)
            || in_array('delete', $this->enableButtons)
        ) {
            array_push($routeParams, (string) $id);

            $attributes = [
                'name' => 'delete',
                'class' => 'btn btn-xs btn-danger btn-delete',
                'data-toggle' => 'modal',
                'data-class' => 'danger',
                'data-id' => $id,
                'data-model' => str_upperspace(class_basename($model)),
                'data-descripcion' => $model->$modelDescrip,
                'data-method' => 'DELETE',
                'data-action' => route($this->route.($softDelete ? '.destroy' : '.forceDelete'), $routeParams),
                'data-target' => '#pregModalAction',
                'data-tooltip' => 'tooltip',
                'data-container' => 'body',
                'data-title' => 'Borrar',
            ];

            $attributeString = '';
            foreach ($attributes as $key => $value) {
                $attributeString .= " {$key}=\"{$value}\"";
            }

            return "<button type=\"button\"{$attributeString}><i class=\"far fa-trash-can fa-fw\" aria-hidden=\"true\"></i></button>";
        }

        return '';
    }
}
