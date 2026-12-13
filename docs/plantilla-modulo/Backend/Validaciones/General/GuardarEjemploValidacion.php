<?php

namespace App\Modulos\{Modulo}\Backend\Validaciones\General;

use Illuminate\Foundation\Http\FormRequest;

class GuardarEjemploValidacion extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('{modulo}-ver') ?? false;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
        ];
    }
}
