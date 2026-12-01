<?php

namespace App\Http\Requests;

use App\Models\Medico;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Medico::class)
            ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cedula' => trim((string) $this->cedula),
            'full_name' => mb_strtoupper(
                trim((string) $this->full_name)
            ),
            'correo' => $this->filled('correo')
                ? mb_strtolower(trim($this->correo))
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'cedula' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9_-]+$/D',
                'unique:medicos,cedula',
            ],

            'full_name' => [
                'required',
                'string',
                'max:150',
            ],

            'centro_medico' => [
                'nullable',
                'string',
                'max:150',
            ],

            'correo' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('medicos', 'correo'),
                Rule::unique('usuarios', 'correo'),
            ],

            'direccion' => [
                'nullable',
                'string',
                'max:255',
            ],

            'telefono' => [
                'nullable',
                'string',
                'max:50',
            ],

            'user_id' => [
                Rule::excludeIf(
                    !$this->user()->isAdmin()
                ),
                'required',
                'integer',
                Rule::exists('usuarios', 'id_user')
                    ->where('rol', User::ROLE_VISITADOR)
                    ->where('estado', 1),
            ],

            'firma_imagen' => [
                'nullable',
                'file',
                'image',
                'mimes:png,jpg,jpeg',
                'max:2048',
                'dimensions:max_width=2400,max_height=2400',
            ],

            'firma_autorizacion' => [
                Rule::excludeIf(
                    !$this->hasFile('firma_imagen')
                ),
                'required',
                'accepted',
            ],

            'firma_autorizacion_referencia' => [
                Rule::excludeIf(
                    !$this->hasFile('firma_imagen')
                ),
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cedula.required' =>
                'La identificación del médico es obligatoria.',

            'cedula.unique' =>
                'Ya existe un médico con esta identificación.',

            'cedula.regex' =>
                'La identificación contiene caracteres inválidos.',

            'full_name.required' =>
                'Ingresa los nombres y apellidos del médico.',

            'correo.email' =>
                'Ingresa un correo electrónico válido.',

            'correo.unique' =>
                'El correo ya está registrado en el sistema.',

            'user_id.required' =>
                'Selecciona un visitador responsable.',

            'user_id.exists' =>
                'El visitador seleccionado no está disponible.',

            'firma_imagen.image' =>
                'El archivo debe ser una imagen válida.',

            'firma_imagen.mimes' =>
                'La firma debe estar en formato PNG o JPG.',

            'firma_imagen.max' =>
                'La imagen no puede superar los 2 MB.',

            'firma_autorizacion.accepted' =>
                'Debes confirmar la autorización del médico.',

            'firma_autorizacion_referencia.required_with' =>
                'Registra la referencia de la autorización.',
        ];
    }
}