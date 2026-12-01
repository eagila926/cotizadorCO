<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateMedicoRequest extends StoreMedicoRequest
{
    public function authorize(): bool
    {
        $medico = $this->route('medico');

        return $medico
            && $this->user()?->can('update', $medico);
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // La cédula es la clave primaria y no se modifica.
        $this->merge([
            'cedula' => $this->route('medico')->cedula,
        ]);
    }

    public function rules(): array
    {
        $rules = parent::rules();

        $medico = $this->route('medico');

        $rules['cedula'] = [
            'required',
            'string',
            'max:20',
        ];

        $rules['correo'] = [
            'nullable',
            'email',
            'max:150',
        ];

        // Validar cambios de correo sin afectar registros existentes.
        if (
            mb_strtolower((string) $this->correo)
            !== mb_strtolower((string) $medico->correo)
        ) {
            $rules['correo'][] = Rule::unique(
                'medicos',
                'correo'
            )->ignore($medico->cedula, 'cedula');

            $rules['correo'][] = Rule::unique(
                'usuarios',
                'correo'
            );

            $rules['correo'][] = function (
                $attribute,
                $value,
                $fail
            ) use ($medico) {
                if ($medico->cuentaMedico()->exists()) {
                    $fail(
                        'Este médico tiene una cuenta de acceso. '
                        . 'El cambio de correo debe gestionarse '
                        . 'desde la administración de usuarios.'
                    );
                }
            };
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $medico = $this->route('medico');

            if (
                mb_strtolower((string) $this->correo)
                !== mb_strtolower((string) $medico->correo)
                && $medico->cuentaMedico()->exists()
            ) {
                $validator->errors()->add(
                    'correo',
                    'No se puede cambiar el correo de un médico '
                    . 'con una cuenta de acceso vinculada.'
                );
            }
        });
    }
}