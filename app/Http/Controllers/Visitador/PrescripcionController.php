<?php

namespace App\Http\Controllers\Visitador;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\Medico;
use App\Models\User;
use App\Models\PrescripcionVisitador;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use App\Services\FirmaMedicoService;

class PrescripcionController extends Controller
{
    private const DISCO = 'local';

    private const DIAS = 30;

    private const EXCLUIDOS = [
        70274, 70272, 70275, 70273,
        1101, 1078, 1077, 1219, 1220,
        70276, 70271, 71497,
        70277, 70299, 70256, 9585,
    ];

    /*
    |--------------------------------------------------------------------------
    | Validar usuario visitador
    |--------------------------------------------------------------------------
    */

    private function visitador(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->rol === User::ROLE_VISITADOR
            && $user->isActivo(),
            403
        );

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener médicos asignados
    |--------------------------------------------------------------------------
    */

    public function buscarMedicos(Request $request)
    {
        $user = $this->visitador($request);

        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $q = trim($data['q'] ?? '');

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $query = Medico::query()
            ->where('user_id', $user->id_user)
            ->where('firma', 1);

        foreach (preg_split('/\s+/', $q) as $token) {

            $token = str_replace(
                ['%', '_'],
                ['\\%', '\\_'],
                $token
            );

            $query->where(function ($sub) use ($token) {

                $sub->where(
                    'full_name',
                    'like',
                    "%{$token}%"
                )->orWhere(
                    'cedula',
                    'like',
                    "%{$token}%"
                );
            });
        }

        return response()->json(
            $query
                ->orderBy('full_name')
                ->limit(15)
                ->get([
                    'cedula',
                    'full_name AS label',
                    'firma',
                ])
        )->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Recuperar fórmula seleccionada
    |--------------------------------------------------------------------------
    */

    private function obtenerFormula(
        Request $request,
        int $id
    ): Formula {

        $seleccionadas = collect(
            $request->session()->get('fe_items', [])
        );

        abort_unless(
            $seleccionadas->contains(
                fn ($item) =>
                    (int) ($item['id'] ?? 0) === $id
            ),
            403,
            'La fórmula no está seleccionada.'
        );

        return Formula::with('items')->findOrFail($id);
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener tratamiento almacenado
    |--------------------------------------------------------------------------
    */

    private function obtenerTratamiento(
        Formula $formula
    ): array {

        $items = $formula->items;

        $esSobre = str_starts_with(
            strtoupper($formula->codigo),
            'SFO'
        ) || $items->contains(
            fn ($item) => (int) $item->cod_odoo === 70299
        );

        $codigosPresentacion = $esSobre
            ? [70299]
            : [1077, 1078];

        $filasPresentacion = $items->filter(
            fn ($item) => in_array(
                (int) $item->cod_odoo,
                $codigosPresentacion,
                true
            )
        );

        // Se leen cantidades existentes.
        // No se ejecuta ninguna calculadora farmacéutica.

        $total = (float) $filasPresentacion->sum('cantidad');

        $diarias = (float) $formula->tomas_diarias;

        if (
            $diarias <= 0
            || $total <= 0
            || floor($diarias) !== $diarias
            || floor($total) !== $total
        ) {
            throw ValidationException::withMessages([
                'formula' =>
                    'La fórmula no tiene cantidades de '
                    . 'tratamiento válidas almacenadas.',
            ]);
        }

        // Validación de consistencia, no recálculo.
        if ((int) $total !== (int) $diarias * self::DIAS) {

            throw ValidationException::withMessages([
                'formula' =>
                    'Las tomas diarias y las unidades '
                    . 'almacenadas no corresponden a '
                    . 'un tratamiento de 30 días.',
            ]);
        }

        $diarias = (int) $diarias;
        $total = (int) $total;

        $unidad = $esSobre
            ? ($diarias === 1 ? 'sobre' : 'sobres')
            : ($diarias === 1 ? 'cápsula' : 'cápsulas');

        $composicion = $items

            ->reject(fn ($item) => in_array(
                (int) $item->cod_odoo,
                self::EXCLUIDOS,
                true
            ))

            ->map(fn ($item) => [

                'cod_odoo' => (int) $item->cod_odoo,

                'nombre' => $item->activo,

                'cantidad' => $item->cantidad,

                'unidad' => $item->unidad,
            ])

            ->values()

            ->all();

        if (empty($composicion)) {
            throw ValidationException::withMessages([
                'formula' =>
                    'No existen principios activos registrados.',
            ]);
        }

        foreach ($composicion as $item) {
            if (
                !is_numeric($item['cantidad'])
                || (float) $item['cantidad'] <= 0
                || empty($item['unidad'])
            ) {
                throw ValidationException::withMessages([
                    'formula' =>
                        'La composición almacenada contiene '
                        . 'cantidades o unidades inválidas.',
                ]);
            }
        }

        return [
            'presentacion' => $esSobre
                ? 'sobres'
                : 'capsulas',

            'unidades_diarias' => $diarias,

            'total_unidades' => $total,

            'dias_tratamiento' => self::DIAS,

            'posologia' =>
                "{$diarias} {$unidad} al día "
                . "durante 30 días.",

            'composicion' => $composicion,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Consultar resumen del tratamiento
    |--------------------------------------------------------------------------
    */

    public function tratamiento(
        Request $request,
        int $id
    ) {

        $this->visitador($request);

        $formula = $this->obtenerFormula($request, $id);

        $tratamiento = $this->obtenerTratamiento($formula);

        return response()->json([

            'codigo' => $formula->codigo,

            'nombre' => $formula->nombre_etiqueta,

            'presentacion' => $tratamiento['presentacion'],

            'unidades_diarias' =>
                $tratamiento['unidades_diarias'],

            'total_unidades' =>
                $tratamiento['total_unidades'],

            'dias_tratamiento' => self::DIAS,

            'posologia' => $tratamiento['posologia'],

        ])->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Imagen Base64
    |--------------------------------------------------------------------------
    */

    private function imagenBase64(string $ruta): ?string
    {
        if (!is_file($ruta) || !is_readable($ruta)) {
            return null;
        }

        $info = @getimagesize($ruta);

        $mime = $info['mime'] ?? '';

        if (!in_array(
            $mime,
            ['image/png', 'image/jpeg'],
            true
        )) {
            return null;
        }

        $contenido = file_get_contents($ruta);

        return $contenido === false
            ? null
            : "data:{$mime};base64,"
                . base64_encode($contenido);
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener firma registrada
    |--------------------------------------------------------------------------
    */

    private function obtenerFirma(Medico $medico): ?string
    {
        if (!$medico->firma) {
            return null;
        }

        // Nuevo sistema de firmas digitalizadas.
        if (!empty($medico->firma_path)) {
            return app(FirmaMedicoService::class)
                ->base64($medico);
        }

        // Compatibilidad con las firmas anteriores.
        $cedula = (string) $medico->cedula;

        if (!preg_match('/^[A-Za-z0-9_-]+$/D', $cedula)) {
            return null;
        }

        foreach (['png', 'jpg', 'jpeg'] as $ext) {

            $archivo = "{$cedula}.{$ext}";

            $rutas = [
                storage_path("app/private/firmas/{$archivo}"),
                storage_path("app/public/firmas/{$archivo}"),
                public_path("storage/firmas/{$archivo}"),
                public_path("images/firmas/{$archivo}"),
            ];

            foreach ($rutas as $ruta) {
                if ($imagen = $this->imagenBase64($ruta)) {
                    return $imagen;
                }
            }
        }

        return null;
    }

    private function obtenerLogo(): ?string
    {
        foreach ([
            'images/logo-escollanos-colombia.png',
            'images/logo-escollanos.png',
            'images/logo.png',
        ] as $ruta) {

            if ($imagen = $this->imagenBase64(
                public_path($ruta)
            )) {
                return $imagen;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Buscar paciente en el historial del visitador
    |--------------------------------------------------------------------------
    */

    public function buscarPaciente(Request $request)
    {
        $user = $this->visitador($request);

        $data = $request->validate([
            'cedula_medico' => [
                'required', 'string', 'max:50',
            ],
            'tipo_identificacion' => [
                'required', 'in:CC,CE,TI,RC,PA',
            ],
            'identificacion' => [
                'required', 'string', 'max:30',
                'regex:/^[A-Za-z0-9-]+$/',
            ],
            'consentimiento' => [
                'required', 'accepted',
            ],
        ]);

        Medico::query()
            ->where('user_id', $user->id_user)
            ->where('cedula', $data['cedula_medico'])
            ->where('firma', 1)
            ->firstOrFail();

        $registro = PrescripcionVisitador::query()

            ->where('user_id', $user->id_user)

            ->where(
                'cedula_medico',
                $data['cedula_medico']
            )

            ->where(
                'datos_paciente->tipo_identificacion',
                $data['tipo_identificacion']
            )

            ->where(
                'datos_paciente->identificacion',
                mb_strtoupper(trim($data['identificacion']))
            )

            ->where('estado', 'emitida')

            ->latest('id')

            ->first();

        return response()->json([

            'encontrado' => $registro !== null,

            'paciente' => $registro?->datos_paciente,

        ])->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Distribución comercial de sobres
    |--------------------------------------------------------------------------
    */

    private function distribuir(
        string $presentacion,
        int $cantidad
    ): array {

        // Cápsulas: un documento para el mismo paciente.
        if ($presentacion === 'capsulas') {
            return [$cantidad];
        }

        // Sobres: distribución comercial existente.
        if ($cantidad <= 12) {
            return array_fill(0, $cantidad, 1);
        }

        $grupos = [];

        while ($cantidad > 0) {

            $grupo = min(6, $cantidad);

            $grupos[] = $grupo;

            $cantidad -= $grupo;
        }

        return $grupos;
    }

    /*
    |--------------------------------------------------------------------------
    | Generar y guardar receta
    |--------------------------------------------------------------------------
    */

    public function generar(Request $request, int $id)
    {
        $user = $this->visitador($request);

        $formula = $this->obtenerFormula($request, $id);

        $data = $request->validate([

            'uuid' => ['required', 'uuid'],

            'so' => [
                'required',
                'string',
                'max:50',
                'regex:/^\d+$/',
            ],

            'cedula_medico' => [
                'required', 'string', 'max:50',
            ],

            'num_frascos' => [
                'required', 'integer', 'min:1', 'max:200',
            ],

            'ciudad_prescripcion' => [
                'required', 'string', 'max:100',
            ],

            'tipo_identificacion' => [
                'required', 'in:CC,CE,TI,RC,PA',
            ],

            'identificacion' => [
                'required', 'string', 'max:30',
                'regex:/^[A-Za-z0-9-]+$/',
            ],

            'nombres' => [
                'required', 'string', 'max:100',
            ],

            'apellidos' => [
                'required', 'string', 'max:100',
            ],

            'fecha_nacimiento' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'
                    . Carbon::today('America/Bogota')
                        ->toDateString(),
            ],

            'direccion' => [
                'required', 'string', 'max:255',
            ],

            'telefono' => [
                'required', 'string', 'max:30',
                'regex:/^\+?[0-9\s()-]{7,29}$/',
            ],

            'indicaciones' => [
                'nullable', 'string', 'max:2000',
            ],

            'consentimiento' => [
                'required', 'accepted',
            ],

            'consentimiento_referencia' => [
                'required', 'string', 'max:255',
            ],
        ]);

        $existente = PrescripcionVisitador::query()
            ->where('uuid', $data['uuid'])
            ->first();

        if ($existente) {

            abort_unless(
                (int) $existente->user_id === (int) $user->id_user
                && (int) $existente->formula_id === $id
                && $existente->cedula_medico === $data['cedula_medico'],
                409
            );

            return $this->respuesta($existente);
        }

        $medico = Medico::query()

            ->where('user_id', $user->id_user)

            ->where('cedula', $data['cedula_medico'])

            ->where('firma', 1)

            ->firstOrFail();

        $firmaBase64 = $this->obtenerFirma($medico);

        if (!$firmaBase64) {

            throw ValidationException::withMessages([
                'cedula_medico' =>
                    'No se encontró el archivo de firma '
                    . 'del médico seleccionado.',
            ]);
        }

        $tratamiento = $this->obtenerTratamiento($formula);

        $fechaEmision = Carbon::now('America/Bogota');

        $nacimiento = Carbon::createFromFormat(
            '!Y-m-d',
            $data['fecha_nacimiento'],
            'America/Bogota'
        );

        $paciente = [

            'tipo_identificacion' =>
                $data['tipo_identificacion'],

            'identificacion' =>
                mb_strtoupper(trim($data['identificacion'])),

            'nombres' =>
                mb_strtoupper(trim($data['nombres'])),

            'apellidos' =>
                mb_strtoupper(trim($data['apellidos'])),

            'fecha_nacimiento' =>
                $nacimiento->format('Y-m-d'),

            'edad' => (int) $nacimiento->diffInYears(
                Carbon::today('America/Bogota')
            ),

            'direccion' => trim($data['direccion']),

            'telefono' => trim($data['telefono']),
        ];

        $profesional = [
            'nombre' => $medico->full_name,
            'cedula' => $medico->cedula,
            'centro_medico' => $medico->centro_medico,
            'correo' => $medico->correo,
            'telefono' => $medico->telefono,
            'direccion' => $medico->direccion,
        ];

        $ruta = 'recetas_visitadores/'
            . Str::uuid()
            . '.pdf';

        $grupos = $this->distribuir(
            $tratamiento['presentacion'],
            (int) $data['num_frascos']
        );

        // Conservar una copia de los datos utilizados.
        $atributos = [

            'uuid' => $data['uuid'],

            'user_id' => $user->id_user,

            'cedula_medico' => $medico->cedula,

            'nombre_medico' => $medico->full_name,

            'datos_medico' => $profesional,

            'so' => $data['so'],

            'num_frascos' => $data['num_frascos'],

            'formula_id' => $formula->id,

            'codigo_formula' => $formula->codigo,

            'nombre_formula' => $formula->nombre_etiqueta,

            'datos_paciente' => $paciente,

            'composicion' => $tratamiento['composicion'],

            'presentacion' => $tratamiento['presentacion'],

            'dias_tratamiento' => self::DIAS,

            'unidades_diarias' =>
                $tratamiento['unidades_diarias'],

            'total_unidades' =>
                $tratamiento['total_unidades'],

            'posologia' => $tratamiento['posologia'],

            'indicaciones' =>
                trim($data['indicaciones'] ?? ''),

            'ciudad_prescripcion' =>
                mb_strtoupper(trim($data['ciudad_prescripcion'])),

            'consentimiento_registrado' => true,

            'consentimiento_referencia' =>
                $data['consentimiento_referencia'],

            'consentimiento_fecha' => now(),

            'firma_autorizada' => true,

            'emitida_at' => $fechaEmision->copy()->utc(),

            'archivo_pdf' => $ruta,

            'estado' => 'emitida',
        ];

        $archivoGuardado = false;

        try {

            $prescripcion = DB::transaction(function () use (
                $atributos,
                $paciente,
                $profesional,
                $tratamiento,
                $fechaEmision,
                $firmaBase64,
                $grupos,
                $ruta,
                $user,
                &$archivoGuardado
            ) {

                DB::table('usuarios')
                    ->where('id_user', $user->id_user)
                    ->lockForUpdate()
                    ->first();

                $existente = PrescripcionVisitador::query()
                    ->where('uuid', $atributos['uuid'])
                    ->first();

                if ($existente) {

                    abort_unless(
                        (int) $existente->user_id ===
                            (int) $user->id_user
                        && (int) $existente->formula_id ===
                            (int) $atributos['formula_id']
                        && $existente->cedula_medico ===
                            $atributos['cedula_medico'],
                        409
                    );

                    return $existente;
                }

                $prescripcion = PrescripcionVisitador::create(
                    $atributos
                );

                $pdf = Pdf::loadView(
                    'visitador.prescripciones.pdf',
                    [
                        'prescripcion' => $prescripcion,

                        'paciente' => $paciente,

                        'profesional' => $profesional,

                        'composicion' =>
                            $tratamiento['composicion'],

                        'fechaEmision' => $fechaEmision,

                        'firmaBase64' => $firmaBase64,

                        'logoBase64' => $this->obtenerLogo(),

                        'grupos' => $grupos,
                    ]
                )->setPaper('a4', 'portrait');

                $pdf->setOptions([
                    'isRemoteEnabled' => false,
                    'isPhpEnabled' => false,
                    'defaultFont' => 'DejaVu Sans',
                ]);

                $archivoGuardado = Storage::disk(self::DISCO)
                    ->put($ruta, $pdf->output());

                if (!$archivoGuardado) {

                    throw new \RuntimeException(
                        'No se pudo guardar el documento.'
                    );
                }

                return $prescripcion;
            });

        } catch (Throwable $e) {

            if ($archivoGuardado) {
                Storage::disk(self::DISCO)->delete($ruta);
            }

            throw $e;
        }

        return $this->respuesta($prescripcion);
    }

    /*
    |--------------------------------------------------------------------------
    | Respuesta
    |--------------------------------------------------------------------------
    */

    private function respuesta(
        PrescripcionVisitador $prescripcion
    ) {

        abort_unless(
            $prescripcion->estado === 'emitida',
            409
        );

        return response()->json([

            'success' => true,

            'message' => 'Receta generada correctamente.',

            'uuid' => $prescripcion->uuid,

            'download_url' => route(
                'visitador.prescripciones.descargar',
                $prescripcion->uuid
            ),

        ])->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Historial independiente
    |--------------------------------------------------------------------------
    */

    public function historial(Request $request)
    {
        $user = $this->visitador($request);

        $prescripciones = PrescripcionVisitador::query()
            ->where('user_id', $user->id_user)
            ->orderByDesc('id')
            ->paginate(15);

        return response()->view(
            'visitador.prescripciones.historial',
            compact('prescripciones')
        )->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Descargar PDF privado
    |--------------------------------------------------------------------------
    */

    public function descargar(
        Request $request,
        string $uuid
    ) {

        $user = $this->visitador($request);

        $prescripcion = PrescripcionVisitador::query()
            ->where('user_id', $user->id_user)
            ->where('uuid', $uuid)
            ->where('estado', 'emitida')
            ->firstOrFail();

        abort_unless(
            Storage::disk(self::DISCO)
                ->exists($prescripcion->archivo_pdf),
            404,
            'El documento no está disponible.'
        );

        $paciente = $prescripcion->datos_paciente;

        $nombre = Str::ascii(
            ($paciente['nombres'] ?? '')
            . ' '
            . ($paciente['apellidos'] ?? '')
        );

        $nombre = strtoupper(
            trim(
                preg_replace('/[^A-Za-z0-9]+/', '_', $nombre),
                '_'
            )
        );

        $nombre = substr($nombre, 0, 120) ?: 'PACIENTE';

        $fecha = $prescripcion->emitida_at
            ->copy()
            ->timezone('America/Bogota')
            ->format('Y-m-d');

        $filename = "Receta_{$nombre}_{$fecha}.pdf";

        return Storage::disk(self::DISCO)->download(

            $prescripcion->archivo_pdf,

            $filename,

            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}