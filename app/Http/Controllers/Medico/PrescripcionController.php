<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Models\PacienteMedico;
use App\Models\PrescripcionMedica;
use App\Services\CalculadoraCapsulasService;
use App\Services\FormulaInstitucionalService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrescripcionController extends Controller
{
    private const SESSION_FORMULA =
        'medico.formula_borrador';

    private const SESSION_TRATAMIENTO =
        'medico.tratamiento';

    private const SESSION_OPERACION =
        'medico.prescripcion_operacion';

    private function obtenerMedico(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->isMedico()
            && $user->isActivo(),
            403
        );

        $perfiles = $user->perfilMedico()
            ->limit(2)
            ->get();

        abort_unless(
            $perfiles->count() === 1,
            403,
            'Perfil médico no disponible.'
        );

        return $perfiles->first();
    }

    private function obtenerDatos(
        Request $request,
        $medico
    ): ?array {

        $borrador = $request->session()->get(
            self::SESSION_FORMULA
        );

        $tratamiento = $request->session()->get(
            self::SESSION_TRATAMIENTO
        );

        if (
            !is_array($borrador)
            || !is_array($tratamiento)
            || empty($borrador['items'])
        ) {
            return null;
        }

        foreach ([$borrador, $tratamiento] as $datos) {

            abort_unless(

                (string) ($datos['user_id'] ?? '')
                    === (string) $request->user()->id_user

                &&

                (string) ($datos['cedula_medico'] ?? '')
                    === (string) $medico->cedula,

                403
            );
        }

        $hash = hash(
            'sha256',
            serialize($borrador)
        );

        if (
            !hash_equals(
                (string) (
                    $tratamiento['borrador_hash'] ?? ''
                ),
                $hash
            )
        ) {
            return null;
        }

        return [
            'borrador' => $borrador,
            'tratamiento' => $tratamiento,
        ];
    }

    public function crear(Request $request)
    {
        $medico = $this->obtenerMedico($request);

        $datos = $this->obtenerDatos(
            $request,
            $medico
        );

        if (!$datos) {

            return redirect()
                ->route('medico.formulas.posologia')
                ->with(
                    'error',
                    'Primero debe guardar el tratamiento.'
                );
        }

        $borrador = $datos['borrador'];

        $tratamiento = $datos['tratamiento'];

        $hash = hash(
            'sha256',
            serialize($datos)
        );

        $operacion = $request->session()->get(
            self::SESSION_OPERACION
        );

        if (
            !is_array($operacion)
            || ($operacion['hash'] ?? null) !== $hash
        ) {

            $operacion = [
                'uuid' => (string) Str::uuid(),
                'hash' => $hash,
            ];

            $request->session()->put(
                self::SESSION_OPERACION,
                $operacion
            );
        }

        return response()

            ->view('medico.prescripciones.crear', [

                'medico' => $medico,

                'uuid' => $operacion['uuid'],

                'nombreFormula' =>
                    $borrador['nombre'],

                'codigoOriginal' =>
                    $borrador['codigo_original'] ?? null,

                'capsulasDiarias' =>
                    $tratamiento['capsulas_diarias'],

                'totalCapsulas' =>
                    $tratamiento['total_capsulas'],

                'posologia' =>
                    $tratamiento['posologia'],

                'indicaciones' =>
                    $tratamiento['indicaciones'] ?? '',

            ])

            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }

    public function guardar(Request $request)
    {
        $medico = $this->obtenerMedico($request);

        $userId = (int) $request->user()->id_user;

        $data = $request->validate([

            'uuid' => [
                'required',
                'uuid',
            ],

            'ciudad_prescripcion' => [
                'required',
                'string',
                'max:100',
            ],

            'tipo_identificacion' => [
                'required',
                'in:CC,CE,TI,RC,PA',
            ],

            'identificacion' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9-]+$/',
            ],

            'nombres' => [
                'required',
                'string',
                'max:100',
            ],

            'apellidos' => [
                'required',
                'string',
                'max:100',
            ],

            'fecha_nacimiento' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'
                    . Carbon::today(
                        'America/Bogota'
                    )->toDateString(),
            ],

            'direccion' => [
                'required',
                'string',
                'max:255',
            ],

            'telefono' => [
                'required',
                'string',
                'max:30',
                'regex:/^\+?[0-9\s()-]{7,29}$/',
            ],

            'consentimiento' => [
                'accepted',
            ],

            'consentimiento_referencia' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        /*
         * Evitar duplicar una prescripción.
         */

        $existente = PrescripcionMedica::query()

            ->where('uuid', $data['uuid'])

            ->where('user_id', $userId)

            ->where(
                'cedula_medico',
                $medico->cedula
            )

            ->first();

        if ($existente) {

            return $this->respuesta(
                $existente,
                'La prescripción ya se encuentra registrada.'
            );
        }

        $datos = $this->obtenerDatos(
            $request,
            $medico
        );

        abort_unless(
            $datos,
            409,
            'El tratamiento ya no está disponible.'
        );

        $operacion = $request->session()->get(
            self::SESSION_OPERACION
        );

        abort_unless(

            is_array($operacion)

            &&

            ($operacion['uuid'] ?? null)
                === $data['uuid']

            &&

            hash_equals(
                (string) ($operacion['hash'] ?? ''),
                hash('sha256', serialize($datos))
            ),

            409,

            'La composición ha cambiado.'
        );

        $borrador = $datos['borrador'];

        $tratamiento = $datos['tratamiento'];

        /*
         * Utilizar el resultado obtenido previamente
         * en backend.
         *
         * No volver a calcular durante el registro
         * de datos del paciente.
         */

        $resultado = $tratamiento['calculo_interno'];

        $fechaNacimiento = Carbon::createFromFormat(
            '!Y-m-d',
            $data['fecha_nacimiento'],
            'America/Bogota'
        );

        $edad = (int) $fechaNacimiento->diffInYears(
            Carbon::today('America/Bogota')
        );

        $datosPaciente = [

            'tipo_identificacion' =>
                $data['tipo_identificacion'],

            'identificacion' => mb_strtoupper(
                trim($data['identificacion'])
            ),

            'nombres' => mb_strtoupper(
                trim($data['nombres'])
            ),

            'apellidos' => mb_strtoupper(
                trim($data['apellidos'])
            ),

            'fecha_nacimiento' =>
                $fechaNacimiento->format('Y-m-d'),

            'edad' => $edad,

            'direccion' =>
                trim($data['direccion']),

            'telefono' =>
                trim($data['telefono']),
        ];

        $prescripcion = DB::transaction(function () use (
            $userId,
            $medico,
            $data,
            $datosPaciente,
            $borrador,
            $tratamiento,
            $resultado
        ) {

            DB::table('usuarios')

                ->where('id_user', $userId)

                ->lockForUpdate()

                ->first();

            $existente = PrescripcionMedica::query()

                ->where('uuid', $data['uuid'])

                ->where('user_id', $userId)

                ->where(
                    'cedula_medico',
                    $medico->cedula
                )

                ->first();

            if ($existente) {
                return $existente;
            }

            $paciente = PacienteMedico::updateOrCreate(

                [
                    'user_id' => $userId,

                    'tipo_identificacion' =>
                        $datosPaciente['tipo_identificacion'],

                    'identificacion' =>
                        $datosPaciente['identificacion'],
                ],

                [
                    'nombres' =>
                        $datosPaciente['nombres'],

                    'apellidos' =>
                        $datosPaciente['apellidos'],

                    'fecha_nacimiento' =>
                        $datosPaciente['fecha_nacimiento'],

                    'direccion' =>
                        $datosPaciente['direccion'],

                    'telefono' =>
                        $datosPaciente['telefono'],
                ]
            );

            return PrescripcionMedica::create([

                'uuid' => $data['uuid'],

                'user_id' => $userId,

                'paciente_id' => $paciente->id,

                'cedula_medico' => $medico->cedula,

                'nombre_medico' => $medico->full_name,

                'ciudad_prescripcion' =>
                    mb_strtoupper(
                        trim($data['ciudad_prescripcion'])
                    ),

                'formula_origen_id' =>
                    $borrador['formula_original_id'] ?? null,

                'formula_id' => null,

                'codigo_formula' => null,

                'nombre_formula' =>
                    $borrador['nombre'],

                'datos_paciente' =>
                    $datosPaciente,

                'composicion' =>
                    $borrador['items'],

                'calculo_interno' =>
                    $resultado,

                'dias_tratamiento' => 30,

                'capsulas_diarias' =>
                    $tratamiento['capsulas_diarias'],

                'total_capsulas' =>
                    $tratamiento['total_capsulas'],

                'posologia' =>
                    $tratamiento['posologia'],

                'indicaciones' =>
                    $tratamiento['indicaciones'] ?? '',

                'consentimiento_registrado' => true,

                'consentimiento_version' =>
                    'registro-medico-v1',

                'consentimiento_referencia' =>
                    $data['consentimiento_referencia'],

                'consentimiento_fecha' => now(),

                'estado' => 'borrador',
            ]);

        }, 3);

        $request->session()->forget([
            self::SESSION_FORMULA,
            self::SESSION_TRATAMIENTO,
            self::SESSION_OPERACION,
        ]);

        return $this->respuesta(
            $prescripcion,
            'Prescripción registrada correctamente.'
        );
    }

    private function respuesta(
        PrescripcionMedica $prescripcion,
        string $mensaje
    ) {

        return response()->json([

            'success' => true,

            'message' => $mensaje,

            'uuid' => $prescripcion->uuid,

            'redirect' => route(
                'medico.prescripciones.detalle',
                $prescripcion->uuid
            ),

        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }
}