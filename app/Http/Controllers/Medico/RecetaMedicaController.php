<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Models\PrescripcionMedica;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Throwable;
use Illuminate\Support\Str;

class RecetaMedicaController extends Controller
{
    private const DISCO = 'local';

    /*
    |--------------------------------------------------------------------------
    | Obtener médico autenticado
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | Consulta restringida al médico autenticado
    |--------------------------------------------------------------------------
    */

    private function consulta(
        Request $request,
        $medico
    ) {

        return PrescripcionMedica::query()

            ->where(
                'user_id',
                $request->user()->id_user
            )

            ->where(
                'cedula_medico',
                $medico->cedula
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Ruta privada del documento
    |--------------------------------------------------------------------------
    */

    private function rutaPdf(
        PrescripcionMedica $prescripcion
    ): string {

        return 'recetas_medicas/'
            . $prescripcion->uuid
            . '.pdf';
    }

    /*
    |--------------------------------------------------------------------------
    | Convertir imagen a Base64
    |--------------------------------------------------------------------------
    */

    private function imagenBase64(
        string $ruta
    ): ?string {

        if (
            !is_file($ruta)
            || !is_readable($ruta)
        ) {
            return null;
        }

        $info = @getimagesize($ruta);

        if (!$info) {
            return null;
        }

        $mime = $info['mime'] ?? '';

        if (!in_array(
            $mime,
            ['image/png', 'image/jpeg'],
            true
        )) {
            return null;
        }

        $contenido = file_get_contents($ruta);

        if ($contenido === false) {
            return null;
        }

        return 'data:'
            . $mime
            . ';base64,'
            . base64_encode($contenido);
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener firma y sello del médico
    |--------------------------------------------------------------------------
    */

    private function obtenerFirma($medico): ?string
    {
        if (!(bool) $medico->firma) {
            return null;
        }

        $cedula = (string) $medico->cedula;

        /*
         * Evitar nombres de archivo o rutas manipuladas.
         */

        if (!preg_match(
            '/^[A-Za-z0-9_-]+$/D',
            $cedula
        )) {
            return null;
        }

        /*
         * Mantener compatibilidad con las ubicaciones
         * utilizadas por el sistema comercial.
         */

        $rutas = [

            storage_path(
                "app/private/firmas/{$cedula}.png"
            ),

            storage_path(
                "app/public/firmas/{$cedula}.png"
            ),

            public_path(
                "storage/firmas/{$cedula}.png"
            ),

            public_path(
                "images/firmas/{$cedula}.png"
            ),

            storage_path(
                "app/private/firmas/{$cedula}.jpg"
            ),

            storage_path(
                "app/public/firmas/{$cedula}.jpg"
            ),

            public_path(
                "images/firmas/{$cedula}.jpg"
            ),
        ];

        foreach ($rutas as $ruta) {

            $imagen = $this->imagenBase64($ruta);

            if ($imagen) {
                return $imagen;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener logo institucional
    |--------------------------------------------------------------------------
    */

    private function obtenerLogo(): ?string
    {
        $rutas = [

            public_path(
                'images/logo-escollanos-colombia.png'
            ),

            public_path(
                'images/logo-escollanos.png'
            ),

            public_path(
                'images/logo.png'
            ),
        ];

        foreach ($rutas as $ruta) {

            $imagen = $this->imagenBase64($ruta);

            if ($imagen) {
                return $imagen;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar composición clínica
    |--------------------------------------------------------------------------
    */

    private function prepararComposicion(
        array $composicion
    ): array {

        /*
         * La composición de la prescripción contiene
         * los activos registrados por el médico.
         *
         * No consultar nuevamente formulas_items.
         * No calcular concentraciones ni cantidades.
         */

        $excluir = [
            70274,
            70272,
            70275,
            70273,
            1101,
            1078,
            1077,
            1219,
            70276,
            70271,
            71497,
        ];

        return collect($composicion)

            ->reject(fn ($item) => in_array(
                (int) ($item['cod_odoo'] ?? 0),
                $excluir,
                true
            ))

            ->map(fn ($item) => [

                'nombre' =>
                    $item['nombre']
                    ?? $item['activo']
                    ?? '',

                'cantidad' =>
                    $item['cantidad'] ?? null,

                'unidad' =>
                    $item['unidad'] ?? '',
            ])

            ->values()

            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Emitir receta médica
    |--------------------------------------------------------------------------
    */

    public function emitir(
        Request $request,
        string $uuid
    ) {

        $medico = $this->obtenerMedico($request);

        /*
         * El profesional debe confirmar expresamente
         * la emisión y el uso de su firma registrada.
         */

        $request->validate([
            'confirmar_emision' => [
                'required',
                'accepted',
            ],
        ]);

        try {

            DB::transaction(function () use (
                $request,
                $uuid,
                $medico
            ) {

                $prescripcion = $this->consulta(
                    $request,
                    $medico
                )

                    ->where('uuid', $uuid)

                    ->lockForUpdate()

                    ->firstOrFail();

                abort_if(
                    $prescripcion->estado === 'anulada',
                    409,
                    'La prescripción está anulada.'
                );

                /*
                 * Evitar emitir dos veces la misma receta.
                 */

                if ($prescripcion->estado === 'emitida') {

                    return;
                }

                abort_unless(
                    $prescripcion->estado === 'borrador',
                    409
                );

                /*
                 * La fórmula debe estar confirmada.
                 *
                 * Puede ser FOTHESCO o FOMEDCO.
                 */

                if (
                    !$prescripcion->formula_id
                    || !$prescripcion->codigo_formula
                ) {

                    throw ValidationException::withMessages([
                        'receta' =>
                            'Primero debe confirmar la prescripción.',
                    ]);
                }

                /*
                 * Verificar la constancia de autorización.
                 */

                if (
                    !$prescripcion->consentimiento_registrado
                    || !$prescripcion->consentimiento_referencia
                ) {

                    throw ValidationException::withMessages([
                        'receta' =>
                            'La autorización del paciente está incompleta.',
                    ]);
                }

                /*
                 * Obtener la firma real registrada.
                 */

                $firmaBase64 = $this->obtenerFirma(
                    $medico
                );

                if (!$firmaBase64) {

                    throw ValidationException::withMessages([
                        'receta' =>
                            'No se encontró la firma registrada '
                            . 'del profesional. Contacte con el administrador.',
                    ]);
                }

                /*
                 * Fecha real de emisión en Colombia.
                 */

                $fechaEmision = Carbon::now(
                    'America/Bogota'
                );

                $logoBase64 = $this->obtenerLogo();

                $paciente =
                    $prescripcion->datos_paciente ?? [];

                $composicion =
                    $this->prepararComposicion(
                        $prescripcion->composicion ?? []
                    );

                /*
                 * Los datos se obtienen del registro
                 * histórico de la prescripción.
                 *
                 * No se ejecuta ningún cálculo comercial.
                 */

                $datosPdf = [

                    'prescripcion' => $prescripcion,

                    'paciente' => $paciente,

                    'composicion' => $composicion,

                    'fechaEmision' => $fechaEmision,

                    'firmaBase64' => $firmaBase64,

                    'logoBase64' => $logoBase64,

                    'profesional' => [

                        'nombre' =>
                            $prescripcion->nombre_medico,

                        'cedula' =>
                            $medico->cedula,

                        'centro_medico' =>
                            $medico->centro_medico,

                        'correo' =>
                            $medico->correo,

                        'telefono' =>
                            $medico->telefono,

                        'direccion' =>
                            $medico->direccion,
                    ],
                ];

                /*
                 * Generar PDF institucional.
                 */

                $pdf = Pdf::loadView(

                    'medico.prescripciones.pdf',

                    $datosPdf

                )->setPaper(
                    'a4',
                    'portrait'
                );

                $pdf->setOptions([

                    'isRemoteEnabled' => false,

                    'isPhpEnabled' => false,

                    'defaultFont' => 'DejaVu Sans',
                ]);

                /*
                 * Guardar en almacenamiento privado.
                 */

                $ruta = $this->rutaPdf(
                    $prescripcion
                );

                $guardado = Storage::disk(
                    self::DISCO
                )->put(
                    $ruta,
                    $pdf->output()
                );

                if (!$guardado) {

                    throw new \RuntimeException(
                        'No se pudo almacenar el PDF.'
                    );
                }

                /*
                 * Actualizar estado después de generar
                 * y almacenar correctamente la receta.
                 */

                $prescripcion->estado = 'emitida';

                $prescripcion->emitida_at =
                    $fechaEmision->copy()->utc();

                $prescripcion->save();

            }, 3);

        } catch (ValidationException $e) {

            return redirect()

                ->route(
                    'medico.prescripciones.detalle',
                    $uuid
                )

                ->withErrors($e->errors());

        } catch (
            \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
            | \Illuminate\Database\Eloquent\ModelNotFoundException $e
        ) {

            throw $e;

        } catch (Throwable $e) {

    Log::error(
        'Error al emitir receta médica.',
        [
            'uuid' => $uuid,

            'user_id' =>
                $request->user()->id_user,

            'tipo_error' =>
                get_class($e),

            'codigo_error' =>
                $e->getCode(),

            'mensaje' =>
                $e->getMessage(),

            'archivo' =>
                $e->getFile(),

            'linea' =>
                $e->getLine(),
        ]
    );

    return redirect()

        ->route(
            'medico.prescripciones.detalle',
            $uuid
        )

        ->withErrors([

            'receta' => app()->environment('local')

                ? $e->getMessage()

                : 'No fue posible generar la receta médica. '
                    . 'Contacte con el administrador.',

        ]);
}

        return redirect()

            ->route(
                'medico.prescripciones.detalle',
                $uuid
            )

            ->with(
                'success',
                'La receta médica se ha emitido correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Descargar receta emitida
    |--------------------------------------------------------------------------
    */

    public function descargar(
        Request $request,
        string $uuid
    ) {

        $medico = $this->obtenerMedico($request);

        $prescripcion = $this->consulta(
            $request,
            $medico
        )

            ->where('uuid', $uuid)

            ->where('estado', 'emitida')

            ->firstOrFail();

        $ruta = $this->rutaPdf(
            $prescripcion
        );

        abort_unless(

            Storage::disk(self::DISCO)
                ->exists($ruta),

            404,

            'El documento no se encuentra disponible.'
        );

        return Storage::disk(
            self::DISCO
        )->download(

            $ruta,

            $this->nombreDescarga($prescripcion),

            [

                'Content-Type' =>
                    'application/pdf',

                'Cache-Control' =>
                    'private, no-store, max-age=0',

                'X-Content-Type-Options' =>
                    'nosniff',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Visualizar receta en el navegador
    |--------------------------------------------------------------------------
    */

    public function visualizar(
    Request $request,
    string $uuid
) {

    $medico = $this->obtenerMedico($request);

    $prescripcion = $this->consulta(
        $request,
        $medico
    )

        ->where('uuid', $uuid)

        ->where('estado', 'emitida')

        ->firstOrFail();

    $ruta = $this->rutaPdf(
        $prescripcion
    );

    abort_unless(

        Storage::disk(self::DISCO)
            ->exists($ruta),

        404,

        'El documento no se encuentra disponible.'
    );

    $contenido = Storage::disk(
        self::DISCO
    )->get($ruta);

    return response(

        $contenido,

        200,

        [

            'Content-Type' =>
                'application/pdf',

            'Content-Disposition' =>
                'inline; filename="'
                . $this->nombreDescarga($prescripcion)
                . '"',

            'Cache-Control' =>
                'private, no-store, max-age=0',

            'X-Content-Type-Options' =>
                'nosniff',
        ]
    );
}

    private function nombreDescarga(
    PrescripcionMedica $prescripcion
): string {

    $paciente = $prescripcion->datos_paciente ?? [];

    $nombrePaciente = trim(
        ($paciente['nombres'] ?? '')
        . ' '
        . ($paciente['apellidos'] ?? '')
    );

    // Eliminar tildes y caracteres especiales.

    $nombrePaciente = Str::ascii($nombrePaciente);

    $nombrePaciente = preg_replace(
        '/[^A-Za-z0-9]+/',
        '_',
        $nombrePaciente
    );

    $nombrePaciente = strtoupper(
        trim($nombrePaciente, '_')
    );

    $nombrePaciente = substr($nombrePaciente, 0, 120);

    if (empty($nombrePaciente)) {

        $nombrePaciente = 'PACIENTE';

    }

    // Utilizar la fecha original de emisión.

    $fecha = Carbon::parse(
        $prescripcion->emitida_at
        ?? $prescripcion->created_at
    )->timezone('America/Bogota')->format('Y-m-d');

    return 'Receta_'
        . $nombrePaciente
        . '_'
        . $fecha
        . '.pdf';
}
}