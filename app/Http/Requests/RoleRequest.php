<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => [
                'required',
                'string',
                'regex:/\S/',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'api')
                    ->ignore($role),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'api'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del rol es obligatorio.',
            'name.regex' => 'El nombre del rol no puede contener solo espacios.',
            'name.unique' => 'Ya existe un rol con ese nombre.',
            'permissions.present' => 'Envía la lista de permisos del rol.',
            'permissions.array' => 'El formato de los permisos no es válido.',
            'permissions.*.exists' => 'Uno o más permisos seleccionados no existen.',
            'permissions.*.distinct' => 'No se puede seleccionar un permiso más de una vez.',
        ];
    }
}
